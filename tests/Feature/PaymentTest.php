<?php

namespace Tests\Feature;

use App\Models\DiscountUsage;
use App\Models\Order;
use App\Models\Package;
use App\Models\PaymentAttempt;
use App\Models\Role;
use App\Models\User;
use App\Models\Voucher;
use App\Services\Checkout;
use App\Services\PaymentLifecycle;
use App\Services\Xendit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private const REQUEST_ID = 'pr-a8417075-06d4-4f6b-8dba-957db52217d1';

    private const PAYMENT_ID = 'py-8051af9f-6c8a-4d23-8883-948aea3c0094';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Queue::fake();
        Http::preventStrayRequests();
        config([
            'ilb.payment_provider' => 'xendit', 'ilb.xendit.mode' => 'test', 'ilb.xendit.test_key' => 'test-only',
            'ilb.xendit.test_token' => 'callback-only', 'ilb.xendit.business_id' => 'business-test', 'ilb.xendit.channels' => ['QRIS'],
        ]);
    }

    public function test_documented_request_idempotency_and_order_status_from_verified_capture(): void
    {
        $order = $this->order();
        $service = app(Xendit::class);
        Http::fake(fn ($request) => Http::response([
            'payment_request_id' => self::REQUEST_ID, 'reference_id' => $request['reference_id'], 'country' => 'ID', 'currency' => 'IDR',
            'business_id' => 'business-test', 'channel_code' => 'QRIS', 'request_amount' => $request['request_amount'], 'status' => 'REQUIRES_ACTION',
            'actions' => [['type' => 'PRESENT_TO_CUSTOMER', 'descriptor' => 'QR_STRING', 'value' => '000201010212']],
        ]));
        $attempt = $service->start($order, 'QRIS');
        $second = $service->start($order, 'QRIS');
        $this->assertSame($attempt->id, $second->id);
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request->url() === 'https://api.xendit.co/v3/payment_requests'
            && $request->method() === 'POST' && $request->hasHeader('api-version', '2024-11-11')
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('test-only:'))
            && $request['type'] === 'PAY' && $request['country'] === 'ID' && $request['currency'] === 'IDR'
            && $request['capture_method'] === 'AUTOMATIC' && $request['channel_code'] === 'QRIS' && $request['request_amount'] === 25000);
        $this->assertSame('pending', $order->refresh()->payment_status);
        $this->withSession(['orders.'.$order->id => ['expires' => now()->addMinute()->timestamp, 'version' => $order->access_version]])->get(route('orders.qr', $order))->assertOk()->assertHeader('content-type', 'image/png');
        $this->getJson(route('orders.status', $order))->assertOk()->assertJsonPath('payment_status', 'pending');
        $unpaid = $this->getJson(route('orders.show', $order))->assertOk()->json('html');
        $this->assertStringNotContainsString('data-upload', $unpaid);
        $this->assertStringNotContainsString('data-portal-history', $unpaid);

        $capture = $this->capture($attempt);
        $this->webhook('payment.capture', $capture, 'bad')->assertUnauthorized();
        $this->webhook('payment.capture', array_replace($capture, ['currency' => 'USD']))->assertUnprocessable();
        $this->webhook('payment.capture', array_replace($capture, ['request_amount' => 24999]))->assertUnprocessable();
        $this->webhook('payment.capture', array_replace($capture, ['payment_request_id' => 'pr-b8417075-06d4-4f6b-8dba-957db52217d1']))->assertUnprocessable();
        $this->webhook('payment.capture', array_replace($capture, ['reference_id' => (string) Str::uuid()]))->assertNotFound();
        $this->webhook('payment.capture', $capture)->assertOk();
        $this->webhook('payment.capture', $capture)->assertOk();
        $this->webhook('payment_request.expiry', array_replace($capture, ['status' => 'EXPIRED']))->assertOk();
        $this->assertSame('paid', $order->refresh()->payment_status);
        $this->assertSame('awaiting_material', $order->items()->first()->status);
        $this->assertSame('paid', $order->invoice()->first()->status);
        $paid = $this->getJson(route('orders.show', $order))->assertOk()->json('html');
        $this->assertStringContainsString('data-upload', $paid);
        $this->assertStringContainsString('data-draft-form', $paid);
        $this->assertLessThan(strpos($paid, 'data-draft-form'), strpos($paid, 'data-upload'));
        $this->assertStringContainsString('data-portal-history', $paid);
        $this->assertDatabaseCount('webhook_logs', 2);
    }

    public function test_expiry_releases_discount_and_late_capture_flags_refund_review(): void
    {
        $order = $this->order(discount: true);
        $attempt = $this->attempt($order);
        $this->webhook('payment.failure', array_replace($this->capture($attempt), ['status' => 'FAILED']))->assertOk();
        $this->assertSame('failed_payment', $attempt->refresh()->status);
        $this->assertSame('reserved', DiscountUsage::sole()->status);
        $this->webhook('payment_request.expiry', array_replace($this->capture($attempt), ['status' => 'EXPIRED']))->assertOk();
        $this->assertSame('expired', $order->refresh()->payment_status);
        $this->assertSame('released', DiscountUsage::sole()->status);
        $this->webhook('payment.capture', $this->capture($attempt))->assertOk();
        $this->assertSame('late_paid_review', $order->refresh()->payment_status);
        $second = $attempt->replicate(['request_id', 'payment_id']);
        $second->fill(['status' => 'expired', 'reference' => (string) Str::uuid()])->save();
        $lifecycle = app(PaymentLifecycle::class);
        $lifecycle->settle($order, $second, 'request-2', 'payment-2');
        $this->assertSame('duplicate_paid', $second->refresh()->status);
        $refund = $lifecycle->reserveRefund($second, $second->amount);
        $lifecycle->applyRefund($order, $second, $refund, 'succeeded', 'refund-2');
        $this->assertSame('late_paid_review', $order->refresh()->payment_status);
        $this->assertNull($order->paid_at);
    }

    public function test_reconciliation_and_partial_then_full_refund(): void
    {
        $order = $this->order();
        $attempt = $this->attempt($order);
        $service = app(Xendit::class);
        Http::fake([
            'https://api.xendit.co/v3/payment_requests/*' => Http::response(array_replace($this->capture($attempt), ['latest_payment_id' => self::PAYMENT_ID])),
            'https://api.xendit.co/v3/payments/*' => Http::response($this->capture($attempt)),
            'https://api.xendit.co/v3/refunds' => fn ($request) => Http::response([
                'refund_id' => 'rfd-23fbbbfb-d11d-4c07-8a90-'.str_pad((string) $request['amount'], 12, '0', STR_PAD_LEFT),
                'reference_id' => $request['reference_id'], 'payment_id' => $request['payment_id'], 'currency' => 'IDR', 'amount' => $request['amount'], 'status' => 'PENDING',
            ]),
        ]);
        $service->reconcile($attempt);
        $this->assertSame('paid', $order->refresh()->payment_status);
        $attempt->refresh();
        foreach ([1000, 24000] as $amount) {
            $refund = $service->refund($attempt, $amount);
            $this->assertSame('pending', $refund->status);
            $body = [
                'refund_id' => $refund->provider_id, 'reference_id' => $refund->reference,
                'payment_id' => $attempt->payment_id, 'currency' => 'IDR', 'amount' => $amount, 'status' => 'SUCCEEDED',
            ];
            $this->webhook('refund.succeeded', $body)->assertOk();
            $this->webhook('refund.succeeded', $body)->assertOk();
            $this->assertSame($amount === 1000 ? 'partially_refunded' : 'refunded', $order->refresh()->payment_status);
        }
        $adjusted = $order->history()->where('action', 'refund.succeeded')->get()
            ->sum(fn ($entry) => $entry->context['adjustments']['amount'] ?? 0);
        $this->assertSame($attempt->amount, $adjusted);
        $this->assertSame('cancelled', $order->status);
        $this->assertSame('cancelled', $order->items()->first()->publications()->first()->status);
    }

    public function test_rejected_remote_request_can_retry_and_expired_full_price_order_can_retry(): void
    {
        $order = $this->order();
        $first = $this->attempt($order);
        $this->webhook('payment_request.expiry', array_replace($this->capture($first), ['status' => 'EXPIRED']))->assertOk();
        Http::fakeSequence()->push(['error_code' => 'API_VALIDATION_ERROR'], 400)->push([
            'payment_request_id' => 'pr-b8417075-06d4-4f6b-8dba-957db52217d1',
        ]);
        try {
            app(Xendit::class)->start($order, 'QRIS');
            $this->fail('Expected failure');
        } catch (HttpException $error) {
            $this->assertSame(503, $error->getStatusCode());
        }
        $this->assertDatabaseCount('payment_attempts', 2);
        $this->assertSame('rejected', $order->attempts()->latest('id')->first()->status);
    }

    public function test_settlement_sync_uses_the_verified_transaction_and_ignores_stale_updates(): void
    {
        $order = $this->order();
        $attempt = $this->attempt($order);
        $this->webhook('payment.capture', $this->capture($attempt))->assertOk();
        $attempt->refresh();
        $transaction = [
            'id' => 'txn-123', 'type' => 'PAYMENT', 'product_id' => self::PAYMENT_ID, 'status' => 'SUCCESS',
            'amount' => $attempt->amount, 'currency' => 'IDR', 'net_amount' => 24812.5, 'net_amount_currency' => 'IDR',
            'cashflow' => 'MONEY_IN', 'business_id' => 'business-test', 'updated' => '2026-12-01T02:00:00.350Z',
            'product_data' => ['payment_request_id' => self::REQUEST_ID, 'private' => 'discard'],
            'fee' => ['xendit_fee' => 175, 'value_added_tax' => 12.5, 'status' => 'COMPLETED'],
            'settlement_status' => 'SETTLED',
        ];
        $result = $transaction;
        Http::fake(['https://api.xendit.co/transactions*' => function () use (&$result) {
            return Http::response(['has_more' => false, 'data' => [$result]]);
        }]);
        $service = app(Xendit::class);
        $service->syncSettlement($attempt);
        Http::assertSent(fn ($request) => $request->method() === 'GET'
            && str_contains($request->url(), 'product_id='.self::PAYMENT_ID)
            && str_contains($request->url(), 'types=PAYMENT')
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('test-only:')));
        $details = $attempt->refresh()->settlement_details;
        $this->assertSame('SETTLED', $details['settlement_status']);
        $this->assertSame('24812.5', $details['net_amount']);
        $this->assertSame('12.5', $details['fees']['value_added_tax']);
        $this->assertNull($details['fees']['xendit_withholding_tax']);
        $this->assertArrayNotHasKey('product_data', $details);
        $result = array_replace($transaction, ['updated' => '2026-12-01T02:00:00.349Z', 'settlement_status' => 'PENDING']);
        $service->syncSettlement($attempt);
        $this->assertSame($details, $attempt->refresh()->settlement_details);
        $result['amount'] = 24999;
        try {
            $service->syncSettlement($attempt);
            $this->fail('Transaksi yang tidak cocok harus ditolak.');
        } catch (HttpException $exception) {
            $this->assertSame(422, $exception->getStatusCode());
        }
        $this->assertSame($details, $attempt->refresh()->settlement_details);
        $this->assertSame('paid', $order->refresh()->payment_status);
        $operations = User::factory()->create(['role_id' => Role::where('name', 'Operasional')->value('id')]);
        $finance = User::factory()->create(['role_id' => Role::where('name', 'Finance')->value('id')]);
        $csv = route('admin.reports.csv', ['view' => 'settlement']);
        $this->actingAs($operations)->get($csv)->assertForbidden();
        $download = $this->actingAs($finance)->get($csv)->assertOk()->assertDownload('ilbmedia-settlement.csv');
        $this->assertStringContainsString('txn-123', $download->streamedContent());
    }

    private function order(bool $discount = false): Order
    {
        $package = Package::where('slug', 'basic')->firstOrFail();
        $package->update(['is_active' => true]);
        if ($discount) {
            Voucher::create(['name' => 'Diskon', 'code' => 'SAVE', 'type' => 'fixed', 'value' => 1000, 'is_active' => true]);
        }

        return app(Checkout::class)->place([
            'type' => 'paid', 'name' => 'Tim Event', 'whatsapp' => '081234567890', 'email' => 'payment@example.test',
            'checkout_key' => (string) Str::uuid(), 'cart' => [['package_id' => $package->id, 'quantity' => 1, 'event_name' => 'Event']], 'voucher' => $discount ? 'SAVE' : null,
        ]);
    }

    private function attempt(Order $order): PaymentAttempt
    {
        return $order->attempts()->create([
            'mode' => 'test', 'channel' => 'QRIS', 'amount' => $order->totals['total'], 'status' => 'pending', 'reference' => (string) Str::uuid(), 'request_id' => self::REQUEST_ID,
        ]);
    }

    private function capture(PaymentAttempt $attempt): array
    {
        return [
            'reference_id' => $attempt->reference, 'payment_request_id' => self::REQUEST_ID, 'payment_id' => self::PAYMENT_ID,
            'business_id' => 'business-test', 'channel_code' => 'QRIS', 'currency' => 'IDR', 'request_amount' => $attempt->amount,
            'status' => 'SUCCEEDED', 'captures' => [['capture_amount' => $attempt->amount]],
        ];
    }

    private function webhook(string $event, array $data, string $token = 'callback-only')
    {
        return $this->postJson('/webhooks/xendit/test', ['event' => $event, 'business_id' => 'business-test', 'data' => $data], ['x-callback-token' => $token]);
    }
}
