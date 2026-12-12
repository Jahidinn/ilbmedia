<?php

namespace App\Services;

use App\Models\DiscountUsage;
use App\Models\Order;
use App\Models\PaymentAttempt;
use App\Models\Refund;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentLifecycle
{
    // Callers hold the order and attempt locks while applying provider state.
    public const ACTIVE = ['creating', 'pending', 'unknown', 'failed_payment'];

    public function reserve(Order $order, string $channel, string $provider, string $mode): array
    {
        return DB::transaction(function () use ($order, $channel, $provider, $mode) {
            $current = Order::query()->lockForUpdate()->findOrFail($order->id);
            abort_unless($current->type === 'paid' && in_array($current->payment_status, ['pending', 'failed', 'expired'], true), 409);
            $attempt = $current->attempts()->latest('id')->first();
            if ($attempt && in_array($attempt->status, self::ACTIVE, true)) {
                return [$attempt, false];
            }
            abort_if(DiscountUsage::where('order_id', $current->id)->where('status', 'released')->exists(), 409, 'Pesanan dengan potongan ini sudah kedaluwarsa. Buat pesanan baru.');
            abort_if($current->totals['total'] > 10000000, 422, 'Total pesanan melampaui batas pembayaran QRIS.');
            $current->update(['payment_status' => 'pending']);

            return [$current->attempts()->create([
                'reference' => (string) Str::uuid(), 'provider' => $provider, 'channel' => $channel, 'mode' => $mode,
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

        $order->update(['payment_status' => 'expired']);
        DiscountUsage::where('order_id', $order->id)->where('status', 'reserved')->update(['status' => 'released']);
        Audit::record('payment.expired', $order, ['attempt' => $attempt->id]);
    }

    public function settle(Order $order, PaymentAttempt $fresh, string $requestId, string $paymentId): void
    {
        $late = DiscountUsage::where('order_id', $order->id)->where('status', 'released')->exists();
        $status = $order->paid_at ? 'duplicate_paid' : ($late ? 'late_paid_review' : 'paid');
        $fresh->update(['status' => $status, 'request_id' => $requestId, 'payment_id' => $paymentId, 'actions' => null]);
        Audit::record('payment.'.$status, $order, ['attempt' => $fresh->id]);
        if ($status !== 'paid') {
            if ($late && ! $order->paid_at) {
                $order->update(['payment_status' => 'late_paid_review']);
            }

            return;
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

        return $allocation + ['tax_base' => $after - $before - $allocation['tax'], 'amount' => $amount];
    }
}
