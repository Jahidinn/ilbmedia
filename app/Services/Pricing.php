<?php

namespace App\Services;

use App\Models\DiscountUsage;
use App\Models\Order;
use App\Models\Package;
use App\Models\Promotion;
use App\Models\Voucher;
use Illuminate\Validation\ValidationException;

class Pricing
{
    public const MAX_UNITS = 24;

    public function calculate(array $cart, ?string $code, array $customer = [], bool $reserve = false): array
    {
        $quantities = collect($cart)->groupBy('package_id')->map(fn ($lines) => $lines->sum('quantity'))->sortKeys();
        $packagesQuery = Package::query()->whereIn('id', $quantities->keys())->where('type', 'paid')->where('is_active', true)->orderBy('id');
        $packages = ($reserve ? $packagesQuery->lockForUpdate() : $packagesQuery)->get()->keyBy('id');
        if ($quantities->sum() > self::MAX_UNITS || $packages->count() !== $quantities->count()) {
            throw ValidationException::withMessages(['cart' => 'Periksa ketersediaan paket dan jumlah pesanan. Maksimal '.self::MAX_UNITS.' paket per transaksi.']);
        }

        $gross = $quantities->sum(fn ($count, $id) => $packages[$id]->price * $count);
        $promoQuery = Promotion::query()->where('is_active', true)->orderBy('id');
        $promotions = ($reserve ? $promoQuery->lockForUpdate() : $promoQuery)->get()
            ->filter(fn (Promotion $promo) => $this->eligible($promo, $gross, $quantities->sum(), $customer, $reserve))
            ->filter(fn (Promotion $promo) => collect($promo->bundle)->every(fn ($count, $id) => ($quantities[$id] ?? 0) >= $count))
            ->filter(fn (Promotion $promo) => ! $promo->new_customers_only || ($customer['email'] ?? null) && ! Order::whereHas('customer', fn ($q) => $q->where('email', $customer['email']))->whereIn('payment_status', ['paid', 'no_payment_required', 'partially_refunded', 'refunded'])->exists());

        $voucher = null;
        if (filled($code)) {
            $query = Voucher::query()->where('code', strtoupper(trim($code)));
            $voucher = ($reserve ? $query->lockForUpdate() : $query)->first();
            if (! $voucher || ! $this->eligible($voucher, $gross, $quantities->sum(), $customer, $reserve)
                || ($voucher->eligible_email && $voucher->eligible_email !== ($customer['email'] ?? null))
                || ($voucher->eligible_whatsapp && $voucher->eligible_whatsapp !== ($customer['whatsapp'] ?? null))) {
                $this->invalidVoucher();
            }
        }

        $rows = [];
        foreach ($cart as $line) {
            $package = $packages[$line['package_id']];
            $candidates = $promotions->filter(fn ($promo) => $this->matches($promo, $package->id))
                ->sort(function ($a, $b) use ($package) {
                    return [$this->discount($b, $package->price), $b->priority, $a->id]
                        <=> [$this->discount($a, $package->price), $a->priority, $b->id];
                });
            for ($i = 0; $i < $line['quantity']; $i++) {
                $remaining = $package->price;
                $applied = [];
                $allowsVoucher = true;
                foreach ($candidates as $promo) {
                    if ($applied && ! $promo->allow_stacking) {
                        continue;
                    }
                    $amount = $this->discount($promo, $remaining);
                    if ($amount === 0) {
                        continue;
                    }
                    $remaining -= $amount;
                    $allowsVoucher = $allowsVoucher && $promo->allow_voucher;
                    $applied[] = ['id' => $promo->id, 'name' => $promo->name, 'label' => $promo->label, 'amount' => $amount];
                    if (! $promo->allow_stacking || $remaining === 0) {
                        break;
                    }
                }
                $rows[] = [
                    'package_id' => $package->id, 'package' => $package->name, 'unit' => $package->price,
                    'event_name' => $line['event_name'] ?? null, 'event_date' => $line['event_date'] ?? null,
                    'event_notes' => $line['event_notes'] ?? null, 'package_snapshot' => $package->toArray(),
                    'promotions' => $applied, 'promo' => $package->price - $remaining,
                    'voucher_base' => $voucher && $allowsVoucher && $this->matches($voucher, $package->id) ? $remaining : 0,
                    'publications' => $package->publication_count,
                ];
            }
        }

        $voucherBase = array_sum(array_column($rows, 'voucher_base'));
        if ($voucher && $voucherBase === 0) {
            $this->invalidVoucher();
        }
        $discount = $voucher ? $this->discount($voucher, $voucherBase) : 0;
        $tax = Settings::get('tax');
        $allocatedBase = 0;
        $allocated = 0;
        foreach ($rows as &$row) {
            $allocatedBase += $row['voucher_base'];
            $throughRow = $voucherBase ? intdiv($discount * $allocatedBase, $voucherBase) : 0;
            $row['voucher'] = $throughRow - $allocated;
            $allocated = $throughRow;
            unset($row['voucher_base']);
            $net = $row['unit'] - $row['promo'] - $row['voucher'];
            $package = $row['package_snapshot'];
            $policy = $package['tax_mode'] === 'inherit' ? $tax : [
                'mode' => $package['tax_mode'], 'bps' => $package['tax_bps'], 'name' => $package['tax_name'],
            ];
            if (isset($policy['effective_date']) && today(config('ilb.timezone'))->toDateString() < $policy['effective_date']) {
                $policy = [];
            }
            $mode = $policy['mode'] ?? 'off';
            $rate = (int) ($policy['bps'] ?? 0);
            $row['tax'] = match ($mode) {
                'inclusive' => self::round($net * $rate, 10000 + $rate),
                'exclusive' => self::round($net * $rate, 10000),
                default => 0,
            };
            $row['tax_base'] = $mode === 'inclusive' ? $net - $row['tax'] : $net;
            $row['tax_policy'] = $policy;
            $row['total'] = $row['tax_base'] + $row['tax'];
        }
        unset($row);

        $base = array_sum(array_column($rows, 'total'));
        $platform = PaymentFees::amount($base, PaymentFees::settings()['platform']);
        PaymentFees::allocate($rows, 'platform_fee', $platform);
        $totals = [];
        foreach (['unit', 'promo', 'voucher', 'tax_base', 'tax', 'platform_fee', 'total', 'publications'] as $field) {
            $totals[$field] = array_sum(array_column($rows, $field));
        }

        return ['rows' => $rows, 'totals' => $totals, 'voucher' => $voucher?->toArray()];
    }

    private function eligible(Promotion|Voucher $rule, int $gross, int $count, array $customer, bool $lock): bool
    {
        if (! $rule->is_active || $rule->starts_at?->isFuture() || $rule->expires_at?->isPast()
            || $gross < $rule->minimum_purchase || $count < $rule->minimum_quantity) {
            return false;
        }
        if ($rule->usage_limit === null && $rule->usage_limit_per_customer === null) {
            return true;
        }

        $kind = $rule instanceof Voucher ? 'voucher' : 'promotion';
        $query = DiscountUsage::query()->where('kind', $kind)->where('discount_id', $rule->id)
            ->whereIn('status', ['reserved', 'confirmed']);
        $usages = ($lock ? $query->lockForUpdate() : $query)->get(['customer_id', 'order_id']);
        if ($rule->usage_limit !== null && $usages->count() >= $rule->usage_limit) {
            return false;
        }
        if ($rule->usage_limit_per_customer === null || empty($customer['id'])) {
            return true;
        }
        if (empty($customer['whatsapp'])) {
            return $usages->where('customer_id', $customer['id'])->count() < $rule->usage_limit_per_customer;
        }
        $matchingOrders = Order::whereIn('id', $usages->pluck('order_id'))->get(['id', 'customer_id', 'customer_snapshot']);

        return $matchingOrders->filter(fn ($order) => $order->customer_id === $customer['id']
            || $order->customer_snapshot['whatsapp'] === $customer['whatsapp'])->count() < $rule->usage_limit_per_customer;
    }

    private function matches(Promotion|Voucher $rule, int $packageId): bool
    {
        return empty($rule->eligible_packages) || in_array($packageId, array_map('intval', $rule->eligible_packages), true);
    }

    private function discount(Promotion|Voucher $rule, int $base): int
    {
        $value = match ($rule->type) {
            'percent' => self::round($base * min($rule->value, 100), 100),
            'special_price' => max(0, $base - $rule->value),
            default => $rule->value,
        };

        return min($value, $base, $rule->max_discount ?? $base);
    }

    private static function round(int $numerator, int $denominator): int
    {
        return intdiv($numerator + intdiv($denominator, 2), $denominator);
    }

    private function invalidVoucher(): never
    {
        throw ValidationException::withMessages(['voucher' => 'Voucher tidak berlaku untuk pesanan ini. Periksa kode, paket, dan ketentuan pelanggan.']);
    }
}
