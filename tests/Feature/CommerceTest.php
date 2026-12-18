<?php

namespace Tests\Feature;

use App\Filament\Resources\ListPackages;
use App\Models\DiscountUsage;
use App\Models\Order;
use App\Models\OrderAccessToken;
use App\Models\Package;
use App\Models\Promotion;
use App\Models\Role;
use App\Models\User;
use App\Models\Voucher;
use App\Services\Pricing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class CommerceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Queue::fake();
    }

    public function test_starter_catalog_is_inactive_and_seeding_preserves_admin_changes(): void
    {
        $this->assertSame(6, Package::count());
        $this->assertSame(0, Package::where('is_active', true)->count());
        Package::where('slug', 'basic')->update(['price' => 42100, 'is_active' => true]);
        $this->seed();
        $this->assertDatabaseHas('packages', ['price' => 42100, 'slug' => 'basic', 'is_active' => 1]);
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_admin_can_edit_and_activate_a_package(): void
    {
        $admin = User::factory()->create(['role_id' => Role::where('name', 'Super Admin')->value('id')]);
        $this->actingAs($admin);
        $package = Package::where('slug', 'basic')->sole();

        Livewire::test(ListPackages::class)
            ->callTableAction('edit', $package, [
                'is_active' => true,
                'name' => 'Basic Updated',
                'slug' => 'basic-updated',
                'type' => 'paid',
                'price' => 30000,
                'max_posters' => 1,
                'publication_count' => 1,
                'insight_due_hours' => 48,
                'insight_reminder_hours' => 12,
                'max_insight_files' => 5,
                'tax_mode' => 'inherit',
                'tax_bps' => 0,
                'sort_order' => 1,
            ])
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseHas('packages', [
            'id' => $package->id,
            'name' => 'Basic Updated',
            'is_active' => true,
            'price' => 30000,
        ]);
    }

    public function test_package_insight_deadlines_are_limited_to_eight(): void
    {
        $admin = User::factory()->create(['role_id' => Role::where('name', 'Super Admin')->value('id')]);
        $this->actingAs($admin);
        $package = Package::where('slug', 'basic')->sole();

        Livewire::test(ListPackages::class)
            ->callTableAction('edit', $package, [
                'name' => $package->name,
                'slug' => $package->slug,
                'type' => $package->type,
                'price' => $package->price,
                'max_posters' => $package->max_posters,
                'publication_count' => $package->publication_count,
                'includes_insight' => true,
                'insight_due_hours' => 48,
                'insight_reminder_hours' => 12,
                'additional_insight_hours' => range(72, 80),
                'max_insight_files' => 5,
                'tax_mode' => 'inherit',
                'tax_bps' => 0,
                'sort_order' => 1,
            ])
            ->assertHasTableActionErrors();

        $this->assertFalse($package->refresh()->includes_insight);
    }

    public function test_guest_quantity_creates_independent_units_and_immutable_invoice(): void
    {
        $basic = $this->activate('basic');
        $advance = $this->activate('advance');
        $premium = $this->activate('premium');
        $key = (string) Str::uuid();
        $cart = [$this->line($basic), $this->line($advance, 1, 'Event B'), $this->line($premium, 2, 'Event C')];
        $payload = $this->details($key, $cart);
        $this->withSession(['checkout_key' => $key])->postJson('/checkout', $payload + ['expected_total' => 1])
            ->assertUnprocessable()->assertJsonValidationErrors('expected_total');
        $this->assertDatabaseCount('orders', 0);
        $payload['expected_total'] = 425000;
        $first = $this->withSession(['checkout_key' => $key])->postJson('/checkout', $payload)->assertOk();
        $this->postJson('/checkout', $payload)->assertOk()->assertJsonPath('url', $first->json('url'));
        $order = Order::with('items.publications', 'invoice')->sole();
        $this->assertSame([1, 2, 3, 3], $order->items->map(fn ($item) => $item->publications->count())->all());
        $this->assertSame(['Event A', 'Event B', 'Event C', 'Event C'], $order->items->pluck('event_name')->all());
        $this->assertSame(425000, $order->totals['total']);
        $this->assertSame('+6281234567890', $order->customer_snapshot['whatsapp']);
        $this->assertSame('pending', $order->payment_status);
        $this->assertDatabaseCount('order_access_tokens', 1);
        $premium->update(['price' => 123, 'max_posters' => 2]);
        $this->assertSame(150000, $order->items->last()->package_snapshot['price']);
        $this->assertSame(10, $order->items->last()->package_snapshot['max_posters']);
        $this->get(route('orders.invoice', $order))->assertNotFound();
        $this->get(route('orders.invoice', [$order, 'preview' => 1]))->assertNotFound();
    }

    public function test_promo_voucher_and_inclusive_exclusive_tax_round_per_unit(): void
    {
        $first = $this->activate('basic');
        $second = $this->activate('advance');
        $first->update(['price' => 10001, 'tax_mode' => 'exclusive', 'tax_bps' => 1100]);
        $second->update(['price' => 20000, 'tax_mode' => 'inclusive', 'tax_bps' => 1100]);
        $promo = $this->promo(['eligible_packages' => [$first->id], 'value' => 10, 'minimum_quantity' => 2, 'allow_voucher' => true]);
        $this->voucher(['type' => 'fixed', 'value' => 3001]);
        $result = app(Pricing::class)->calculate([$this->line($first), $this->line($second)], 'SAVE');
        $rows = $result['rows'];
        $this->assertSame(1000, $rows[0]['promo']);
        $this->assertSame($promo->id, $rows[0]['promotions'][0]['id']);
        $this->assertSame(3001, array_sum(array_column($rows, 'voucher')));
        $this->assertSame([888, 1777], array_column($rows, 'tax'));
        $this->assertSame(26888, $result['totals']['total']);
    }

    public function test_automatic_bundle_and_expired_or_nonstacking_promotions(): void
    {
        $basic = $this->activate('basic');
        $premium = $this->activate('premium');
        $this->promo(['name' => 'Expired', 'value' => 60, 'expires_at' => now()->subMinute()]);
        $this->promo(['name' => 'Combo', 'value' => 25, 'bundle' => [$basic->id => 1, $premium->id => 1], 'eligible_packages' => [$premium->id]]);
        $this->promo(['name' => 'Bonus', 'value' => 5, 'allow_stacking' => true, 'allow_voucher' => true]);
        $this->assertSame(1250, app(Pricing::class)->calculate([$this->line($basic)], null)['totals']['promo']);
        $this->voucher(['value' => 100]);
        $quote = app(Pricing::class)->calculate([$this->line($basic), $this->line($premium)], 'SAVE');
        $this->assertSame(37500, $quote['rows'][1]['promo']);
        $this->assertSame(0, $quote['rows'][1]['voucher']);
        $this->assertSame(23750, $quote['rows'][0]['voucher']);
    }

    public function test_personal_voucher_expired_quota_and_zero_rupiah(): void
    {
        $package = $this->activate('basic');
        $this->voucher(['value' => 100, 'eligible_email' => 'owner@example.test', 'eligible_whatsapp' => '+6281234567890', 'usage_limit' => 1]);
        $cart = [['package_id' => $package->id, 'quantity' => 1]];
        $this->postJson('/quote', ['cart' => $cart, 'voucher' => 'SAVE', 'email' => 'other@example.test'])->assertUnprocessable();
        $this->postJson('/quote', ['cart' => $cart, 'voucher' => 'SAVE', 'email' => 'owner@example.test', 'whatsapp' => '081234567890'])->assertOk()->assertJsonPath('totals.total', 0);
        $key = (string) Str::uuid();
        $this->withSession(['checkout_key' => $key])->postJson('/checkout', $this->details($key, [$this->line($package)]) + ['voucher' => 'SAVE'])->assertOk();
        $this->assertSame('no_payment_required', Order::sole()->payment_status);
        $this->assertSame('confirmed', DiscountUsage::sole()->status);
        $this->assertDatabaseCount('payment_attempts', 0);
        $this->postJson('/quote', ['cart' => $cart, 'voucher' => 'SAVE', 'email' => 'owner@example.test', 'whatsapp' => '081234567890'])->assertUnprocessable();
        $this->voucher(['code' => 'OLD', 'expires_at' => now()->subDay()]);
        $this->postJson('/quote', ['cart' => $cart, 'voucher' => 'OLD'])->assertUnprocessable();
    }

    public function test_portal_links_are_session_bound_and_tracking_requires_email_ownership(): void
    {
        $key = (string) Str::uuid();
        $details = $this->details($key, [$this->line($this->activate('basic'))]);
        $link = $this->withSession(['checkout_key' => $key])->postJson('/checkout', $details)->assertOk()->json('url');
        $order = Order::sole();
        $this->assertMatchesRegularExpression('/^ILB-(?=.*[A-Z])(?=.*[0-9])[A-Z0-9]{10}$/D', $order->code);
        $this->assertStringStartsWith('INV/', $order->invoice->number);
        $this->assertStringNotContainsString($order->code, $link);
        $this->get('/orders/'.$order->code)->assertRedirect('/track');
        $this->get('/orders/ILB-2026-000003')->assertRedirect('/track');
        $this->get($link)->assertOk()->assertSee($order->code)->assertDontSee($order->invoice->number)->assertDontSee('Unduh invoice PDF');
        $this->postJson('/orders/'.$order->code.'/pay', ['channel' => 'QRIS'])->assertNotFound();
        $this->flushSession();
        foreach (['', '/invoice', '/status', '/qr', '/materials'] as $path) {
            $this->getJson($link.$path)->assertNotFound();
        }
        $this->postJson($link.'/pay', ['channel' => 'QRIS'])->assertNotFound();
        $this->assertDatabaseCount('payment_attempts', 0);

        $input = ['code' => strtolower($order->code), 'email' => $details['email']];
        $this->postJson('/track', ['email' => 'invalid'] + $input)->assertUnprocessable();
        $wrong = $this->postJson('/track', ['email' => 'unknown@example.test'] + $input)->assertOk();
        $this->assertDatabaseCount('order_access_tokens', 1);
        $this->postJson('/track', $input)->assertExactJson($wrong->json());
        $this->assertDatabaseCount('order_access_tokens', 2);
        $this->get($link)->assertNotFound();
        $emailLink = Queue::pushed(\App\Jobs\DeliverNotice::class, fn ($job) => str_contains($job->url ?? '', '/access/'))->last()->url;
        $newLink = $this->post($emailLink)->assertRedirect()->headers->get('Location');
        $this->assertNotSame($link, $newLink);
        $this->get($newLink)->assertOk();
        $this->get($link)->assertNotFound();
        app(\App\Services\OrderAccess::class)->revoke($order);
        $this->postJson($newLink.'/pay', ['channel' => 'QRIS'])->assertNotFound();
    }

    public function test_tokens_are_one_time_can_expire_and_do_not_expose_order(): void
    {
        $package = $this->activate('basic');
        $key = (string) Str::uuid();
        $this->withSession(['checkout_key' => $key])->postJson('/checkout', $this->details($key, [$this->line($package)]))->assertOk();
        $order = Order::sole();
        $this->flushSession();
        $this->get(route('orders.show', $order))->assertNotFound();
        $this->postJson('/track', ['code' => $order->code, 'email' => 'other@example.test'])->assertOk();
        $this->assertDatabaseCount('order_access_tokens', 1);
        $raw = Str::random(64);
        $token = OrderAccessToken::create(['order_id' => $order->id, 'hash' => hash('sha256', $raw), 'expires_at' => now()->addMinute()]);
        $this->get(route('order.access', $raw))->assertOk();
        $this->assertNull($token->refresh()->used_at);
        $this->post(route('order.access', $raw))->assertRedirect(route('orders.show', $order));
        $this->get(route('orders.show', $order))->assertOk();
        $this->post(route('order.access', $raw))->assertGone();
        $revoked = Str::random(64);
        OrderAccessToken::create(['order_id' => $order->id, 'hash' => hash('sha256', $revoked), 'expires_at' => now()->addMinute(), 'revoked_at' => now()]);
        $this->post(route('order.access', $revoked))->assertGone();
        $expired = Str::random(64);
        OrderAccessToken::create(['order_id' => $order->id, 'hash' => hash('sha256', $expired), 'expires_at' => now()->subMinute()]);
        $this->post(route('order.access', $expired))->assertGone();
    }

    private function activate(string $slug): Package
    {
        $package = Package::where('slug', $slug)->sole();
        $package->update(['is_active' => true]);

        return $package;
    }

    private function line(Package $package, int $count = 1, string $name = 'Event A'): array
    {
        return ['package_id' => $package->id, 'quantity' => $count, 'event_name' => $name];
    }

    private function details(string $key, array $cart): array
    {
        return ['type' => 'paid', 'checkout_key' => $key, 'name' => 'Organisasi', 'email' => 'owner@example.test', 'whatsapp' => '081234567890', 'terms' => true, 'cart' => $cart];
    }

    private function promo(array $attributes): Promotion
    {
        return Promotion::create($attributes + ['name' => 'Promo', 'value' => 10, 'type' => 'percent', 'is_active' => true]);
    }

    private function voucher(array $attributes): Voucher
    {
        return Voucher::create($attributes + ['code' => 'SAVE', 'name' => 'Voucher', 'value' => 10, 'type' => 'percent', 'is_active' => true]);
    }
}
