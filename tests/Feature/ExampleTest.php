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
        $this->get('/')->assertOk()->assertSee('Publikasikan eventmu')->assertSee('Instagram')->assertSee('Paket berbayar belum tersedia');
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

    public function test_shared_navigation_marks_current_customer_section(): void
    {
        $this->seed();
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
            ->assertSee('Publikasikan eventmu')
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
        $this->get('/')->assertOk()->assertDontSee('Contoh detail pesanan')->assertSee('showcase/festival.webp');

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
