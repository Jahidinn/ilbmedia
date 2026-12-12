<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Package;
use App\Services\Checkout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class MidtransTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Queue::fake();
        Http::preventStrayRequests();
        config([
            'ilb.payment_provider' => 'midtrans',
            'ilb.midtrans.mode' => 'test',
            'ilb.midtrans.test_key' => 'sandbox-key',
            'ilb.midtrans.test_signature_key' => 'test-signature',
        ]);
    }

    public function test_custom_qris_and_verified_settlement_are_idempotent(): void
    {
        $order = $this->order();
        $id = (string) Str::uuid();
        $status = [];
        Http::fake([
            'https://api.sandbox.midtrans.com/v2/charge' => fn ($request) => Http::response([
                'status_code' => '201', 'transaction_status' => 'pending', 'transaction_id' => $id,
                'order_id' => $request['transaction_details']['order_id'],
                'gross_amount' => $request['transaction_details']['gross_amount'].'.00', 'payment_type' => 'qris',
            ]),
            'https://api.sandbox.midtrans.com/v2/qris/*' => Http::response("\x89PNG\r\n\x1a\n"),
            'https://api.sandbox.midtrans.com/v2/*/status' => function () use (&$status) {
                return Http::response($status);
            },
        ]);

        $pay = route('orders.pay', $order);
        $this->post($pay, ['channel' => 'QRIS'])->assertNotFound();
        $this->withSession(['orders.'.$order->id => ['expires' => now()->addMinute()->timestamp, 'version' => $order->access_version]]);
        $this->post($pay, ['channel' => 'QRIS'])->assertRedirect(route('orders.show', $order));
        $this->post($pay, ['channel' => 'QRIS'])->assertRedirect(route('orders.show', $order));
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Basic '.base64_encode('sandbox-key:'))
            && $request['payment_type'] === 'qris' && $request['transaction_details']['gross_amount'] === 25000);
        $this->get(route('orders.qr', $order))->assertOk()->assertHeader('Content-Type', 'image/png');

        $attempt = $order->attempts()->sole();
        $this->assertSame('midtrans', $attempt->provider);
        $notification = ['order_id' => $attempt->reference, 'status_code' => '200', 'gross_amount' => '25000.00'];
        $signature = hash('sha512', $attempt->reference.'200'.'25000.00'.'test-signature');
        $endpoint = route('webhooks.midtrans', 'test');
        $this->postJson($endpoint, $notification + ['signature_key' => 'incorrect'])->assertUnauthorized();
        $status = $notification + ['transaction_status' => 'settlement', 'transaction_id' => $id, 'payment_type' => 'qris'];
        $status['gross_amount'] = '24999.00';
        $this->postJson($endpoint, $notification + ['signature_key' => $signature])->assertUnprocessable();
        $this->assertSame('pending', $order->refresh()->payment_status);
        $status['gross_amount'] = '25000.00';
        $this->postJson($endpoint, $notification + ['signature_key' => $signature])->assertOk();
        $this->postJson($endpoint, $notification + ['signature_key' => $signature])->assertOk();
        $status['transaction_status'] = 'expire';
        $this->postJson($endpoint, $notification + ['signature_key' => $signature])->assertOk();

        $this->assertSame('paid', $order->refresh()->payment_status);
        $this->assertSame('paid', $order->invoice->status);
        $this->assertSame('awaiting_material', $order->items()->sole()->status);
        $this->assertDatabaseCount('payment_attempts', 1);
        $this->assertSame(1, $order->history()->where('action', 'payment.paid')->count());

        $status['transaction_status'] = 'partial_refund';
        $status['refunds'] = [['refund_chargeback_id' => 1234, 'refund_key' => 'dashboard-refund', 'refund_amount' => '5000.00']];
        $this->postJson($endpoint, $notification + ['signature_key' => $signature])->assertOk();
        $this->assertSame('paid', $order->refresh()->payment_status);
        $status['refunds'][0]['bank_confirmed_at'] = '2026-12-11 12:30:00';
        $this->postJson($endpoint, $notification + ['signature_key' => $signature])->assertOk();
        $this->postJson($endpoint, $notification + ['signature_key' => $signature])->assertOk();
        $this->assertSame('partially_refunded', $order->refresh()->payment_status);
        $this->assertSame('succeeded', $attempt->refunds()->sole()->status);
    }

    public function test_uncertain_charge_is_retried_with_the_same_reference(): void
    {
        $this->freezeTime();
        $order = $this->order();
        $references = [];
        Http::fake([
            'https://api.sandbox.midtrans.com/v2/*/status' => Http::response(['status_code' => '404'], 404),
            'https://api.sandbox.midtrans.com/v2/charge' => function ($request) use (&$references) {
                $references[] = $request['transaction_details']['order_id'];
                if (count($references) === 1) {
                    return Http::response(['status_code' => '500'], 500);
                }

                return Http::response([
                    'status_code' => '201', 'transaction_status' => 'pending', 'transaction_id' => (string) Str::uuid(),
                    'order_id' => $request['transaction_details']['order_id'], 'gross_amount' => '25000.00', 'payment_type' => 'qris',
                ]);
            },
        ]);
        $this->withSession(['orders.'.$order->id => ['expires' => now()->addHour()->timestamp, 'version' => $order->access_version]]);
        $pay = route('orders.pay', $order);
        $this->post($pay, ['channel' => 'QRIS'])->assertServiceUnavailable();
        $this->post($pay, ['channel' => 'QRIS'])->assertRedirect();
        $this->assertCount(1, $references);

        $this->travel(3)->minutes();
        $this->post($pay, ['channel' => 'QRIS'])->assertRedirect();
        $attempt = $order->attempts()->sole();
        $this->assertSame([$attempt->reference, $attempt->reference], $references);
        $this->assertSame('pending', $attempt->status);
    }

    private function order(): Order
    {
        $package = Package::where('slug', 'basic')->sole();
        $package->update(['is_active' => true]);

        return app(Checkout::class)->place([
            'type' => 'paid', 'name' => 'Tim Event', 'whatsapp' => '081234567890',
            'email' => 'payment@example.test', 'checkout_key' => (string) Str::uuid(),
            'cart' => [['package_id' => $package->id, 'quantity' => 1, 'event_name' => 'Event']],
        ]);
    }
}
