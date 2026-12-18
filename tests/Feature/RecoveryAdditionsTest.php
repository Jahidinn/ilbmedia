<?php

namespace Tests\Feature;

use App\Jobs\DeliverNotice;
use App\Models\AdminSession;
use App\Models\NotificationLog;
use App\Models\Package;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Services\Checkout;
use App\Services\Reporting;
use App\Services\Workflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class RecoveryAdditionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_exhausted_notice_retries_raise_one_alert_for_audit_staff(): void
    {
        $this->seed();
        $notice = NotificationLog::create([
            'event' => 'posting.reminder', 'recipient' => 'operator@example.test',
            'status' => 'queued', 'dedupe_key' => hash('sha256', 'queue-failure-fixture'),
        ]);
        Log::shouldReceive('error')->once()->with('ilb.notification.delivery_failed', ['notification_id' => $notice->id]);
        $job = new DeliverNotice($notice->id, 'Reminder', 'Jadwal mendekat', null, 'ILB-TEST');
        $job->failed();
        $job->failed();
        $this->assertSame('failed', $notice->refresh()->status);

        $operator = User::factory()->create(['role_id' => Role::where('name', 'Operasional')->value('id')]);
        $auditor = User::factory()->create(['role_id' => Role::where('name', 'Super Admin')->value('id')]);
        $this->actingAs($operator)->get('/admin')->assertOk()->assertDontSee('notifikasi gagal dikirim');
        $this->actingAs($auditor)->get('/admin')->assertOk()->assertSee('notifikasi gagal dikirim');
    }

    public function test_admin_sessions_are_owned_and_revoked_sessions_are_rejected(): void
    {
        $this->seed();
        $role = Role::where('name', 'Operasional')->firstOrFail();
        $admin = User::factory()->create(['role_id' => $role->id]);
        $other = User::factory()->create(['role_id' => $role->id]);
        AdminSession::create([
            'user_id' => $other->id, 'session_hash' => str_repeat('f', 64),
            'last_seen_at' => now(), 'user_agent' => 'Private device fixture',
        ]);

        $this->actingAs($admin)->get('/admin/sesi-saya')->assertOk()->assertDontSee('Private device fixture');
        $sessionId = app('session.store')->getId();
        $session = AdminSession::where('user_id', $admin->id)->sole();
        $this->assertSame(hash('sha256', $sessionId), $session->session_hash);
        $session->update(['revoked_at' => now()]);

        $this->withCookie(config('session.cookie'), $sessionId)
            ->get('/admin/sesi-saya')->assertRedirect(route('filament.admin.auth.login'));
    }

    public function test_optional_application_receipt_and_administrative_cancellation(): void
    {
        $this->seed();
        Queue::fake();
        $setting = Setting::where('key', 'invoice')->firstOrFail();
        $setting->update(['value' => ['application_receipt' => true, 'number_period' => 'yearly'] + $setting->value]);
        $package = Package::where('slug', 'free')->firstOrFail();
        $package->update(['is_active' => true]);
        $order = app(Checkout::class)->place($this->customer() + [
            'type' => 'free', 'package_id' => $package->id, 'event_name' => 'Event A',
            'instagram_username' => 'event.a', 'instagram_url' => 'https://instagram.com/event.a/', 'follow_confirmed' => true,
        ]);
        $this->assertMatchesRegularExpression('~^APP/ILB/\d{4}/\d{6}$~', $order->invoice()->sole()->number);
        $this->withSession(['orders.'.$order->id => ['expires' => now()->addMinute()->timestamp, 'version' => 1]])
            ->get(route('orders.show', $order))->assertOk()->assertSee('Unduh bukti pengajuan PDF');
        $this->get(route('orders.invoice', $order))->assertOk()->assertHeader('content-type', 'application/pdf');

        app(Workflow::class)->cancel($order->items()->sole(), 'Pengajuan ditarik');
        $this->assertSame('cancelled', $order->refresh()->status);
        $this->assertSame('cancelled', $order->items()->sole()->publications()->sole()->status);
    }

    public function test_refund_allocation_survives_filtering_and_is_hidden_from_operations_export(): void
    {
        $this->seed();
        Queue::fake();
        $basic = Package::where('slug', 'basic')->firstOrFail();
        $advance = Package::where('slug', 'advance')->firstOrFail();
        $basic->update(['is_active' => true]);
        $advance->update(['is_active' => true]);
        $order = app(Checkout::class)->place($this->customer() + [
            'type' => 'paid',
            'cart' => [
                ['package_id' => $basic->id, 'quantity' => 1, 'event_name' => 'Event A'],
                ['package_id' => $advance->id, 'quantity' => 1, 'event_name' => 'Event B'],
            ],
        ]);
        $order->update(['paid_at' => now(), 'payment_status' => 'partially_refunded']);
        $attempt = $order->attempts()->create([
            'reference' => (string) Str::uuid(), 'channel' => 'QRIS', 'mode' => 'test', 'status' => 'paid',
            'amount' => $order->totals['total'], 'currency' => 'IDR',
        ]);
        $attempt->refunds()->create(['reference' => (string) Str::uuid(), 'amount' => 3001, 'status' => 'succeeded']);

        $service = app(Reporting::class);
        $this->assertSame([600, 2401], collect($service->rows([], true))->pluck('Refund terverifikasi')->all());
        $filtered = collect($service->rows(['package_id' => $advance->id], true))->sole();
        $this->assertSame(2401, $filtered['Refund terverifikasi']);
        $this->assertArrayNotHasKey('Refund terverifikasi', collect($service->rows(['package_id' => $advance->id], false))->sole());
    }

    public function test_invoice_template_is_available_to_finance_without_creating_a_sale(): void
    {
        $this->seed();
        $role = Role::where('name', 'Finance')->firstOrFail();
        $this->actingAs(User::factory()->create(['role_id' => $role->id]))
            ->get(route('admin.invoice-template'))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('invoices', 0);
    }

    private function customer(): array
    {
        return [
            'checkout_key' => (string) Str::uuid(), 'name' => 'Panitia B', 'email' => 'audit@example.test',
            'whatsapp' => '081234567890',
        ];
    }
}
