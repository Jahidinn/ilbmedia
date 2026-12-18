<?php

namespace App\Services;

use App\Models\DiscountUsage;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentAttempt;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class Reporting
{
    public function items(array $filters): Builder
    {
        $query = OrderItem::query()->with(['order', 'package', 'publications.assignee'])->orderBy('id');
        foreach (['start' => '>=', 'end' => '<='] as $key => $operator) {
            if (! empty($filters[$key])) {
                $local = Carbon::parse($filters[$key], config('ilb.timezone'));
                $query->where('created_at', $operator, ($key === 'start' ? $local->startOfDay() : $local->endOfDay())->utc());
            }
        }
        if (! empty($filters['package_id'])) {
            $query->where('package_id', $filters['package_id']);
        }
        if (! empty($filters['pic'])) {
            $query->whereHas('publications', fn ($q) => $q->where('assigned_to', $filters['pic']));
        }
        if (! empty($filters['type'])) {
            $query->whereHas('order', fn ($q) => $q->where('type', $filters['type']));
        }
        if (! empty($filters['payment_status'])) {
            $query->whereHas('order', fn ($q) => $q->where('payment_status', $filters['payment_status']));
        }
        if (! empty($filters['channel'])) {
            $query->whereHas('order.attempts', fn ($q) => $q->where('channel', $filters['channel']));
        }
        foreach (['voucher', 'promotion'] as $kind) {
            if (! empty($filters[$kind])) {
                $query->whereIn('order_id', DiscountUsage::select('order_id')->where('kind', $kind)->where('discount_id', $filters[$kind]));
            }
        }

        return $query;
    }

    public function rows(array $filters, bool $finance): iterable
    {
        $grace = Settings::get('schedule')['grace_minutes'] ?? 15;
        $query = $this->items($filters);
        if ($finance) {
            $query->with([
                'order' => fn ($orders) => $orders->with([
                    'items' => fn ($items) => $items->select('id', 'order_id', 'pricing')->orderBy('id'),
                    'attempts' => fn ($attempts) => $attempts->where('status', 'paid')
                        ->withSum(['refunds as verified_refunds' => fn ($refunds) => $refunds->where('status', 'succeeded')], 'amount'),
                ]),
            ]);
        }
        foreach ($query->lazyById(250) as $item) {
            $slots = $item->publications;
            $row = [
                'Pesanan' => $item->order->code, 'Event' => $item->event_name, 'Paket' => $item->package_snapshot['name'],
                'Jenis' => $item->order->type, 'Status' => Labels::status($item->status), 'Publikasi' => $slots->count(),
                'Terbit' => $slots->where('status', 'published')->count(),
                'Belum terbit' => $slots->whereIn('status', ['pending_schedule', 'scheduled'])->count(),
                'Posting terlambat' => $slots->filter(fn ($slot) => $slot->status === 'scheduled' && $slot->scheduled_at?->lessThan(now()->subMinutes($grace)))->count(),
                'Insight tersedia' => $slots->where('insight_status', 'available')->count(),
                'Insight terlambat' => $slots->filter(fn ($slot) => $slot->status === 'published' && in_array($slot->insight_status, ['pending', 'overdue'], true) && $slot->insight_due_at?->isPast())->count(),
                'PIC' => $slots->pluck('assignee.name')->filter()->unique()->join(', '),
            ];
            if ($finance) {
                $collected = $item->order->paid_at ? $item->pricing['total'] : 0;
                $refund = $this->refundShare($item->order, $item->id);
                $row += [
                    'Pembayaran' => Labels::status($item->order->payment_status), 'Bruto' => $item->pricing['unit'],
                    'Diskon promo' => $item->pricing['promo'], 'Diskon voucher' => $item->pricing['voucher'],
                    'Dasar sebelum pajak' => $item->pricing['tax_base'], 'Pajak' => $item->pricing['tax'],
                    'Biaya platform' => $item->pricing['platform_fee'] ?? 0, 'Biaya pembayaran' => $item->pricing['payment_fee'] ?? 0,
                    'Total tagihan' => $item->pricing['total'], 'Dibayar terverifikasi' => $collected,
                    'Refund terverifikasi' => $refund,
                    'Diterima setelah refund (termasuk pajak)' => $collected - $refund,
                ];
            }
            yield $row;
        }
    }

    private function refundShare(Order $order, int $itemId): int
    {
        $refund = min((int) $order->attempts->sum('verified_refunds'), $order->totals['total']);
        if ($refund === 0) {
            return 0;
        }

        $throughPreviousItem = 0;
        foreach ($order->items as $item) {
            $throughThisItem = $throughPreviousItem + $item->pricing['total'];
            if ($item->id === $itemId) {
                return intdiv($refund * $throughThisItem, $order->totals['total'])
                    - intdiv($refund * $throughPreviousItem, $order->totals['total']);
            }
            $throughPreviousItem = $throughThisItem;
        }

        return 0;
    }

    public function export(array $filters, bool $finance)
    {
        return $this->downloadCsv($this->rows($filters, $finance), 'ilbmedia-laporan.csv');
    }

    public function exportSettlement(array $filters)
    {
        return $this->downloadCsv($this->settlementRows($filters), 'ilbmedia-settlement.csv');
    }

    private function settlementRows(array $filters): iterable
    {
        $orders = $this->items($filters)->reorder()->select('order_id');
        $attempts = PaymentAttempt::query()->with('order:id,code')
            ->withSum(['refunds as verified_refunds' => fn ($query) => $query->where('status', 'succeeded')], 'amount')
            ->whereIn('order_id', $orders)->whereNotNull('payment_id')
            ->when($filters['channel'] ?? null, fn ($query, $channel) => $query->where('channel', $channel));
        foreach ($attempts->lazyById(250) as $attempt) {
            $details = $attempt->settlement_details ?? [];
            yield [
                'Pesanan' => $attempt->order->code, 'Mode' => $attempt->mode, 'Metode' => $attempt->channel,
                'Penyedia pembayaran' => $attempt->provider, 'Status pembayaran' => $attempt->status, 'ID pembayaran' => $attempt->payment_id,
                'ID transaksi Xendit' => $details['transaction_id'] ?? null,
                'Nominal IDR' => $attempt->amount, 'Refund terverifikasi IDR' => (int) $attempt->verified_refunds,
                'Status settlement' => $details['settlement_status'] ?? null,
                'Estimasi biaya merchant IDR' => $details['merchant_fee'] ?? null,
                'Biaya peserta IDR' => $details['payment_fee'] ?? null,
                'Status biaya' => $details['fee_status'] ?? null,
                'Biaya Xendit IDR' => $details['fees']['xendit_fee'] ?? null,
                'PPN biaya IDR' => $details['fees']['value_added_tax'] ?? null,
                'Pajak dipotong Xendit IDR' => $details['fees']['xendit_withholding_tax'] ?? null,
                'Pajak dipotong pihak ketiga IDR' => $details['fees']['third_party_withholding_tax'] ?? null,
                'Neto versi Xendit IDR' => $details['net_amount'] ?? null,
                'Pembaruan Xendit UTC' => $details['provider_updated_at'] ?? null,
                'Estimasi settlement UTC' => $details['estimated_settlement_time'] ?? null,
            ];
        }
    }

    private function downloadCsv(iterable $rows, string $file)
    {
        return response()->streamDownload(function () use ($rows) {
            $stream = fopen('php://output', 'wb');
            fwrite($stream, "\xEF\xBB\xBF");
            $first = true;
            foreach ($rows as $row) {
                if ($first) {
                    fputcsv($stream, array_keys($row), escape: '');
                    $first = false;
                }
                fputcsv($stream, array_map(static fn ($value) => is_string($value) && preg_match('/^\s*[=+@-]/', $value) ? "'".$value : $value, $row), escape: '');
            }
            if ($first) {
                fputcsv($stream, ['Belum ada transaksi sesuai filter'], escape: '');
            }
            fclose($stream);
        }, $file, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
