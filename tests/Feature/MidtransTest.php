<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Package;
use App\Models\PaymentAttempt;
use App\Models\Setting;
use App\Services\Checkout;
use App\Services\Midtrans;
use App\Services\MidtransMethod;
use App\Services\PaymentFees;
use App\Services\PaymentLifecycle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpKernel\Exception\HttpException;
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

    public function test_status_poll_verifies_a_missed_webhook_and_limits_requests(): void
    {
        Setting::updateOrCreate(['key' => 'payment'], ['value' => ['expiry_minutes' => 30]]);
        $deadline = now('Asia/Jakarta')->addMinutes(28);
        $order = $this->order();
        $this->withSession(['orders.'.$order->id => ['expires' => now()->addMinute()->timestamp, 'version' => $order->access_version]]);
        $data = ['expiry_time' => $deadline->format('Y-m-d H:i:s'), 'transaction_id' => (string) Str::uuid(), 'gross_amount' => '25000.00', 'payment_type' => 'qris'];
        Http::fake(function ($request) use (&$data) {
            if ($request->method() === 'POST') {
                $data['order_id'] = $request['transaction_details']['order_id'];

                return Http::response($data + ['status_code' => '201', 'transaction_status' => 'pending']);
            }

            return Http::response($data + ['status_code' => '200', 'transaction_status' => 'settlement']);
        });
        $this->post(route('orders.pay', $order), ['channel' => 'QRIS'])->assertRedirect();
        $url = route('orders.status', $order);
        Http::assertSent(fn ($request) => $request['custom_expiry'] === ['expiry_duration' => 30, 'unit' => 'minute']);
        $this->getJson($url)->assertJsonPath('payment_status', 'pending')->assertJsonPath('expires_at', $deadline->timestamp);
        $this->get(route('orders.show', $order))->assertSee('data-deadline="'.$deadline->timestamp.'"', false);
        Http::assertSentCount(1);
        $this->travel(12)->seconds();
        $this->getJson($url)->assertJsonPath('payment_status', 'paid')->assertJsonPath('expires_at', null);
        $this->getJson($url)->assertJsonPath('payment_status', 'paid');
        Http::assertSentCount(2);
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
        $this->assertSame(15, $attempt->settlement_details['expiry_minutes']);
        $this->assertSame($attempt->created_at->timestamp + 900, $attempt->settlement_details['expires_at']);
        $this->assertSame('midtrans', $attempt->provider);
        $this->get(route('orders.show', $order))->assertOk()
            ->assertSee('Salin URL QRIS')
            ->assertSee("https://api.sandbox.midtrans.com/v2/qris/{$id}/qr-code");
        $this->travel(16)->minutes(function () use ($order) {
            $this->withSession(['orders.'.$order->id => ['expires' => now()->addMinute()->timestamp, 'version' => $order->access_version]]);
            $this->get(route('orders.qr', $order))->assertGone();
        });
        $attempt->update(['mode' => 'live']);
        $this->get(route('orders.show', $order))->assertOk()
            ->assertDontSee('Salin URL QRIS')->assertDontSee('simulator.sandbox.midtrans.com');
        $attempt->update(['mode' => 'test']);
        $notification = ['order_id' => $attempt->reference, 'status_code' => '200', 'gross_amount' => '25000.00'];
        $signature = hash('sha512', $attempt->reference.'200'.'25000.00'.'test-signature');
        $endpoint = route('webhooks.midtrans', 'test');
        $this->postJson($endpoint, $notification + ['signature_key' => 'incorrect'])->assertUnauthorized();
        $this->postJson($endpoint, [
            'gross_amount' => '1.00',
            'signature_key' => hash('sha512', $attempt->reference.'200'.'1.00'.'test-signature'),
        ] + $notification)->assertUnprocessable();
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
        $this->get(route('orders.show', $order))->assertOk()
            ->assertSee('Unduh invoice PDF')->assertDontSee($order->invoice->number);
        $response = $this->get(route('orders.invoice', $order))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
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

    public function test_qris_prefers_the_midtrans_v4_image_when_present(): void
    {
        $order = $this->order();
        $image = 'https://api.sandbox.midtrans.com/v4/qris/A120250718094848HaVD2xS9VKID/qr-code';
        Http::fake([
            'https://api.sandbox.midtrans.com/v2/charge' => fn ($request) => Http::response([
                'order_id' => $request['transaction_details']['order_id'], 'status_code' => '201',
                'transaction_id' => (string) Str::uuid(), 'transaction_status' => 'pending',
                'payment_type' => 'qris', 'gross_amount' => '25000.00',
                'actions' => [['name' => 'generate-qr-code-v2', 'method' => 'GET', 'url' => $image]],
            ]),
            $image => Http::response("\x89PNG\r\n\x1a\n"),
        ]);
        $gateway = app(Midtrans::class);
        $attempt = $gateway->start($order, 'QRIS');
        $this->assertSame("\x89PNG\r\n\x1a\n", $gateway->qr($attempt));
        $this->assertSame($image, $gateway->qrUrl($attempt));
        Http::assertSent(fn ($request) => $request->url() === $image && ! $request->hasHeader('Authorization'));
    }

    public static function paymentMethods(): array
    {
        $cases = [];
        foreach (['BCA', 'BNI', 'BRI', 'CIMB', 'PERMATA'] as $bank) {
            $response = $bank === 'PERMATA' ? ['permata_va_number' => '001122334455']
                : ['va_numbers' => [['bank' => strtolower($bank), 'va_number' => '001122334455']]];
            $cases[$bank] = [$bank.'_VA', 'bank_transfer', $response, '001122334455'];
        }
        $cases['Mandiri'] = ['MANDIRI_BILL', 'echannel', ['biller_code' => '70012', 'bill_key' => '00012345'], '00012345'];
        foreach (['gopay' => 'https://gopay.co.id/app/merchanttransfer?tref=example', 'shopeepay' => 'https://wsa.uat.wallet.airpay.co.id/universal-link/wallet/pay?token=demo'] as $wallet => $url) {
            $cases[$wallet] = [strtoupper($wallet), $wallet, [
                'actions' => [['name' => 'deeplink-redirect', 'method' => 'GET', 'url' => $url]],
            ], $url];
        }

        return $cases;
    }

    #[DataProvider('paymentMethods')]
    public function test_portal_charge_instructions_and_settlement(string $channel, string $type, array $details, string $expected): void
    {
        $order = $this->order();
        $id = (string) Str::uuid();
        $status = [];
        Http::fake([
            'https://api.sandbox.midtrans.com/v2/charge' => function ($request) use ($order, $channel, $type, $details, $id, &$status) {
                $this->assertSame($type, $request['payment_type']);
                if ($type === 'bank_transfer') {
                    $this->assertSame(strtolower(explode('_', $channel)[0]), $request['bank_transfer']['bank']);
                } elseif ($type === 'echannel') {
                    $this->assertNotEmpty($request['echannel']['bill_info1']);
                } else {
                    $this->assertSame(route('orders.show', $order), $request[$type]['callback_url']);
                }
                $status = [
                    'order_id' => $request['transaction_details']['order_id'], 'status_code' => '201',
                    'transaction_status' => 'pending', 'transaction_id' => $id,
                    'payment_type' => $type, 'gross_amount' => '25000.00', 'currency' => 'IDR',
                ] + $details;

                return Http::response($status);
            },
            'https://api.sandbox.midtrans.com/v2/*/status' => function () use (&$status) {
                return Http::response($status);
            },
        ]);
        $this->withSession(['orders.'.$order->id => ['expires' => now()->addHour()->timestamp, 'version' => $order->access_version]]);
        $portal = route('orders.show', $order);
        $this->get($portal)->assertOk()->assertSee('value="'.$channel.'"', false);
        $this->post(route('orders.pay', $order), compact('channel'))->assertRedirect($portal);
        $this->get($portal)->assertOk()->assertSee($expected);
        $this->post(route('orders.pay', $order), ['channel' => 'QRIS'])->assertConflict();
        Http::assertSentCount(1);
        $attempt = $order->attempts()->sole();
        $this->assertSame($channel, $attempt->channel);
        unset($status['actions']);
        $gateway = app(Midtrans::class);
        $gateway->reconcile($attempt);
        $this->get($portal)->assertOk()->assertSee($expected);
        if ($channel !== 'GOPAY') {
            $this->get(route('orders.qr', $order))->assertNotFound();
        }
        $status['status_code'] = '200';
        $status['transaction_status'] = 'settlement';
        $gateway->reconcile($attempt);
        $this->assertSame('paid', $order->refresh()->payment_status);
        $this->assertSame('paid', $order->invoice->status);
        if (in_array($type, ['bank_transfer', 'echannel'], true)) {
            try {
                $gateway->refund($attempt->refresh(), 1000);
                $this->fail('Refund bank harus ditolak sebelum memanggil Midtrans.');
            } catch (HttpException $error) {
                $this->assertSame(422, $error->getStatusCode());
                $this->assertSame(0, $attempt->refunds()->count());
            }
        }
    }

    public function test_method_allowlist_and_returned_payment_instructions(): void
    {
        config(['ilb.midtrans.channels' => ['BNI_VA', 'INVALID']]);
        $gateway = app(Midtrans::class);
        $this->assertSame(['BNI_VA'], $gateway->channels());
        $this->assertFalse(MidtransMethod::matches('BNI_VA', [
            'payment_type' => 'bank_transfer', 'va_numbers' => [['bank' => 'bca']],
        ]));
        $attempt = new PaymentAttempt(['channel' => 'SHOPEEPAY', 'mode' => 'live']);
        $this->assertSame([], MidtransMethod::instructions($attempt, [
            'actions' => [['name' => 'deeplink-redirect', 'method' => 'GET', 'url' => 'https://shopee.co.id.example.com/']],
        ]));
        config(['ilb.midtrans.test_key' => null]);
        $this->assertSame([], $gateway->channels());
    }

    public function test_method_fee_is_checked_and_included_once_before_ajax_charge(): void
    {
        Setting::updateOrCreate(['key' => 'payment'], ['value' => [
            'platform' => ['fixed' => 1000, 'percent' => '2.00'],
            'methods' => [
                'BRI_VA' => ['enabled' => false],
                'BCA_VA' => ['fixed' => 3000, 'percent' => '1.50', 'payer' => 'participant'],
                'QRIS' => ['fixed' => 500, 'payer' => 'participant'],
            ],
        ]]);
        $order = $this->order();
        $this->assertSame(26500, $order->totals['total']);
        $this->withSession(['orders.'.$order->id => ['expires' => now()->addHour()->timestamp, 'version' => $order->access_version]]);
        $pay = route('orders.pay', $order);
        $this->get(route('orders.show', $order))->assertOk()->assertSee('Biaya platform')->assertDontSee('BRI Virtual Account');
        $this->postJson($pay, ['channel' => 'BRI_VA'])->assertStatus(422);
        $this->postJson($pay, ['channel' => 'BCA_VA', 'payment_fee' => 1])->assertUnprocessable();
        Http::assertNothingSent();
        Http::fake(['*/v2/charge' => function ($request) {
            $this->assertSame(29898, $request['transaction_details']['gross_amount']);

            return Http::response([
                'order_id' => $request['transaction_details']['order_id'], 'status_code' => '201',
                'transaction_id' => (string) Str::uuid(), 'transaction_status' => 'pending',
                'payment_type' => 'bank_transfer', 'gross_amount' => '29898.00',
                'va_numbers' => [['bank' => 'bca', 'va_number' => '12345678']],
            ]);
        }]);
        $response = $this->postJson($pay, ['channel' => 'BCA_VA', 'payment_fee' => 3398])->assertOk()->assertJsonStructure(['html']);
        $this->assertStringContainsString('class="payment-number">12345678</strong>', $response->json('html'));
        $this->assertStringContainsString('data-copy-number', $response->json('html'));
        $this->postJson($pay, ['channel' => 'BCA_VA', 'payment_fee' => 3398])->assertOk();
        Http::assertSentCount(1);
        $this->assertSame(29898, $order->refresh()->totals['total']);
        $this->assertSame(29898, $order->items()->sole()->pricing['total']);
        $this->assertSame(3398, $order->attempts()->sole()->settlement_details['payment_fee']);
        $attempt = $order->attempts()->sole();
        app(PaymentLifecycle::class)->expire($order, $attempt);
        $this->assertSame(26500, $order->refresh()->totals['total']);
        $this->assertSame(26500, $order->items()->sole()->pricing['total']);
        $qris = PaymentFees::method(26500, 'QRIS', PaymentFees::settings()['methods']['QRIS']);
        $this->assertSame(['payment_fee' => 0, 'merchant_fee' => 500], $qris);
    }

    public function test_fee_rounding_and_replacement_across_items(): void
    {
        $rows = [['total' => 100], ['total' => 100], ['total' => 100], ['total' => 0]];
        PaymentFees::allocate($rows, 'platform_fee', 5);
        PaymentFees::allocate($rows, 'payment_fee', 20);
        PaymentFees::allocate($rows, 'payment_fee', 7);
        $this->assertSame(312, array_sum(array_column($rows, 'total')));
        $this->assertSame(7, array_sum(array_column($rows, 'payment_fee')));
        $this->assertSame(0, $rows[3]['total']);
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
