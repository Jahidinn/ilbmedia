@extends('site.layout')
@php
    $landing = \App\Services\Settings::get('landing') + \App\Services\Settings::LANDING_DEFAULTS;
    $contact = \App\Services\Settings::get('contact');
    $defaultSections = ['proof', 'showcase', 'community', 'packages', 'compare', 'steps', 'faq', 'contact'];
    $blocks = $landing['sections'] ?? $defaultSections;
    if (in_array($blocks, [
        ['proof', 'steps', 'packages', 'community', 'compare', 'showcase', 'faq', 'contact'],
        ['showcase', 'packages', 'compare', 'community', 'steps', 'proof', 'faq', 'contact'],
        ['packages', 'steps', 'showcase', 'compare', 'faq', 'proof', 'community', 'contact'],
        ['packages', 'compare', 'steps', 'showcase', 'proof', 'community', 'faq', 'contact'],
    ], true)) {
        $blocks = $defaultSections;
    }
    $showCommunity = in_array('community', $blocks, true);
    $showPaid = in_array('packages', $blocks, true);
    if ($showCommunity) {
        $blocks = array_values(array_unique(str_replace('community', 'packages', $blocks)));
    }
    if (!empty($landing['clients'])) {
        array_unshift($blocks, 'clients');
    }
    $paid = $packages->where('type', 'paid');
    $hasFree = $showCommunity && $packages->contains('type', 'free');
    $defaultHeadline = 'Kamu bikin eventnya, kami bantu ramaikan.';
    $headline = $landing['headline'] ?? null;
    $headline = !$headline || in_array($headline, [
        'Publikasikan eventmu di Instagram.',
        'Bikin event kamu lebih terlihat.',
        'Promosikan eventmu di Instagram',
        'Kenalkan eventmu di Instagram.',
        'Publikasikan lomba, beasiswa, dan event di Instagram',
    ], true)
        ? $defaultHeadline : $headline;
    $profileLogo = \App\Services\Settings::get('brand')['logo'] ?? null;
    $instagramHandle = ltrim($contact['instagram'] ?? 'info.lomba.beasiswa', '@') ?: 'info.lomba.beasiswa';
    $description = $landing['description'] ?? null;
    $description = !$description || in_array($description, [
        'Publikasikan lomba, beasiswa, dan event melalui jaringan media ILB Media.',
        'Promosi lomba, beasiswa, dan event dengan proses yang mudah dipantau.',
        'Media partner untuk lomba, beasiswa, dan acara kampus.',
        'Media partner untuk lomba, beasiswa, dan acara komunitas. Pilih paket, kirim materi, lalu pantau jadwal tayang.',
        'Pilih paket, kirim poster dan caption, lalu pantau jadwal serta hasil publikasi dari satu pesanan.',
    ], true)
        ? 'Media partner untuk lomba, beasiswa, dan acara kampus di @'.$instagramHandle.'.' : $description;
    $hasShowcase = in_array('showcase', $blocks, true) && $showcases->isNotEmpty();
    $poster = $hasShowcase
        ? $showcases->first(fn ($entry) => filled($entry->image)) : null;
    $customHero = filled($landing['hero_image'] ?? null);
    $hasHeroImage = $customHero || $poster;
    $heroImage = $customHero ? asset('storage/'.$landing['hero_image'])
        : ($poster ? asset('storage/'.$poster->image) : asset('images/hero-panitia-kampus.jpg'));
    $heroAlt = $customHero ? ($landing['hero_alt'] ?? 'Publikasi event ILB Media')
        : ($poster ? 'Poster '.$poster->title : 'Contoh publikasi acara kampus');
    $instagramUrl = 'https://www.instagram.com/'.rawurlencode($instagramHandle).'/';
    $cta = $landing['cta'] ?? null;
    $cta = !$cta || $cta === 'Pilih paket' ? 'Lihat paket & harga' : $cta;
@endphp
@section('head')
<script type="application/ld+json">{!! json_encode(['@'.'context'=>'https://schema.org','@type'=>'WebSite','name'=>'ILB Media Partner','url'=>route('home')], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endsection
@section('main')
<div class="landing">
    <section class="landing-hero" aria-labelledby="landing-title">
        <div class="wrap landing-hero-grid">
            <div class="landing-hero-copy">
                <span class="hero-channel"><x-ilb-icon name="instagram" :size="15"/> Media partner Instagram</span>
                <h1 id="landing-title">
                    @if($headline === $defaultHeadline)
                        <span class="hero-opening">Kamu bikin eventnya,</span>
                        <span class="hero-promise">kami bantu <em>ramaikan.<svg aria-hidden="true" viewBox="0 0 240 14" preserveAspectRatio="none">
                            <path fill="currentColor" d="M1 10Q103 -7 235 6Q242 8 236 10Q110 4 6 14Q0 14 1 10Z"/>
                        </svg></em></span>
                    @else
                        {{ $headline }}
                    @endif
                </h1>
                <p class="landing-lead">{{ $description }}</p>
                <div class="actions hero-actions">
                    <a class="button primary" href="{{ in_array('packages', $blocks, true) ? '#paket' : route('packages') }}">
                        {{ $cta }} <x-ilb-icon name="arrow-right" :size="16"/>
                    </a>
                    @if($hasShowcase)
                        <a class="button outline" href="#contoh-posting">Lihat publikasi</a>
                    @else
                        <a class="button outline" href="{{ $instagramUrl }}" target="_blank" rel="noopener noreferrer">Buka Instagram</a>
                    @endif
                </div>
            </div>
            <figure class="hero-profile" data-home-hero-art>
                <figcaption class="hero-profile-heading">
                    <span class="hero-profile-avatar" aria-hidden="true">
                        @if($profileLogo)
                            <img src="{{ asset('storage/'.$profileLogo) }}" alt="">
                        @else
                            <span>ilb.</span>
                        @endif
                    </span>
                    <span><strong>{{ $instagramHandle }}</strong><small>ILB Media</small></span>
                    <a class="hero-follow" href="{{ $instagramUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Buka profil Instagram ILB Media">Ikuti</a>
                </figcaption>
                <div @class(['landing-art', 'landing-art-custom' => $hasHeroImage])>
                    <img src="{{ $heroImage }}" fetchpriority="high"
                        @if(!$hasHeroImage) width="1080" height="608" @endif
                        alt="{{ $heroAlt }}">
                    @unless($hasHeroImage)
                        <div class="sample-poster" aria-hidden="true">
                            <small>Contoh publikasi</small>
                            <strong>Festival<br>Kampus<span>.</span></strong>
                        </div>
                    @endunless
                </div>
                <a class="hero-post" href="{{ $instagramUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Lihat publikasi {{ '@'.$instagramHandle }} di Instagram">
                    <span class="hero-post-icons" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M12 21 3 12C-2 5 6-1 12 6 18-1 26 5 21 12Z"/></svg>
                        <strong>10K</strong>
                        <svg viewBox="0 0 24 24"><path d="M21 21l-5-1.3A9.5 9.5 0 1 1 20 16Z"/></svg>
                        <strong>24</strong>
                        <svg viewBox="0 0 24 24"><path d="M2 4h20L14 22l-4-11Z M10 11 22 4"/></svg>
                        <svg viewBox="0 0 24 24"><path d="M5 3h14v18l-7-5-7 5Z"/></svg>
                    </span>
                    <strong>{{ $instagramHandle }}</strong> {{ $hasHeroImage ? $heroAlt : 'Festival Kampus' }}
                    <span class="hero-comment"><strong>anak.kampus</strong> Yuk, daftar bareng! 🙌</span>
                </a>
            </figure>
            <ul class="hero-facts" aria-label="Keunggulan layanan">
                <li><x-ilb-icon name="gift"/>{{ $hasFree ? 'Mulai dari gratis' : 'Pilihan paket fleksibel' }}</li>
                <li><x-ilb-icon name="chart-no-axes-combined"/>Akses insight kapan pun*</li>
                <li><x-ilb-icon name="route"/>Mudah melacak publikasi</li>
                <li><x-ilb-icon name="shield-check"/>Transaksi aman</li>
            </ul>
            <small class="hero-note">*Untuk paket dengan insight, setelah laporan tersedia.</small>
        </div>
    </section>
    @php($showcaseRendered = false)
    @foreach($blocks as $block)
        @if($block === 'showcase')
            @include('site.blocks.showcase')
            @php($showcaseRendered = true)
        @else
            @includeIf('site.blocks.'.$block)
        @endif
    @endforeach
    @if(!$showcaseRendered)
        @include('site.blocks.showcase')
    @endif
</div>
@endsection
