<?php

namespace App\Services;

use App\Models\Order;

class PaymentFees
{
    public static function settings(): array
    {
        $amount = ['fixed' => 0, 'percent' => 0];

        return array_replace_recursive([
            'expiry_minutes' => 15,
            'platform' => $amount,
            'methods' => array_fill_keys(array_keys(MidtransMethod::LABELS), $amount + ['enabled' => true, 'payer' => 'merchant']),
        ], Settings::get('payment'));
    }

    public static function amount(int $base, array $rule): int
    {
        $bps = (int) round((float) $rule['percent'] * 100);

        return $base > 0 ? (int) $rule['fixed'] + intdiv($base * $bps + 5000, 10000) : 0;
    }

    public static function method(int $base, string $channel, array $rule): array
    {
        $fee = self::amount($base, $rule);
        $participant = $channel !== 'QRIS' && $rule['payer'] === 'participant';

        return ['payment_fee' => $participant ? $fee : 0, 'merchant_fee' => $participant ? 0 : $fee];
    }

    // Split a single order fee across items without losing rounding remainders.
    public static function allocate(array &$rows, string $key, int $fee): void
    {
        $base = 0;
        foreach ($rows as &$row) {
            $row['total'] -= $row[$key] ?? 0;
            $base += $row['total'];
        }
        unset($row);
        $sum = $allocated = 0;
        foreach ($rows as &$row) {
            $sum += $row['total'];
            $row[$key] = $base ? intdiv($sum * $fee, $base) - $allocated : 0;
            $allocated += $row[$key];
            $row['total'] += $row[$key];
        }
    }

    public static function applyMethod(Order $order, int $fee): void
    {
        $totals = $order->totals;
        if (($totals['payment_fee'] ?? 0) === $fee) {
            return;
        }
        $totals['total'] += $fee - ($totals['payment_fee'] ?? 0);
        $totals['payment_fee'] = $fee;
        $order->update(['totals' => $totals]);
        $items = $order->items()->orderBy('id')->lockForUpdate()->get();
        $rows = $items->pluck('pricing', 'id')->all();
        self::allocate($rows, 'payment_fee', $fee);
        foreach ($items as $item) {
            $item->update(['pricing' => $rows[$item->id]]);
        }
    }
}
