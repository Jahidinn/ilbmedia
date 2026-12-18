<?php

namespace Tests\Feature;

use App\Jobs\DeliverNotice;
use App\Models\Package;
use App\Services\Checkout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class CustomerPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_login_lists_only_owned_orders_and_logout_clears_access(): void
    {
        $this->seed();
        Queue::fake();
        $package = Package::where('slug', 'basic')->sole();
        $package->update(['is_active' => true]);
        $place = fn ($email) => app(Checkout::class)->place([
            'type' => 'paid', 'name' => 'Pelanggan', 'whatsapp' => '081234567890',
            'email' => $email, 'checkout_key' => (string) Str::uuid(),
            'cart' => [['package_id' => $package->id, 'quantity' => 1, 'event_name' => 'Festival']],
        ]);
        $first = $place('owner@example.test');
        $second = $place('owner@example.test');
        $other = $place('other@example.test');
        $this->get(route('customer.account'))->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertDontSee($first->code);
        $this->post(route('customer.send'), ['email' => 'owner@example.test'])->assertRedirect();
        $login = Queue::pushed(DeliverNotice::class, fn ($job) => str_contains($job->url ?? '', '/akun/masuk/'))->sole()->url;

        $this->get($login)->assertOk()->assertSee('Masuk ke ILB Media');
        $this->get(route('orders.show', $first))->assertNotFound();
        $token = basename($login);
        $this->post(route('order.access', $token))->assertGone();
        $this->post($login)->assertRedirect(route('customer.account'));
        $this->post($login)->assertGone();
        $this->get(route('customer.account'))->assertOk()->assertSee($first->code)->assertSee($second->code)->assertDontSee($other->code);
        $this->get(route('orders.show', $first))->assertOk();
        $second->update(['payment_status' => 'paid', 'paid_at' => now()]);
        $second->invoice()->update(['status' => 'paid']);
        $this->get(route('orders.invoice', $second))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get(route('orders.show', $other))->assertNotFound();

        $link = route('orders.show', $first);
        app(\App\Services\OrderAccess::class)->revoke($second);
        $this->get(route('orders.invoice', $second))->assertNotFound();
        $this->get($link)->assertOk();
        $this->post(route('customer.logout'))->assertRedirect(route('customer.account'));
        $this->get($link)->assertNotFound();
    }
}
