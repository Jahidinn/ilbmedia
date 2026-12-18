<?php

namespace App\Services;

use App\Models\DiscountUsage;
use App\Models\Order;
use App\Models\PaymentAttempt;
use App\Models\Refund;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PaymentLifecycle
{
    // Callers hold the order and attempt locks while applying provider state.
    public const ACTIVE = ['creating', 'pending', 'unknown', 'failed_payment'];

    public function reserve(Order $order, string $channel, string $provider, string $mode, ?int $expectedFee = null): array
    {
        return DB::transaction(function () use ($order, $channel, $provider, $mode, $expectedFee) {
            $current = Order::query()->lockForUpdate()->findOrFail($order->id);
            abort_unless($current->access_version === $order->access_version, 404);
            abort_unless(! $current->paid_at && $current->totals['total'] > 0 && $current->type === 'paid' && in_array($current->payment_status, ['pending', 'failed', 'expired'], true), 409);
            $attempt = $current->attempts()->latest('id')->first();
            if ($attempt && in_array($attempt->status, self::ACTIVE, true)) {
                return [$attempt, false];
            }
            abort_if(DiscountUsage::where('order_id', $current->id)->where('status', 'released')->exists(), 409, 'Pesanan dengan potongan ini sudah kedaluwarsa. Buat pesanan baru.');
            $fees = null;
            if ($provider === 'midtrans') {
                $settings = PaymentFees::settings();
                $rule = $settings['methods'][$channel];
                abort_unless(filter_var($rule['enabled'], FILTER_VALIDATE_BOOLEAN), 422);
                $base = $current->totals['total'] - ($current->totals['payment_fee'] ?? 0);
                $fees = PaymentFees::method($base, $channel, $rule);
                $fees['expiry_minutes'] = (int) $settings['expiry_minutes'];
                if (($expectedFee ?? 0) !== $fees['payment_fee']) {
                    throw ValidationException::withMessages(['channel' => 'Biaya berubah. Muat ulang untuk meninjau total terbaru.']);
                }
                PaymentFees::applyMethod($current, $fees['payment_fee']);
            }
            abort_if($current->totals['total'] > 10000000, 422, 'Total pesanan melampaui batas pembayaran aplikasi.');
            $current->update(['payment_status' => 'pending']);

            return [$current->attempts()->create([
                'reference' => (string) Str::uuid(), 'provider' => $provider, 'channel' => $channel, 'mode' => $mode,
                'settlement_details' => $fees,
                'amount' => $current->totals['total'], 'status' => 'creating', 'currency' => 'IDR',
            ]), true];
        }, 3);
    }

    public function reserveRefund(PaymentAttempt $attempt, int $amount): Refund
    {
        return DB::transaction(function () use ($attempt, $amount) {
            Order::query()->lockForUpdate()->findOrFail($attempt->order_id);
            $fresh = PaymentAttempt::query()->lockForUpdate()->findOrFail($attempt->id);
            $reserved = $fresh->refunds()->whereIn('status', ['pending', 'succeeded', 'unknown'])->sum('amount');
            abort_unless(in_array($fresh->status, ['paid', 'late_paid_review', 'duplicate_paid'], true)
                && $fresh->payment_id && $amount > 0 && $amount <= $fresh->amount - $reserved, 422, 'Nominal refund melebihi saldo yang dapat dikembalikan.');

            return $fresh->refunds()->create(['reference' => (string) Str::uuid(), 'amount' => $amount, 'status' => 'unknown']);
        }, 3);
    }

    public function expire(Order $order, PaymentAttempt $attempt): void
    {
        if ($order->paid_at || $order->attempts()->whereKeyNot($attempt->id)->whereIn('status', [...self::ACTIVE, 'late_paid_review'])->exists()) {
            return;
        }

        PaymentFees::applyMethod($order, 0);
        $order->update(['payment_status' => 'expired']);
        DiscountUsage::where('order_id', $order->id)->where('status', 'reserved')->update(['status' => 'released']);
        Audit::record('payment.expired', $order, ['attempt' => $attempt->id]);
    }

    public function settle(Order $order, PaymentAttempt $fresh, string $requestId, string $paymentId): void
    {
        $late = DiscountUsage::where('order_id', $order->id)->where('status', 'released')->exists();
        $alreadyReceived = $order->paid_at || in_array($order->payment_status, ['late_paid_review', 'refunded'], true);
        $status = $alreadyReceived ? 'duplicate_paid' : ($late ? 'late_paid_review' : 'paid');
        $fresh->update(['status' => $status, 'request_id' => $requestId, 'payment_id' => $paymentId, 'actions' => null]);
        Audit::record('payment.'.$status, $order, ['attempt' => $fresh->id]);
        if ($status !== 'paid') {
            if ($status === 'late_paid_review') {
                $order->update(['payment_status' => 'late_paid_review']);
            }

            return;
        }
        if ($fresh->provider === 'midtrans') {
            PaymentFees::applyMethod($order, $fresh->settlement_details['payment_fee'] ?? 0);
        }
        $order->update(['payment_status' => 'paid', 'paid_at' => now()]);
        $order->invoice()->update(['status' => 'paid']);
        DiscountUsage::where('order_id', $order->id)->where('status', 'reserved')->update(['status' => 'confirmed']);
        $workflow = app(Workflow::class);
        foreach ($order->items as $item) {
            $item->setRelation('order', $order);
            if ($item->verification_status === 'awaiting_payment') {
                $item->update(['verification_status' => 'pending']);
            }
            $workflow->refreshItem($item);
        }
        $workflow->aggregate($order);
        Notices::send($order, 'payment.paid', 'Pembayaran berhasil', 'Pembayaran sudah diterima. Invoice dan langkah berikutnya tersedia di pesanan Anda.', route('track'));
    }

    public function applyRefund(Order $order, PaymentAttempt $attempt, Refund $refund, string $status, string $id): void
    {
        if ($refund->status === $status || $refund->status === 'succeeded' || ($refund->status === 'failed' && $status !== 'succeeded')) {
            return;
        }
        $refund->update(['status' => $status, 'provider_id' => $id]);
        $context = ['refund' => $refund->id];
        if ($status === 'succeeded' && $attempt->status === 'paid') {
            $previous = (int) $attempt->refunds()->where('status', 'succeeded')->whereKeyNot($refund->id)->sum('amount');
            $context['adjustments'] = $this->refundAdjustments($order->totals, $previous, (int) $refund->amount);
        }
        Audit::record('refund.'.$status, $order, $context);
        if ($status !== 'succeeded' || ! in_array($attempt->status, ['paid', 'late_paid_review'], true)) {
            return;
        }
        $full = $attempt->refunds()->where('status', 'succeeded')->sum('amount') >= $attempt->amount;
        $paymentStatus = $full ? 'refunded' : 'partially_refunded';
        if ($attempt->status === 'late_paid_review' && ! $full) {
            return;
        }
        $order->update(['payment_status' => $paymentStatus]);
        $order->invoice()->update(['status' => $paymentStatus]);
        if ($full) {
            foreach ($order->items as $item) {
                $item->publications()->where('status', '!=', 'published')->update(['status' => 'cancelled']);
                $item->setRelation('order', $order);
                app(Workflow::class)->refreshItem($item);
            }
            app(Workflow::class)->aggregate($order);
        }
    }

    private function refundAdjustments(array $totals, int $previous, int $amount): array
    {
        $after = min($totals['total'], $previous + $amount);
        $before = min($totals['total'], $previous);
        $allocation = [];
        foreach (['promo', 'voucher', 'tax'] as $component) {
            $allocation[$component] = intdiv($totals[$component] * $after, $totals['total'])
                - intdiv($totals[$component] * $before, $totals['total']);
        }

        foreach (['platform_fee', 'payment_fee'] as $component) {
            if (! empty($totals[$component])) {
                $allocation[$component] = intdiv($totals[$component] * $after, $totals['total'])
                    - intdiv($totals[$component] * $before, $totals['total']);
            }
        }

        return $allocation + ['tax_base' => $after - $before - $allocation['tax']
            - ($allocation['platform_fee'] ?? 0) - ($allocation['payment_fee'] ?? 0), 'amount' => $amount];
    }
}
