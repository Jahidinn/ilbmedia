<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\DiscountUsage;
use App\Models\Order;
use App\Models\Package;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Checkout
{
    public function __construct(private Pricing $pricing, private OrderAccess $access) {}

    private function transactionCode(): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        do {
            $suffix = '';
            for ($i = 0; $i < 10; $i++) {
                $suffix .= $alphabet[random_int(0, 35)];
            }
        } while (! preg_match('/[A-Z]/', $suffix) || ! preg_match('/[0-9]/', $suffix)
            || Order::where('code', 'ILB-'.$suffix)->exists());

        return 'ILB-'.$suffix;
    }

    public function place(array $input): Order
    {
        return DB::transaction(function () use ($input) {
            $identity = [
                'name' => $input['name'],
                'email' => strtolower($input['email']),
                'whatsapp' => Identity::phone($input['whatsapp']),
            ];
            $customer = Customer::query()->createOrFirst(['email' => $identity['email']], $identity);
            $customer = Customer::query()->lockForUpdate()->findOrFail($customer->id);
            $fingerprint = hash('sha256', json_encode($input, JSON_THROW_ON_ERROR));
            $existing = Order::query()->where('checkout_key', $input['checkout_key'])->lockForUpdate()->first();
            if ($existing) {
                abort_unless($existing->access_version === 1 && $existing->customer_id === $customer->id && hash_equals($existing->checkout_fingerprint, $fingerprint), 409);

                return $existing;
            }

            $customer->update($identity);
            $type = $input['type'];
            $quote = $type === 'paid'
                ? $this->pricing->calculate($input['cart'], $input['voucher'] ?? null, $identity + ['id' => $customer->id], true)
                : $this->applicationQuote($input);
            if (isset($input['expected_total']) && (int) $input['expected_total'] !== $quote['totals']['total']) {
                throw ValidationException::withMessages(['expected_total' => 'Total berubah. Periksa ringkasan terbaru sebelum melanjutkan.']);
            }
            $status = $type !== 'paid' ? 'pending_verification' : ($quote['totals']['total'] > 0 ? 'pending_payment' : 'awaiting_material');
            $paymentStatus = match ($status) {
                'pending_payment' => 'pending',
                'pending_verification' => 'not_applicable',
                default => 'no_payment_required',
            };
            $order = $customer->orders()->create([
                'checkout_key' => $input['checkout_key'], 'checkout_fingerprint' => $fingerprint, 'code' => $this->transactionCode(),
                'type' => $type, 'status' => $status, 'payment_status' => $paymentStatus,
                'customer_snapshot' => $identity, 'totals' => $quote['totals'], 'voucher_snapshot' => $quote['voucher'],
            ]);

            $promotionAmounts = [];
            foreach ($quote['rows'] as $row) {
                $package = $row['package_snapshot'];
                $item = $order->items()->create([
                    'package_id' => $row['package_id'], 'package_snapshot' => $package,
                    'event_name' => $row['event_name'], 'event_date' => $row['event_date'] ?? null,
                    'event_notes' => $row['event_notes'] ?? null, 'pricing' => array_intersect_key($row, array_flip(['unit', 'promo', 'voucher', 'tax', 'tax_base', 'tax_policy', 'platform_fee', 'total', 'promotions'])),
                    'verification_status' => $type === 'paid' && ! $package['requires_verification'] ? 'not_required' : ($type === 'paid' && $paymentStatus === 'pending' ? 'awaiting_payment' : 'pending'),
                    'verification_data' => $type === 'paid' ? null : array_intersect_key($input, array_flip(['instagram_username', 'instagram_url', 'evenverse_url', 'follow_confirmed'])),
                    'material_status' => 'draft', 'status' => $status === 'awaiting_material' && $package['requires_verification'] ? 'pending_verification' : $status,
                ]);
                for ($i = 1; $i <= $package['publication_count']; $i++) {
                    $item->publications()->create([
                        'posting_method' => ($package['allow_ilb'] ?? true) ? 'ilb' : 'invite',
                        'sequence' => $i, 'status' => 'pending_schedule',
                        'insight_status' => $package['includes_insight'] ? 'pending' : 'not_required',
                    ]);
                }
                foreach ($row['promotions'] ?? [] as $promotion) {
                    $promotionAmounts[$promotion['id']] = ($promotionAmounts[$promotion['id']] ?? 0) + $promotion['amount'];
                }
            }
            if ($quote['voucher']) {
                $this->usage($order, 'voucher', $quote['voucher']['id'], $quote['totals']['voucher']);
            }
            foreach ($promotionAmounts as $id => $amount) {
                $this->usage($order, 'promotion', $id, $amount);
            }
            $issuer = Settings::get('invoice') + ['show_tax' => Settings::get('tax')['show_invoice'] ?? true];
            if ($type === 'paid' || ($issuer['application_receipt'] ?? false)) {
                $prefix = preg_replace('/[^A-Za-z0-9_-]/', '', $issuer['prefix'] ?? 'ILB') ?: 'ILB';
                $dateFormat = ($issuer['number_period'] ?? 'monthly') === 'yearly' ? 'Y' : 'Y/m';
                $document = $type === 'paid' ? 'INV/' : 'APP/';
                $order->invoice()->create([
                    'number' => $this->sequence($document.$prefix.'/', $dateFormat, '/'),
                    'status' => $type !== 'paid' || $paymentStatus === 'no_payment_required' ? 'no_payment_required' : 'unpaid',
                    'issuer' => $issuer,
                ]);
            }
            app(Workflow::class)->aggregate($order);
            Audit::record('order.created', $order, ['payment_status' => $paymentStatus, 'total' => $quote['totals']['total']]);
            $this->access->issue($order);
            if ($operations = config('ilb.operations_email')) {
                Notices::queue($order, $operations, 'order.new_admin', 'Pesanan baru', 'Periksa pesanan baru di panel admin.', route('filament.admin.pages.orders'));
            }

            return $order;
        }, 3);
    }

    private function usage(Order $order, string $kind, int $id, int $amount): void
    {
        DiscountUsage::create([
            'order_id' => $order->id, 'customer_id' => $order->customer_id, 'kind' => $kind,
            'discount_id' => $id, 'amount' => $amount,
            'status' => $order->payment_status === 'no_payment_required' ? 'confirmed' : 'reserved',
        ]);
    }

    private function applicationQuote(array $input): array
    {
        $package = Package::query()->where('id', $input['package_id'])->where('type', $input['type'])->where('is_active', true)->lockForUpdate()->firstOrFail();
        if ($package->type === 'free' && (! Identity::httpsHost($input['instagram_url'], ['instagram.com', 'www.instagram.com'])
            || strtolower(trim((string) parse_url($input['instagram_url'], PHP_URL_PATH), '/')) !== strtolower(ltrim($input['instagram_username'], '@')))) {
            throw ValidationException::withMessages(['instagram_url' => 'Gunakan tautan profil Instagram yang sesuai dengan nama pengguna.']);
        }
        if ($package->type === 'collaboration' && (! Identity::httpsHost($input['evenverse_url'], ['evenverse.id', 'www.evenverse.id'])
            || trim((string) parse_url($input['evenverse_url'], PHP_URL_PATH), '/') === '')) {
            throw ValidationException::withMessages(['evenverse_url' => 'Gunakan tautan halaman event yang diterbitkan di evenverse.id.']);
        }
        $totals = ['unit' => 0, 'promo' => 0, 'voucher' => 0, 'tax' => 0, 'tax_base' => 0, 'total' => 0, 'publications' => $package->publication_count];

        return ['rows' => [$totals + ['package_id' => $package->id, 'package_snapshot' => $package->toArray(), 'event_name' => $input['event_name'], 'event_date' => $input['event_date'] ?? null, 'event_notes' => $input['event_notes'] ?? null]], 'totals' => $totals, 'voucher' => null];
    }

    private function sequence(string $prefix, string $format, string $separator): string
    {
        $key = $prefix.now(config('ilb.timezone'))->format($format).$separator;
        DB::table('sequences')->insertOrIgnore(['name' => $key, 'value' => 0]);
        $value = DB::table('sequences')->where('name', $key)->lockForUpdate()->value('value') + 1;
        DB::table('sequences')->where('name', $key)->update(['value' => $value]);

        return $key.str_pad((string) $value, 6, '0', STR_PAD_LEFT);
    }
}
