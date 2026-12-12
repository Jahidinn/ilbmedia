<?php

namespace App\Services;

use App\Models\Order;
use App\Models\PaymentAttempt;
use App\Models\Refund;
use App\Models\WebhookLog;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\HttpException;

class Xendit
{
    private const VERSION = '2024-11-11';

    public function channels(): array
    {
        $mode = config('ilb.xendit.mode');

        return config("ilb.xendit.${mode}_key") && config("ilb.xendit.${mode}_token")
            ? array_values(array_intersect(['QRIS'], config('ilb.xendit.channels')))
            : [];
    }

    private function client(string $mode, bool $paymentsApi = true): PendingRequest
    {
        $key = config("ilb.xendit.${mode}_key");
        abort_unless(in_array($mode, ['test', 'live'], true) && $key, 503, 'Pembayaran belum dikonfigurasi.');

        $client = Http::baseUrl('https://api.xendit.co')->withBasicAuth($key, '')->acceptJson()
            ->connectTimeout(5)->timeout(15)->withoutRedirecting();

        return $paymentsApi ? $client->withHeaders(['api-version' => self::VERSION]) : $client;
    }

    public function start(Order $order, string $channel): PaymentAttempt
    {
        abort_unless(in_array($channel, $this->channels(), true), 422, 'Metode pembayaran tidak tersedia.');
        [$attempt, $created] = app(PaymentLifecycle::class)->reserve($order, $channel, 'xendit', config('ilb.xendit.mode'));
        if (! $created) {
            return $attempt;
        }

        try {
            $response = $this->client($attempt->mode)->post('/v3/payment_requests', [
                'reference_id' => $attempt->reference, 'type' => 'PAY', 'country' => 'ID', 'currency' => 'IDR',
                'request_amount' => $attempt->amount, 'capture_method' => 'AUTOMATIC', 'channel_code' => $attempt->channel,
            ]);
        } catch (ConnectionException) {
            PaymentAttempt::whereKey($attempt->id)->where('status', 'creating')->update(['status' => 'unknown']);
            throw new HttpException(503, 'Status pembuatan pembayaran sedang diperiksa. Jangan melakukan pembayaran baru.');
        }
        if (! $response->successful()) {
            $definitive = in_array($response->status(), [400, 401, 403, 422], true);
            PaymentAttempt::whereKey($attempt->id)->where('status', 'creating')->update(['status' => $definitive ? 'rejected' : 'unknown']);
            Audit::record('payment.create_failed', $order, ['attempt' => $attempt->id, 'http_status' => $response->status()]);
            throw new HttpException(503, 'Instruksi pembayaran belum tersedia. Cek status pesanan Anda.');
        }
        $data = $response->json();
        $this->applyRequest($attempt, $data);

        return $attempt->refresh();
    }

    public function webhook(string $mode, string $token, array $payload): void
    {
        $secret = config("ilb.xendit.${mode}_token");
        abort_unless(in_array($mode, ['test', 'live'], true) && is_string($secret) && strlen($secret) > 0 && hash_equals($secret, $token), 401);
        $event = $payload['event'] ?? '';
        $data = $payload['data'] ?? [];
        $business = config('ilb.xendit.business_id');
        abort_if($business && ($payload['business_id'] ?? null) !== $business, 422);
        if (! in_array($event, ['payment.capture', 'payment.failure', 'payment_request.expiry', 'refund.succeeded', 'refund.failed'], true)) {
            return;
        }
        abort_unless(is_array($data) && is_string($data['reference_id'] ?? null), 422);
        $fingerprint = hash('sha256', implode('|', [$mode, $event, $data['reference_id'], is_string($data['payment_id'] ?? null) ? $data['payment_id'] : '', is_string($data['refund_id'] ?? null) ? $data['refund_id'] : '']));
        DB::transaction(function () use ($mode, $event, $data, $fingerprint) {
            $log = WebhookLog::createOrFirst(['fingerprint' => $fingerprint], ['event' => $event, 'reference' => substr($data['reference_id'], 0, 120)]);
            if (! $log->wasRecentlyCreated) {
                return;
            }
            if (str_starts_with($event, 'refund.')) {
                $refund = Refund::where('reference', $data['reference_id'])->firstOrFail();
                abort_unless($refund->attempt->provider === 'xendit' && $refund->attempt->mode === $mode
                    && ($data['status'] ?? null) === ($event === 'refund.succeeded' ? 'SUCCEEDED' : 'FAILED'), 422);
                $this->applyRefund($refund, $data);

                return;
            }
            $attempt = PaymentAttempt::where('provider', 'xendit')->where('reference', $data['reference_id'])->where('mode', $mode)->firstOrFail();
            if ($event === 'payment_request.expiry') {
                abort_unless(($data['status'] ?? null) === 'EXPIRED', 422);
                $this->applyRequest($attempt, $data);
            } else {
                abort_unless(($data['status'] ?? null) === ($event === 'payment.capture' ? 'SUCCEEDED' : 'FAILED'), 422);
                $this->applyPayment($attempt, $data);
            }
        }, 3);
    }

    public function reconcile(PaymentAttempt $attempt): void
    {
        abort_unless($attempt->request_id, 409, 'Gunakan ID permintaan dari dashboard Xendit untuk rekonsiliasi.');
        $client = $this->client($attempt->mode);
        $data = $client->get('/v3/payment_requests/'.$attempt->request_id)->throw()->json();
        $this->applyRequest($attempt, $data);
        if ($id = $data['latest_payment_id'] ?? null) {
            abort_unless($this->providerId($id, 'py'), 422);
            $this->applyPayment($attempt, $client->get('/v3/payments/'.$id)->throw()->json());
        }
        foreach ($attempt->refunds()->whereIn('status', ['pending', 'unknown'])->get() as $refund) {
            if ($refund->provider_id) {
                $this->applyRefund($refund, $client->get('/v3/refunds/'.$refund->provider_id)->throw()->json());
            }
        }
    }

    public function attachRequest(PaymentAttempt $attempt, string $id): void
    {
        abort_unless($this->providerId($id, 'pr'), 422);
        $data = $this->client($attempt->mode)->get('/v3/payment_requests/'.$id)->throw()->json();
        $this->applyRequest($attempt, $data);
        $this->reconcile($attempt->refresh());
    }

    private function applyRequest(PaymentAttempt $attempt, array $data): void
    {
        DB::transaction(function () use ($attempt, $data) {
            $order = Order::query()->lockForUpdate()->findOrFail($attempt->order_id);
            $fresh = $order->attempts()->lockForUpdate()->findOrFail($attempt->id);
            $this->assertRequest($fresh, $data);
            if (in_array($fresh->status, ['paid', 'duplicate_paid', 'late_paid_review'], true)) {
                return;
            }
            $remote = $data['status'] ?? null;
            $status = match ($remote) {
                'EXPIRED','CANCELED' => 'expired',
                'FAILED' => 'rejected',
                'PENDING','REQUIRES_ACTION','SUCCEEDED','ACCEPTING_PAYMENTS' => 'pending',
                default => 'unknown',
            };
            if ($fresh->status === 'expired' && $status !== 'expired') {
                return;
            }
            if ($fresh->status === 'failed_payment' && $status === 'pending') {
                $status = 'failed_payment';
            }
            $actions = collect(is_array($data['actions'] ?? null) ? $data['actions'] : [])
                ->filter(fn ($action) => is_array($action) && ($action['type'] ?? null) === 'PRESENT_TO_CUSTOMER'
                    && ($action['descriptor'] ?? null) === 'QR_STRING' && is_string($action['value'] ?? null) && strlen($action['value']) < 3000)
                ->map(fn ($action) => ['descriptor' => 'QR_STRING', 'value' => $action['value']])->values()->all();
            $fresh->update([
                'request_id' => $data['payment_request_id'], 'status' => $status,
                'actions' => $status === 'pending' ? ($actions ?: $fresh->actions) : null,
            ]);
            if ($status === 'expired' && $fresh->wasChanged('status')) {
                app(PaymentLifecycle::class)->expire($order, $fresh);
            }
        }, 3);
    }

    private function assertRequest(PaymentAttempt $attempt, array $data): void
    {
        $requestId = $data['payment_request_id'] ?? null;
        abort_unless(($data['reference_id'] ?? null) === $attempt->reference
            && $this->providerId($requestId, 'pr')
            && (! $attempt->request_id || $attempt->request_id === $requestId)
            && ($data['channel_code'] ?? null) === $attempt->channel
            && ($data['currency'] ?? null) === $attempt->currency
            && $this->amountMatches($data['request_amount'] ?? null, $attempt->amount), 422);
        $business = config('ilb.xendit.business_id');
        abort_if($business && ($data['business_id'] ?? null) !== $business, 422);
    }

    private function applyPayment(PaymentAttempt $attempt, array $data): void
    {
        DB::transaction(function () use ($attempt, $data) {
            $order = Order::query()->lockForUpdate()->findOrFail($attempt->order_id);
            $fresh = $order->attempts()->lockForUpdate()->findOrFail($attempt->id);
            $this->assertRequest($fresh, $data);
            $paymentId = $data['payment_id'] ?? null;
            abort_unless($this->providerId($paymentId, 'py') && (! $fresh->payment_id || $fresh->payment_id === $paymentId), 422);
            if (in_array($fresh->status, ['paid', 'late_paid_review', 'duplicate_paid'], true)) {
                return;
            }
            $remote = $data['status'] ?? null;
            if ($remote === 'FAILED') {
                if ($fresh->status !== 'expired') {
                    $fresh->update(['status' => 'failed_payment', 'request_id' => $data['payment_request_id']]);
                    Audit::record('payment.failed', $order, ['attempt' => $fresh->id]);
                }

                return;
            }
            if ($remote !== 'SUCCEEDED') {
                return;
            }
            $total = collect($data['captures'] ?? [])->sum(fn ($capture) => is_numeric($capture['capture_amount'] ?? null) ? $capture['capture_amount'] : 0);
            abort_unless($this->amountMatches($total, $fresh->amount), 422);
            app(PaymentLifecycle::class)->settle($order, $fresh, $data['payment_request_id'], $paymentId);
        }, 3);
    }

    public function syncSettlement(PaymentAttempt $attempt): void
    {
        abort_unless($this->providerId($attempt->payment_id, 'py') && in_array($attempt->status, ['paid', 'late_paid_review', 'duplicate_paid'], true), 422, 'Pembayaran perlu diverifikasi terlebih dahulu.');
        try {
            $response = $this->client($attempt->mode, paymentsApi: false)->get('/transactions', [
                'product_id' => $attempt->payment_id, 'types' => 'PAYMENT', 'limit' => 10,
            ]);
        } catch (ConnectionException) {
            abort(503, 'Xendit belum dapat dihubungi. Coba lagi nanti.');
        }
        abort_if(in_array($response->status(), [401, 403], true), 422, 'Periksa izin Transaction Read untuk API key Xendit pada mode transaksi ini.');
        abort_unless($response->successful(), 502, 'Daftar transaksi Xendit belum dapat dibaca.');
        $rows = $response->json('data');
        abort_unless(is_array($rows) && $response->json('has_more') === false, 502, 'Daftar transaksi Xendit belum dapat diverifikasi.');
        $matches = collect($rows)->filter(fn ($row) => is_array($row)
            && ($row['product_id'] ?? null) === $attempt->payment_id && ($row['type'] ?? null) === 'PAYMENT');
        abort_if($matches->isEmpty(), 422, 'Transaksi belum tersedia di daftar Xendit. Coba lagi nanti.');
        abort_unless($matches->count() === 1, 422, 'Ditemukan lebih dari satu transaksi untuk pembayaran ini.');
        $row = $matches->first();
        $business = config('ilb.xendit.business_id');
        $requestId = data_get($row, 'product_data.payment_request_id');
        abort_unless(($row['currency'] ?? null) === 'IDR'
            && ($row['status'] ?? null) === 'SUCCESS'
            && ($row['cashflow'] ?? null) === 'MONEY_IN'
            && is_string($row['id'] ?? null) && filled($row['id'])
            && $this->amountMatches($row['amount'] ?? null, $attempt->amount)
            && (! $business || ($row['business_id'] ?? null) === $business)
            && ($requestId === null || $requestId === $attempt->request_id), 422, 'Transaksi Xendit tidak cocok dengan pembayaran terverifikasi.');
        $updated = $this->settlementDate($row['updated'] ?? null);
        abort_unless($updated, 502, 'Waktu pembaruan transaksi Xendit tidak valid.');
        $fees = [];
        foreach (['xendit_fee', 'value_added_tax', 'xendit_withholding_tax', 'third_party_withholding_tax'] as $field) {
            $fees[$field] = $this->settlementMoney(data_get($row, 'fee.'.$field));
        }
        $details = [
            'transaction_id' => $row['id'],
            'provider_updated_at' => $updated,
            'settlement_status' => $this->settlementState($row['settlement_status'] ?? null, ['PENDING', 'EARLY_SETTLED', 'SETTLED']),
            'estimated_settlement_time' => $this->settlementDate($row['estimated_settlement_time'] ?? null),
            'fee_status' => $this->settlementState(data_get($row, 'fee.status'), ['PENDING', 'COMPLETED', 'CANCELED', 'REVERSED', 'NOT_APPLICABLE']),
            'fees' => $fees,
            'net_amount' => ($row['net_amount_currency'] ?? null) === 'IDR' ? $this->settlementMoney($row['net_amount'] ?? null) : null,
        ];
        DB::transaction(function () use ($attempt, $details) {
            $fresh = PaymentAttempt::query()->lockForUpdate()->findOrFail($attempt->id);
            abort_unless($fresh->payment_id === $attempt->payment_id && $fresh->mode === $attempt->mode, 409);
            $current = $fresh->settlement_details;
            if ($current && ($current['provider_updated_at'] > $details['provider_updated_at'] || $current === $details)) {
                return;
            }
            $fresh->update(['settlement_details' => $details]);
            Audit::record('payment.settlement_synced', $fresh->order, [
                'attempt' => $fresh->id, 'transaction_id' => $details['transaction_id'], 'settlement_status' => $details['settlement_status'],
            ]);
        }, 3);
    }

    private function settlementDate(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}T/', $value)) {
            return null;
        }
        try {
            return Carbon::parse($value)->utc()->format('Y-m-d\TH:i:s.u\Z');
        } catch (\InvalidArgumentException) {
            return null;
        }
    }

    private function settlementMoney(mixed $value): ?string
    {
        return is_int($value) || (is_float($value) && is_finite($value)) ? rtrim(rtrim(number_format($value, 4, '.', ''), '0'), '.') : null;
    }

    private function settlementState(mixed $value, array $states): ?string
    {
        return in_array($value, $states, true) ? $value : null;
    }

    public function refund(PaymentAttempt $attempt, int $amount): Refund
    {
        $refund = app(PaymentLifecycle::class)->reserveRefund($attempt, $amount);
        try {
            $response = $this->client($attempt->mode)->post('/v3/refunds', [
                'reference_id' => $refund->reference, 'payment_id' => $attempt->payment_id, 'amount' => $amount, 'reason' => 'REQUESTED_BY_CUSTOMER',
            ]);
        } catch (ConnectionException) {
            throw new HttpException(503, 'Status pengajuan refund belum dapat dipastikan.');
        }
        if (! $response->successful()) {
            if (in_array($response->status(), [400, 401, 403, 422], true)) {
                Refund::whereKey($refund->id)->where('status', 'unknown')->update(['status' => 'failed']);
            }
            throw new HttpException(503, 'Pengajuan refund belum dapat dikonfirmasi.');
        }
        $this->applyRefund($refund, $response->json());

        return $refund->refresh();
    }

    private function applyRefund(Refund $refund, array $data): void
    {
        $attempt = $refund->attempt;
        DB::transaction(function () use ($refund, $attempt, $data) {
            $order = Order::query()->lockForUpdate()->findOrFail($attempt->order_id);
            $fresh = Refund::query()->lockForUpdate()->findOrFail($refund->id);
            $id = $data['refund_id'] ?? null;
            $status = strtolower($data['status'] ?? '');
            abort_unless($this->providerId($id, 'rfd') && (! $fresh->provider_id || $fresh->provider_id === $id)
                && ($data['reference_id'] ?? null) === $fresh->reference && ($data['payment_id'] ?? null) === $attempt->payment_id
                && ($data['currency'] ?? null) === $attempt->currency && $this->amountMatches($data['amount'] ?? null, $fresh->amount)
                && in_array($status, ['pending', 'failed', 'succeeded'], true), 422);
            app(PaymentLifecycle::class)->applyRefund($order, $attempt, $fresh, $status, $id);
        }, 3);
    }

    private function providerId(mixed $id, string $prefix): bool
    {
        return is_string($id) && (bool) preg_match('/^'.preg_quote($prefix, '/').'-[a-f0-9-]{36}$/D', $id);
    }

    private function amountMatches(mixed $amount, int $expected): bool
    {
        return (is_int($amount) || is_float($amount)) && (float) $amount === (float) $expected;
    }
}
