<?php

namespace App\Services;

use App\Models\Order;
use App\Models\PaymentAttempt;
use App\Models\Refund;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

class Midtrans
{
    public function __construct(private PaymentLifecycle $lifecycle) {}

    public function channels(): array
    {
        return $this->serverKey(config('ilb.midtrans.mode')) ? ['QRIS'] : [];
    }

    public function start(Order $order, string $channel): PaymentAttempt
    {
        abort_unless(in_array($channel, $this->channels(), true), 422, 'Metode pembayaran tidak tersedia.');
        [$attempt, $created] = $this->lifecycle->reserve($order, $channel, 'midtrans', config('ilb.midtrans.mode'));
        if (! $created && ! $this->resumeUncertainCharge($attempt)) {
            return $attempt;
        }

        try {
            $response = $this->client($attempt->mode)->post('/v2/charge', [
                'payment_type' => 'qris',
                'transaction_details' => ['order_id' => $attempt->reference, 'gross_amount' => $attempt->amount],
            ]);
        } catch (ConnectionException) {
            $this->markUnconfirmed($attempt, 'unknown');
            abort(503, 'Status pembuatan QRIS sedang diperiksa.');
        }

        $data = $response->json();
        $code = (string) (is_array($data) ? ($data['status_code'] ?? '') : '');
        if (! $response->successful() || $code !== '201') {
            $this->markUnconfirmed($attempt, in_array($code, ['400', '401', '403', '411', '412', '413'], true) ? 'rejected' : 'unknown');
            abort(503, 'Instruksi pembayaran belum tersedia. Cek kembali status pesanan Anda.');
        }

        try {
            $this->apply($attempt, $data);
        } catch (HttpException $error) {
            $this->markUnconfirmed($attempt, 'unknown');
            throw $error;
        }

        return $attempt->refresh();
    }

    public function webhook(string $mode, array $payload): void
    {
        $reference = $payload['order_id'] ?? null;
        abort_unless(is_string($reference) && Str::isUuid($reference), 422);
        $secret = config("ilb.midtrans.${mode}_signature_key") ?: $this->serverKey($mode);
        $code = $payload['status_code'] ?? null;
        $amount = $payload['gross_amount'] ?? null;
        $signature = $payload['signature_key'] ?? null;
        abort_unless($secret && is_string($code) && is_string($amount) && is_string($signature)
            && hash_equals(hash('sha512', $reference.$code.$amount.$secret), $signature), 401);

        $attempt = PaymentAttempt::where('provider', 'midtrans')->where('mode', $mode)->where('reference', $reference)->firstOrFail();
        $this->reconcile($attempt, notification: true);
    }

    public function reconcile(PaymentAttempt $attempt, bool $notification = false): void
    {
        try {
            $response = $this->client($attempt->mode)->get('/v2/'.$attempt->reference.'/status');
        } catch (ConnectionException) {
            abort(503, 'Midtrans belum dapat dihubungi.');
        }
        $data = $response->json();
        if (! $notification && ! $attempt->request_id && in_array($attempt->status, ['creating', 'unknown'], true)
            && ($response->status() === 404 || (string) ($data['status_code'] ?? '') === '404')) {
            if ($attempt->updated_at->lte(now()->subMinutes(2))) {
                $this->markUnconfirmed($attempt, 'unknown');
            }

            return;
        }
        abort_unless($response->successful() && is_array($data), 502, 'Status Midtrans belum bisa diperiksa.');
        $this->apply($attempt, $data);
    }

    public function qr(PaymentAttempt $attempt): string
    {
        $id = $attempt->request_id;
        abort_unless(is_string($id) && Str::isUuid($id), 404);
        try {
            $response = Http::baseUrl($this->baseUrl($attempt->mode))->connectTimeout(3)->timeout(5)
                ->withoutRedirecting()->get('/v2/qris/'.$id.'/qr-code');
        } catch (ConnectionException) {
            abort(503, 'Gambar QRIS belum tersedia. Muat ulang halaman pesanan.');
        }
        $body = $response->body();
        abort_unless($response->successful() && strlen($body) < 1_000_000 && str_starts_with($body, "\x89PNG\r\n\x1a\n"), 502, 'Gambar QRIS belum tersedia.');

        return $body;
    }

    public function refund(PaymentAttempt $attempt, int $amount): Refund
    {
        $client = $this->client($attempt->mode);
        $refund = $this->lifecycle->reserveRefund($attempt, $amount);
        try {
            $response = $client->post('/v2/'.$attempt->reference.'/refund', [
                'refund_key' => $refund->reference,
                'amount' => $refund->amount,
                'reason' => 'Pengembalian dana pesanan ILB Media',
            ]);
        } catch (ConnectionException) {
            abort(503, 'Status pengajuan refund belum dapat dipastikan.');
        }
        $data = $response->json();
        $code = (string) ($data['status_code'] ?? '');
        if (! $response->successful() || $code !== '200') {
            if (in_array($code, ['401', '412', '414'], true)) {
                Refund::whereKey($refund->id)->where('status', 'unknown')->update(['status' => 'failed']);
            }
            abort(502, 'Pengajuan refund Midtrans belum dapat dikonfirmasi.');
        }

        $this->reconcile($attempt);

        return $refund->refresh();
    }

    private function resumeUncertainCharge(PaymentAttempt $attempt): bool
    {
        if ($attempt->provider !== 'midtrans' || $attempt->request_id
            || ! in_array($attempt->status, ['creating', 'unknown'], true)
            || $attempt->updated_at->gt(now()->subMinutes(2))) {
            return false;
        }

        $this->reconcile($attempt);
        $attempt->refresh();

        // Midtrans identifies a charge by order_id. Retry using the existing reference.
        return PaymentAttempt::whereKey($attempt->id)->where('status', 'unknown')->whereNull('request_id')
            ->update(['status' => 'creating']) === 1;
    }

    private function apply(PaymentAttempt $attempt, array $data): void
    {
        DB::transaction(function () use ($attempt, $data) {
            $order = Order::query()->lockForUpdate()->findOrFail($attempt->order_id);
            $fresh = $order->attempts()->lockForUpdate()->findOrFail($attempt->id);
            $id = $data['transaction_id'] ?? null;
            abort_unless($fresh->provider === 'midtrans' && is_string($id) && Str::isUuid($id)
                && (! $fresh->request_id || $fresh->request_id === $id)
                && ($data['order_id'] ?? null) === $fresh->reference
                && ($data['payment_type'] ?? null) === 'qris'
                && ($data['currency'] ?? 'IDR') === 'IDR'
                && $this->matchesAmount($data['gross_amount'] ?? null, $fresh->amount), 422, 'Data transaksi Midtrans tidak cocok.');

            $status = $data['transaction_status'] ?? null;
            if (in_array($status, ['settlement', 'refund', 'partial_refund'], true)) {
                abort_unless((string) ($data['status_code'] ?? '') === '200'
                    && ($data['fraud_status'] ?? 'accept') === 'accept', 422);
                if (! in_array($fresh->status, ['paid', 'late_paid_review', 'duplicate_paid'], true)) {
                    $this->lifecycle->settle($order, $fresh, $id, $id);
                }
                $this->applyRefunds($order, $fresh, $data['refunds'] ?? []);

                return;
            }
            if (in_array($fresh->status, ['paid', 'late_paid_review', 'duplicate_paid', 'expired', 'rejected'], true)) {
                return;
            }
            if (in_array($status, ['expire', 'cancel', 'deny', 'failure'], true)) {
                $fresh->update(['request_id' => $id, 'status' => 'expired', 'actions' => null]);
                $this->lifecycle->expire($order, $fresh);

                return;
            }
            if ($status === 'pending') {
                $fresh->update(['request_id' => $id, 'status' => 'pending', 'actions' => [['descriptor' => 'QR_IMAGE']]]);
            }
        }, 3);
    }

    private function applyRefunds(Order $order, PaymentAttempt $attempt, array $rows): void
    {
        foreach ($rows as $row) {
            $id = $row['refund_chargeback_id'] ?? $row['refund_chargeback_uuid'] ?? null;
            $reference = $row['refund_key'] ?? null;
            if ((! is_int($id) && ! is_string($id)) || ! is_string($reference)) {
                continue;
            }
            $providerId = 'midtrans-'.$id;
            $refund = $attempt->refunds()->where('reference', $reference)->lockForUpdate()->first();
            if (! $refund && filled($row['bank_confirmed_at'] ?? null)
                && preg_match('/^([1-9][0-9]{0,7})(?:\.00)?$/D', (string) ($row['refund_amount'] ?? ''), $matches)) {
                $refund = $attempt->refunds()->firstOrCreate(['provider_id' => $providerId], [
                    'reference' => (string) Str::uuid(), 'status' => 'unknown', 'amount' => (int) $matches[1],
                ]);
            }
            if ($refund && $this->matchesAmount($row['refund_amount'] ?? null, $refund->amount)) {
                $this->lifecycle->applyRefund($order, $attempt, $refund, filled($row['bank_confirmed_at'] ?? null) ? 'succeeded' : 'pending', $providerId);
            }
        }
    }

    private function matchesAmount(mixed $value, int $amount): bool
    {
        return (is_int($value) || is_string($value))
            && in_array((string) $value, [(string) $amount, $amount.'.00'], true);
    }

    private function markUnconfirmed(PaymentAttempt $attempt, string $status): void
    {
        PaymentAttempt::whereKey($attempt->id)->where('status', 'creating')->update(['status' => $status]);
    }

    private function client(string $mode): PendingRequest
    {
        $key = $this->serverKey($mode);
        abort_unless($key, 503, 'Pembayaran Midtrans belum dikonfigurasi.');

        return Http::baseUrl($this->baseUrl($mode))->withBasicAuth($key, '')->acceptJson()
            ->connectTimeout(5)->timeout(15)->withoutRedirecting();
    }

    private function baseUrl(string $mode): string
    {
        return $mode === 'live' ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';
    }

    private function serverKey(string $mode): ?string
    {
        return in_array($mode, ['test', 'live'], true) ? config("ilb.midtrans.${mode}_key") : null;
    }
}
