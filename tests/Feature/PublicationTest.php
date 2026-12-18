<?php

namespace Tests\Feature;

use App\Filament\Pages\BusinessSettings;
use App\Filament\Pages\Orders;
use App\Filament\Pages\PostingCenter;
use App\Models\Order;
use App\Models\Package;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Services\InstagramPublication;
use App\Services\Media;
use App\Services\PaymentFees;
use App\Services\Workflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class PublicationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Queue::fake();
        Storage::fake('local');
        $this->freezeTime();
    }

    public function test_free_verification_revision_and_publication_with_private_insight(): void
    {
        $package = Package::where('slug', 'free')->sole();
        $package->update(['additional_insight_hours' => [168]]);
        $order = $this->apply('free', [
            'instagram_username' => 'event.example', 'instagram_url' => 'https://www.instagram.com/event.example/', 'follow_confirmed' => true,
        ]);
        $item = $order->items()->sole();
        $slot = $item->publications()->sole();
        $draft = route('orders.draft', [$order, $item]);
        $upload = route('orders.upload', [$order, $item]);
        $this->postJson($draft, ['caption' => 'Sebelum disetujui'])->assertForbidden();
        $user = User::factory()->create(['role_id' => Role::where('name', 'Operasional')->value('id')]);
        $this->actingAs($user);
        $flow = app(Workflow::class);
        $flow->verify($item, true, null);
        $this->postJson($draft, ['caption' => 'Caption event'])->assertOk();
        $this->postJson(route('orders.submit', [$order, $item]))->assertUnprocessable();
        $this->assertSame('draft', $item->refresh()->material_status);
        $this->postJson($upload, ['files' => [UploadedFile::fake()->image('a.png'), UploadedFile::fake()->image('b.png')]])->assertUnprocessable();
        $this->postJson($upload, ['files' => [UploadedFile::fake()->image('besar.png')->size(11000)]])->assertUnprocessable();
        $this->postJson($upload, ['files' => [UploadedFile::fake()->image('a.png', 20, 20)]])->assertOk()->assertJsonCount(1, 'files');
        $file = $item->files()->sole();
        Storage::disk('local')->assertExists([$file->path, $file->preview_path]);
        $this->get(route('orders.file', [$order, $file, 'preview' => 1]))->assertOk()->assertHeader('content-type', 'image/webp');
        $this->get(route('orders.zip', [$order, $item]))->assertOk()->assertHeader('content-type', 'application/zip');
        $stale = route('orders.slot.check', [$order, $item, $slot]);
        $this->postJson($stale, ['date' => now()->subDay()->format('Y-m-d'), 'time' => '09:00'])->assertUnprocessable();
        $schedule = ['date' => now(config('ilb.timezone'))->addDays(3)->toDateString(), 'time' => '09:00'];
        $this->postJson($stale, $schedule)->assertOk();
        $this->postJson(route('orders.slot.save', [$order, $item, $slot]), $schedule)->assertOk();
        $this->postJson(route('orders.submit', [$order, $item]))->assertOk()->assertJsonStructure(['message', 'html']);
        $flow->review($item, false, 'Perbaiki caption');
        $this->postJson($draft, ['caption' => 'Caption baru'])->assertOk();
        $this->postJson(route('orders.submit', [$order, $item]))->assertOk();
        $flow->review($item, true, null);
        $flow->schedule($slot, $schedule, true);
        $flow->publish($slot, 'https://www.instagram.com/p/event_123/', null);
        $deadline = $slot->insightDeadlines()->sole();
        $this->assertSame(168, $deadline->offset_hours);
        $this->assertEquals(now()->addHours(168)->startOfSecond(), $deadline->due_at);
        $this->assertSame('published', $item->refresh()->status);
        $this->assertThrows(fn () => app(Media::class)->insight($slot, [
            'captured_on' => today()->toDateString(), 'metrics' => ['views' => 42], 'release' => true,
        ]), ValidationException::class, 'Unggah minimal satu screenshot insight.');
        app(Media::class)->insight($slot, ['captured_on' => today()->toDateString(), 'files' => [UploadedFile::fake()->image('insight.png', 20, 20)], 'release' => false]);
        $insight = $slot->insights()->sole();
        $this->get(route('orders.file', [$order, $insight->files()->sole()]))->assertNotFound();
        app(Media::class)->release($insight);
        $this->get(route('orders.file', [$order, $insight->files()->sole()]))->assertOk();
        $this->assertSame('published', $item->refresh()->status);
        $this->assertNull($deadline->refresh()->released_at);
        app(Media::class)->insight($slot, [
            'captured_on' => today()->toDateString(), 'deadline' => $deadline->id, 'files' => [UploadedFile::fake()->image('insight-week.png', 20, 20)], 'release' => false,
        ]);
        $this->assertSame('published', $item->refresh()->status);
        $report = $deadline->report()->sole();
        $screenshot = $report->files()->sole();
        $this->get(route('orders.file', [$order, $screenshot]))->assertNotFound();
        app(Media::class)->release($report);
        $this->get(route('orders.file', [$order, $screenshot]))->assertOk();
        $this->assertNotNull($deadline->refresh()->released_at);
        $this->assertSame('completed', $item->refresh()->status);
        $this->assertSame('completed', $order->refresh()->status);
        $this->flushSession();
        $this->getJson(route('orders.show', $order))->assertNotFound();
        $this->get(route('orders.file', [$order, $file]))->assertNotFound();
        $this->get(route('admin.file', $file))->assertOk();
    }

    public function test_missing_publication_cannot_enter_review(): void
    {
        $order = $this->apply('free', [
            'instagram_username' => 'event.example', 'instagram_url' => 'https://www.instagram.com/event.example/', 'follow_confirmed' => true,
        ]);
        $item = $order->items()->sole();
        app(Workflow::class)->verify($item, true, null);
        $item->publications()->delete();
        $this->postJson(route('orders.submit', [$order, $item]))->assertUnprocessable()->assertJsonValidationErrors('files');
        $this->assertSame('draft', $item->refresh()->material_status);
    }

    public function test_admin_must_explain_rejection(): void
    {
        $order = $this->apply('free', [
            'instagram_username' => 'event.example', 'instagram_url' => 'https://www.instagram.com/event.example/', 'follow_confirmed' => true,
        ]);
        $this->expectException(ValidationException::class);
        app(Workflow::class)->verify($order->items()->sole(), false, '  ');
    }

    public function test_evenverse_requires_exact_host_and_denial_blocks_materials(): void
    {
        $package = Package::where('slug', 'kolaborasi')->sole();
        $package->update(['is_active' => true]);
        $key = (string) Str::uuid();
        $data = $this->fields($key, $package);
        $this->withSession(['checkout_key' => $key])->postJson('/checkout', $data + ['evenverse_url' => 'https://evenverse.id.example.com/event'])->assertUnprocessable();
        $this->postJson('/checkout', $data + ['evenverse_url' => 'https://evenverse.id/event/lomba'])->assertOk();
        $order = Order::sole();
        $item = $order->items()->sole();
        app(Workflow::class)->verify($item, false, 'Event tidak memenuhi syarat.');
        $this->postJson(route('orders.draft', [$order, $item]), ['caption' => 'Tertutup'])->assertForbidden();
    }

    public function test_cross_order_item_access_and_unpaid_upload_are_denied(): void
    {
        $first = $this->apply('free', [
            'instagram_username' => 'event.a', 'instagram_url' => 'https://instagram.com/event.a/', 'follow_confirmed' => true,
        ]);
        $key = (string) Str::uuid();
        $package = Package::where('slug', 'basic')->sole();
        $package->update(['is_active' => true]);
        $this->withSession(['checkout_key' => $key])->postJson('/checkout', [
            'type' => 'paid', 'checkout_key' => $key, 'name' => 'Pelanggan Dua', 'email' => 'other@example.test', 'whatsapp' => '081234555678', 'terms' => true,
            'cart' => [['package_id' => $package->id, 'quantity' => 1, 'event_name' => 'Event B']],
        ])->assertOk();
        $other = Order::latest('id')->first();
        $this->postJson(route('orders.draft', [$first, $other->items()->sole()]), ['caption' => 'Isolasi'])->assertNotFound();
        $this->postJson(route('orders.upload', [$other, $other->items()->sole()]), ['files' => [UploadedFile::fake()->image('a.png')]])->assertForbidden();
    }

    public function test_admin_pages_enforce_role_and_render_tables(): void
    {
        $finance = User::factory()->create(['role_id' => Role::where('name', 'Finance')->value('id')]);
        $this->actingAs($finance)->get('/admin/posting-center')->assertForbidden();
        $this->get('/admin/invoices')->assertOk();
        $this->get('/admin/secure/reports.csv')->assertOk();
        $admin = User::factory()->create(['role_id' => Role::where('name', 'Super Admin')->value('id')]);
        $this->actingAs($admin);
        foreach (['', '/orders', '/posting-center', '/insight-center', '/kalender', '/pengaturan', '/packages', '/laporan', '/roles', '/administrators', '/vouchers', '/promotions', '/content', '/invoices', '/transaksi'] as $path) {
            $this->get('/admin'.$path)->assertOk();
        }
        $this->apply('free', [
            'instagram_username' => 'event.a', 'instagram_url' => 'https://instagram.com/event.a/', 'follow_confirmed' => true,
        ]);
        $item = Order::sole()->items()->sole();
        Livewire::test(Orders::class)->assertCanSeeTableRecords([$item]);
    }

    public function test_finance_can_save_payment_settings(): void
    {
        $this->actingAs(User::factory()->create(['role_id' => Role::where('name', 'Finance')->value('id')]));
        Livewire::test(BusinessSettings::class)
            ->set('data.payment.methods.BCA_VA.enabled', false)
            ->set('data.payment.expiry_minutes', 30)
            ->set('data.payment.platform.percent', '1.25')
            ->call('save')->assertHasNoFormErrors();
        $settings = PaymentFees::settings();
        $this->assertEquals(30, $settings['expiry_minutes']);
        $this->assertFalse($settings['methods']['BCA_VA']['enabled']);
        $this->assertSame(125, PaymentFees::amount(10000, $settings['platform']));
    }

    public function test_each_publication_can_use_a_different_caption_and_poster_from_the_package_quota(): void
    {
        Package::where('slug', 'free')->update(['publication_count' => 2, 'max_posters' => 2]);
        $order = $this->apply('free', [
            'instagram_username' => 'event.example', 'instagram_url' => 'https://www.instagram.com/event.example/', 'follow_confirmed' => true,
        ]);
        $item = $order->items()->sole();
        [$first, $second] = $item->publications()->get()->all();
        $flow = app(Workflow::class);
        $flow->verify($item, true, null);
        $this->postJson(route('orders.upload', [$order, $item]), [
            'files' => [UploadedFile::fake()->image('a.png'), UploadedFile::fake()->image('b.png')],
        ])->assertOk();
        [$a, $b] = $item->files()->pluck('id')->all();
        $mode = route('orders.content-mode', [$order, $item]);
        $this->postJson($mode, ['mode' => 'separate'])->assertOk();
        $this->assertSame([$a, $b], $first->refresh()->poster_ids);
        $this->assertSame([], $second->refresh()->poster_ids);
        $upload = fn ($slot) => route('orders.upload', [$order, $item, 'publication' => $slot->id]);
        $this->postJson($upload($first), ['files' => [UploadedFile::fake()->image('too-many.png')]])->assertUnprocessable();
        $this->postJson($upload($second), ['files' => [UploadedFile::fake()->image('c.png'), UploadedFile::fake()->image('d.png')]])->assertOk()->assertJsonCount(2, 'files');
        [$c, $d] = $second->refresh()->poster_ids;
        $this->deleteJson(route('orders.delete', [$order, $item, $a, 'publication' => $second->id]))->assertNotFound();
        $sort = route('orders.sort', [$order, $item, 'publication' => $second->id]);
        $this->postJson($sort, ['ids' => [$a, $b]])->assertConflict();
        $this->postJson($sort, ['ids' => [$d, $c]])->assertOk();
        $route = fn ($slot) => route('orders.slot.materials', [$order, $item, $slot]);
        $this->postJson($route($first), ['poster_mode' => 'select', 'poster_ids' => [$c]])->assertUnprocessable();
        $this->postJson($route($first), [
            'caption_override' => 'Caption pertama', 'poster_mode' => 'gallery', 'participant_handle' => '@Tim.Event',
        ])->assertOk();
        $this->postJson(route('orders.submit', [$order, $item]))->assertUnprocessable();
        $this->postJson($route($second), [
            'caption_override' => 'Caption kedua', 'poster_mode' => 'gallery',
        ])->assertOk();
        $this->postJson($mode, ['mode' => 'shared'])->assertOk();
        $this->assertSame([$a, $b], $second->fresh()->postersForPosting()->modelKeys());
        $this->assertSame('Caption pertama', $second->fresh()->captionForPosting());
        $this->postJson($mode, ['mode' => 'separate'])->assertOk();
        $this->postJson(route('orders.submit', [$order, $item]))->assertOk();
        $this->assertSame([$a, $b], $first->fresh()->postersForPosting()->modelKeys());
        $this->assertSame([$d, $c], $second->fresh()->postersForPosting()->modelKeys());
        $this->assertSame('Caption kedua', $second->fresh()->captionForPosting());
        $this->postJson($route($second), ['poster_mode' => 'all'])->assertForbidden();
        $flow->review($item, true, null);
        $flow->schedule($first, ['date' => now(config('ilb.timezone'))->addDays(3)->toDateString(), 'time' => '09:00'], true);
        $flow->publish($first, 'https://www.instagram.com/p/event_123/', null);
        $flow->markParticipantTagged($first, true);
        $this->get(route('orders.show', $order))->assertOk()->assertSee('@tim.event')->assertSee('Sudah ditag');
    }

    private function instagramOrder(int $count = 1): Order
    {
        Package::where('slug', 'free')->update(['publication_count' => $count, 'max_posters' => 3]);
        $order = $this->apply('free', [
            'instagram_username' => 'event.example', 'instagram_url' => 'https://www.instagram.com/event.example/', 'follow_confirmed' => true,
        ]);
        app(Workflow::class)->verify($order->items()->sole(), true, null);

        return $order;
    }

    public function test_invite_requires_schedule_customer_confirmation_and_admin_acceptance(): void
    {
        $order = $this->instagramOrder();
        $item = $order->items()->sole();
        $slot = $item->publications()->sole();
        $url = fn ($action) => route('orders.slot.'.$action, [$order, $item, $slot]);
        $flow = app(Workflow::class);
        $instagram = app(InstagramPublication::class);
        $this->postJson($url('method'), ['mode' => 'invite'])->assertOk();
        $this->postJson(route('orders.submit', [$order, $item]), ['agree_invite' => true])->assertUnprocessable();
        $this->postJson($url('sender'), ['sender_handle' => '@Event.Fest'])->assertOk();
        $time = ['date' => now(config('ilb.timezone'))->addDays(3)->toDateString(), 'time' => '10:00'];
        $this->postJson($url('save'), $time)->assertOk();
        $this->postJson(route('orders.submit', [$order, $item]), ['agree_invite' => true])->assertOk();
        $flow->review($item, true, null);
        $flow->schedule($slot, $time, true);
        $this->postJson($url('method'), ['mode' => 'ilb'])->assertForbidden();
        $this->postJson($url('sent'))->assertConflict();
        $this->travelTo($slot->refresh()->scheduled_at);
        $this->withSession(['orders.'.$order->id => ['expires' => now()->addHour()->timestamp, 'version' => $order->access_version]]);
        $this->postJson($url('sent'), ['instagram_url' => 'https://example.com/p/test/'])->assertUnprocessable();
        $link = 'https://www.instagram.com/p/real_post/';
        $this->postJson($url('sent'), ['instagram_url' => $link])->assertOk();
        $this->assertSame('scheduled', $slot->refresh()->status);
        $this->assertSame('event.fest', $slot->sender_handle);
        $this->assertSame('sent', $slot->invite_status);
        $instagram->invitation($slot, false, 'Kirim ulang');
        $this->assertSame('missing', $slot->refresh()->invite_status);
        $this->postJson($url('sent'))->assertOk();
        $flow->publish($slot, $link, null);
        $this->assertSame('accepted', $slot->refresh()->invite_status);
        $this->assertNotNull($slot->insight_due_at);
        $this->postJson($url('sent'))->assertConflict();
    }

    public function test_mixed_shared_gallery_uses_file_identity_and_independent_accounts(): void
    {
        $order = $this->instagramOrder(2);
        $item = $order->items()->sole();
        [$first, $second] = $item->publications;
        $url = fn ($action, $slot) => route('orders.slot.'.$action, [$order, $item, $slot]);
        $this->postJson($url('method', $first), ['mode' => 'invite'])->assertOk();
        $this->postJson($url('sender', $first), ['sender_handle' => 'event'])->assertOk();
        $time = ['date' => now(config('ilb.timezone'))->addDays(3)->toDateString(), 'time' => '10:00'];
        $this->postJson($url('save', $first), $time)->assertOk();
        $accounts = ['poster_mode' => 'gallery', 'participant_handle' => '@Tag1, @Tag2'];
        $this->postJson($url('materials', $second), $accounts + ['collaborators' => 'tag1'])->assertUnprocessable();
        $this->postJson($url('materials', $second), $accounts + ['collaborators' => 'A, a'])->assertUnprocessable();
        $this->postJson($url('materials', $second), $accounts + ['collaborators' => 'a,b,c'])->assertUnprocessable();
        $this->postJson($url('materials', $second), $accounts + ['collaborators' => '@A, B'])->assertOk();
        $this->assertSame(['tag1', 'tag2'], $second->refresh()->tags());
        $this->assertSame(['a', 'b'], $second->collaborators);
        $this->postJson(route('orders.upload', [$order, $item]), [
            'files' => [UploadedFile::fake()->image('a.png'), UploadedFile::fake()->image('b.png')],
        ])->assertOk();
        [$a, $b] = $first->refresh()->poster_ids;
        $slides = $url('slides', $first);
        $this->postJson($slides, ['caption_mode' => 'multiple', 'slides' => [999 => 'invalid']])->assertUnprocessable();
        $this->postJson($slides, ['caption_mode' => 'multiple', 'slides' => [$a => 'First']])->assertOk();
        $this->postJson(route('orders.submit', [$order, $item]), ['agree_invite' => true])->assertUnprocessable();
        $this->postJson($slides, ['caption_mode' => 'multiple', 'slides' => [$b => 'Second']])->assertOk();
        $this->postJson(route('orders.sort', [$order, $item]), ['ids' => [$b, $a]])->assertOk();
        $this->postJson(route('orders.upload', [$order, $item, 'replace' => $b]), ['files' => [UploadedFile::fake()->image('c.png')]])->assertOk();
        $this->assertSame('Second', $second->fresh()->captionForPosting());
        $this->assertTrue($first->fresh()->postersForPosting()->isEmpty());
        $this->postJson(route('orders.submit', [$order, $item]), ['agree_invite' => true])->assertOk();
        $this->view('filament.item-detail', ['item' => $item->fresh()])->assertSee('Caption poster 2')->assertSee('Undangan pelanggan');
        $flow = app(Workflow::class);
        $flow->review($item, true, null);
        $flow->schedule($second, $time, true);
        $admin = User::factory()->create(['role_id' => Role::where('name', 'Super Admin')->value('id')]);
        $this->actingAs($admin);
        Livewire::test(PostingCenter::class)
            ->assertCanSeeTableRecords([$second, $first])
            ->callTableAction('publish', $second, ['instagram_url' => 'https://www.instagram.com/p/example/'])
            ->assertHasNoTableActionErrors();
        $flow->markParticipantTagged($second, true);
        app(InstagramPublication::class)->confirmOutgoing($second, true);
        app(InstagramPublication::class)->confirmOutgoing($second, true);
        $this->assertTrue($second->refresh()->collaborators_sent);
        $this->assertTrue($second->participant_tagged);
    }

    public function test_publication_controls_respect_package_snapshot_and_global_caption_setting(): void
    {
        Package::where('slug', 'free')->update(['allow_invite' => false, 'max_tags' => 0, 'max_collaborators' => 0]);
        $order = $this->instagramOrder();
        $item = $order->items()->sole();
        $slot = $item->publications()->sole();
        $url = fn ($action) => route('orders.slot.'.$action, [$order, $item, $slot]);
        Package::where('slug', 'free')->update(['allow_invite' => true]);
        $this->postJson($url('method'), ['mode' => 'invite'])->assertForbidden();
        $this->postJson($url('materials'), ['poster_mode' => 'all', 'participant_handle' => 'tag'])->assertUnprocessable();
        $this->postJson($url('materials'), ['poster_mode' => 'all', 'collaborators' => 'partner'])->assertUnprocessable();
        $this->postJson(route('orders.upload', [$order, $item]), [
            'files' => [UploadedFile::fake()->image('first.png'), UploadedFile::fake()->image('second.png')],
        ])->assertOk();
        $contact = Setting::where('key', 'contact')->sole();
        $contact->update(['value' => ['multiple_captions' => false] + $contact->value]);
        $this->postJson($url('slides'), ['caption_mode' => 'multiple'])->assertForbidden();
        $this->get(route('orders.show', $order))->assertOk()->assertDontSee('Caption carousel');
    }

    public function test_selected_posters_follow_gallery_order_and_keep_captions_on_replace(): void
    {
        $order = $this->instagramOrder();
        $item = $order->items()->sole();
        $slot = $item->publications()->sole();
        $this->postJson(route('orders.upload', [$order, $item]), [
            'files' => [UploadedFile::fake()->image('a.png'), UploadedFile::fake()->image('b.png'), UploadedFile::fake()->image('c.png')],
        ])->assertOk();
        [$a, $b, $c] = $item->files()->pluck('id')->all();
        $this->postJson(route('orders.slot.materials', [$order, $item, $slot]), [
            'poster_mode' => 'select', 'poster_ids' => [$a, $c],
        ])->assertOk();
        $this->postJson(route('orders.slot.slides', [$order, $item, $slot]), [
            'caption_mode' => 'multiple', 'slides' => [$a => 'Awal', $c => 'Akhir'],
        ])->assertOk();
        $this->postJson(route('orders.sort', [$order, $item]), ['ids' => [$c, $b, $a]])->assertOk();
        $this->assertSame([$c, $a], $slot->fresh()->postersForPosting()->modelKeys());
        $this->postJson(route('orders.upload', [$order, $item, 'replace' => $c]), [
            'files' => [UploadedFile::fake()->image('new.png')],
        ])->assertOk();
        $this->assertSame('Akhir', $slot->fresh()->captionForPosting());
        $this->postJson(route('orders.submit', [$order, $item]))->assertOk();
    }

    public function test_shared_mode_uses_first_ilb_gallery_in_mixed_order_without_overwriting_invite_draft(): void
    {
        $order = $this->instagramOrder(2);
        $item = $order->items()->sole();
        [$first, $second] = $item->publications;
        $mode = route('orders.content-mode', [$order, $item]);
        $this->postJson($mode, ['mode' => 'separate'])->assertOk();
        foreach ([$first, $second] as $slot) {
            $this->postJson(route('orders.upload', [$order, $item, 'publication' => $slot->id]), [
                'files' => [UploadedFile::fake()->image('a.png'), UploadedFile::fake()->image('b.png')],
            ])->assertOk();
            $this->postJson(route('orders.slot.materials', [$order, $item, $slot]), [
                'poster_mode' => 'gallery', 'caption_override' => 'Caption '.$slot->sequence,
            ])->assertOk();
        }
        $original = $first->refresh()->poster_ids;
        [$a, $b] = $second->refresh()->poster_ids;
        $this->postJson(route('orders.slot.slides', [$order, $item, $second]), [
            'caption_mode' => 'multiple', 'slides' => [$a => 'A', $b => 'B'],
        ])->assertOk();
        $this->postJson(route('orders.slot.method', [$order, $item, $first]), ['mode' => 'invite'])->assertOk();
        $this->postJson($mode, ['mode' => 'shared'])->assertOk();
        $this->assertSame([$a, $b], $second->fresh()->postersForPosting()->modelKeys());
        $this->assertSame('A', $second->fresh()->captionForPosting());
        $this->postJson(route('orders.sort', [$order, $item]), ['ids' => [$b, $a]])->assertOk();
        $this->assertSame('B', $second->fresh()->captionForPosting());
        $this->postJson($mode, ['mode' => 'separate'])->assertOk();
        $this->assertSame($original, $first->refresh()->poster_ids);
        $this->assertSame('Caption 1', $first->caption_override);
    }

    public function test_rescheduling_requires_a_new_invitation_and_prevents_reopening_after_confirmation(): void
    {
        $order = $this->instagramOrder();
        $item = $order->items()->sole();
        $slot = $item->publications()->sole();
        $url = fn ($action) => route('orders.slot.'.$action, [$order, $item, $slot]);
        $flow = app(Workflow::class);
        $this->postJson($url('method'), ['mode' => 'invite'])->assertOk();
        $this->postJson($url('sender'), ['sender_handle' => '@pengirim'])->assertOk();
        $time = ['date' => now(config('ilb.timezone'))->addDays(3)->toDateString(), 'time' => '10:00'];
        $this->postJson($url('save'), $time)->assertOk();
        $this->postJson(route('orders.submit', [$order, $item]))->assertUnprocessable();
        $this->postJson(route('orders.submit', [$order, $item]), ['agree_invite' => true])->assertOk();
        $flow->review($item, true, null);
        $flow->schedule($slot, $time, true);
        $this->postJson($url('method'), ['mode' => 'ilb', 'resubmit' => true])->assertForbidden();
        $this->postJson($url('sender'), ['sender_handle' => 'other'])->assertForbidden();
        $this->get(route('orders.show', $order))->assertOk()->assertSee('data-invite-at', false)->assertDontSee('Ubah metode publikasi');
        $this->travelTo($slot->refresh()->scheduled_at->copy()->addSecond());
        $this->withSession(['orders.'.$order->id => ['expires' => now()->addHour()->timestamp, 'version' => $order->access_version]]);
        $this->postJson($url('sent'), ['instagram_url' => 'https://instagram.com/p/test/'])->assertOk();
        $this->postJson($url('sent'))->assertConflict();
        $flow->schedule($slot, $time, true);
        $this->assertSame('sent', $slot->refresh()->invite_status);
        $flow->schedule($slot, ['date' => now(config('ilb.timezone'))->addDays(3)->toDateString(), 'time' => '11:00'], true);
        $this->assertNull($slot->refresh()->invite_status);
        $this->assertNull($slot->invite_url);
        $this->postJson($url('sent'))->assertConflict();
        $this->actingAs(User::factory()->create(['role_id' => Role::where('name', 'Super Admin')->value('id')]));
        Livewire::test(PostingCenter::class)
            ->assertTableActionHidden('publish', $slot)
            ->assertTableActionHidden('missing', $slot);
    }

    public function test_invite_schedule_does_not_bypass_package_restrictions_when_switching_back(): void
    {
        $item = $this->instagramOrder()->items()->sole();
        $item->update(['package_snapshot' => ['allow_schedule_request' => false] + $item->package_snapshot]);
        $slot = $item->publications()->sole();
        $url = fn ($action) => route('orders.slot.'.$action, [$item->order, $item, $slot]);
        $time = ['date' => now(config('ilb.timezone'))->addDays(3)->toDateString(), 'time' => '10:00'];
        $this->postJson($url('save'), $time)->assertForbidden();
        $this->postJson($url('method'), ['mode' => 'invite'])->assertOk();
        $this->postJson($url('save'), $time)->assertOk();
        $this->postJson($url('method'), ['mode' => 'ilb'])->assertOk();
        $this->assertNull($slot->refresh()->requested_at);
        $this->postJson($url('save'), $time)->assertForbidden();
    }

    private function apply(string $slug, array $evidence): Order
    {
        $package = Package::where('slug', $slug)->sole();
        $package->update(['is_active' => true, 'includes_insight' => true, 'allow_schedule_request' => true]);
        $key = (string) Str::uuid();
        $this->withSession(['checkout_key' => $key])->postJson('/checkout', $this->fields($key, $package) + $evidence)->assertOk();

        return Order::latest('id')->firstOrFail();
    }

    private function fields(string $key, Package $package): array
    {
        return ['checkout_key' => $key, 'type' => $package->type, 'package_id' => $package->id, 'name' => 'Tim Event', 'email' => 'customer@example.test', 'whatsapp' => '081234567890', 'event_name' => 'Event', 'terms' => true];
    }
}
