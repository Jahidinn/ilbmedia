<?php

namespace Tests\Feature;

use App\Models\ContentEntry;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_home_is_readable_without_any_active_catalog(): void
    {
        $this->seed();
        $this->get('/')->assertOk()->assertSee('Kamu bikin eventnya,')->assertSee('Instagram')->assertSee('Paket berbayar belum tersedia');
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('/orders/');
        $this->get('/up')->assertOk();
    }

    public function test_home_replaces_task_shortcuts_with_instagram_content(): void
    {
        $this->seed();
        $this->get('/')
            ->assertOk()
            ->assertDontSee('Mau ke mana hari ini?')
            ->assertDontSee('app-quick-grid')
            ->assertSee('Lihat publikasi terbaru')
            ->assertSee('Follow di Instagram')
            ->assertSee('site-mobile-tabs')
            ->assertDontSee('#contoh-posting')
            ->assertSee(route('filament.admin.auth.login'))
            ->assertSee('Login admin');
    }

    public function test_legacy_default_home_sections_follow_the_reference_order(): void
    {
        $this->seed();
        $landing = Setting::where('key', 'landing')->firstOrFail();
        $landing->update(['value' => [
            'sections' => ['proof', 'steps', 'packages', 'community', 'compare', 'showcase', 'faq', 'contact'],
        ] + $landing->value]);
        $html = $this->get('/')->assertOk()->getContent();

        self::assertLessThan(strpos($html, 'id="cara-kerja"'), strpos($html, 'id="paket"'));
        self::assertLessThan(strpos($html, 'id="paket"'), strpos($html, 'id="contoh-posting"'));
    }

    public function test_home_highlights_free_packages_and_uses_dashboard_reach_and_clients(): void
    {
        $this->seed(\Database\Seeders\DemoSeeder::class);
        $this->get('/')->assertOk()->assertSeeTextInOrder([
            'Mulai dari gratis', 'Akses insight kapan pun', 'Mudah melacak publikasi', 'Transaksi aman',
            '490K', '7 juta', '100K',
            'Paket Media Partner', 'Media Partner Free', 'Kolaborasi Evenverse', 'Paid Promote', 'Bandingkan paket publikasi',
        ]);
        $landing = Setting::where('key', 'landing')->firstOrFail();
        $landing->update(['value' => [
            'followers' => '505K', 'clients' => [
                ['name' => 'Klien A', 'logo' => 'clients/a.png'],
                ['name' => 'Klien B', 'logo' => 'clients/b.webp'],
            ],
        ] + $landing->value]);
        $this->get('/')->assertOk()->assertSeeTextInOrder([
                'Klien kami', '505K', 'Lihat publikasi terbaru', 'Follow di Instagram', 'Ajukan Free', 'Ajukan Kolaborasi',
                'Dari pesan sampai tayang', 'Pertanyaan umum',
            ])
            ->assertDontSee('publication-features')
            ->assertSeeInOrder(['storage/clients/a.png', 'alt="Klien A"', 'storage/clients/b.webp', 'alt="Klien B"'], false);
        $landing->update(['value' => ['clients' => []] + $landing->value]);
        $this->get('/')->assertOk()->assertDontSee('Klien kami')->assertSee('Kolaborasi Evenverse');
    }

    public function test_custom_plan_contact_on_home_and_catalog(): void
    {
        $this->seed(\Database\Seeders\DemoSeeder::class);
        foreach (['/', '/packages'] as $path) {
            $this->get($path)->assertOk()->assertSeeInOrder([
                'class="landing-pricing"', 'Butuh paket custom sesuai kebutuhanmu',
                'href="https://wa.me/6285166980701?text=', 'Hubungi admin', 'id="bandingkan"',
            ], false);
        }
        $this->get(route('contact'))->assertOk()->assertSeeInOrder(['https://wa.me/6285166980701', 'Hubungi via WhatsApp'], false);
        Setting::where('key', 'contact')->firstOrFail()->update(['value' => ['whatsapp' => '081234567890']]);
        foreach (['/', '/packages'] as $path) {
            $this->get($path)->assertSeeInOrder(['id="custom-plan-title"', 'https://wa.me/6281234567890', 'Hubungi admin'], false);
        }
    }

    public function test_shared_navigation_marks_current_customer_section(): void
    {
        $this->seed();
        $this->get('/')->assertOk()
            ->assertSee('class="button primary nav-cta" href="'.route('track').'"', false)
            ->assertDontSee('class="track-link"', false);
        $this->get('/packages')->assertOk()->assertSee('aria-current="page" >Paket</a>', false);
        $this->get('/track')->assertOk()->assertSee('aria-current="page" >Cek status publikasi</a>', false);
        $cart = $this->get('/cart')->assertOk();
        $cart->assertSee('class="cart-link"', false)
            ->assertSee('class="site-tab-cart"', false)
            ->assertSee('aria-current="page"', false);
    }

    public function test_home_hero_uses_illustration_and_respects_custom_image_settings(): void
    {
        $this->seed();
        $landing = Setting::where('key', 'landing')->firstOrFail();
        $showcase = ContentEntry::create([
            'kind' => 'showcase', 'slug' => 'uji-poster', 'title' => 'Festival kampus',
            'image' => 'showcase/festival.webp', 'published' => false,
        ]);
        $landing->update(['value' => [
            'headline' => 'Publikasikan lomba, beasiswa, dan event di Instagram',
            'description' => 'Pilih paket, kirim poster dan caption, lalu pantau jadwal serta hasil publikasi dari satu pesanan.',
        ] + $landing->value]);
        $this->get('/')
            ->assertOk()
            ->assertSee('Kamu bikin eventnya,')
            ->assertSee('Instagram')
            ->assertSee('Media partner untuk lomba')
            ->assertDontSee('Contoh detail pesanan')
            ->assertSee('images/hero-panitia-kampus.jpg')
            ->assertDontSee('Lomba Karya Tulis');

        $landing->update(['value' => ['headline' => 'Publikasi untuk komunitas kampus'] + $landing->value]);
        $this->get('/')
            ->assertOk()
            ->assertSee('Publikasi untuk komunitas kampus')
            ->assertDontSee('Contoh detail pesanan')
            ->assertDontSee('showcase/festival.webp');

        $showcase->update(['published' => true]);
        $this->get('/')->assertOk()->assertDontSee('Contoh detail pesanan')
            ->assertSee('href="#contoh-posting"', false)
            ->assertSeeInOrder(['data-home-hero-art', 'showcase/festival.webp', 'id="contoh-posting"'], false)
            ->assertDontSee('images/hero-panitia-kampus.jpg');

        $landing->update(['value' => ['hero_image' => 'brand/pilihan.webp'] + $landing->value]);
        $this->get('/')
            ->assertOk()
            ->assertSee('storage/brand/pilihan.webp')
            ->assertSee('alt="Publikasi event ILB Media"', false)
            ->assertDontSee('data-home-hero-art aria-hidden="true"', false)
            ->assertSee('showcase/festival.webp');
        $this->get('/')->assertOk()->assertSee('storage/brand/pilihan.webp')->assertDontSee('images/hero-panitia-kampus.jpg');

        $landing->update(['value' => ['sections' => ['packages']] + $landing->value]);
        $this->get('/')
            ->assertOk()
            ->assertSee('Follow di Instagram')
            ->assertDontSee('showcase/festival.webp');
    }
}
