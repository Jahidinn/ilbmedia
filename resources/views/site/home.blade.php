@extends('site.layout')
@php
    $landing = \App\Services\Settings::get('landing');
    $contact = \App\Services\Settings::get('contact');
    $defaultSections = ['showcase', 'packages', 'compare', 'community', 'steps', 'proof', 'faq', 'contact'];
    $blocks = $landing['sections'] ?? $defaultSections;
    if (in_array($blocks, [
        ['proof', 'steps', 'packages', 'community', 'compare', 'showcase', 'faq', 'contact'],
        ['packages', 'steps', 'showcase', 'compare', 'faq', 'proof', 'community', 'contact'],
        ['packages', 'compare', 'steps', 'showcase', 'proof', 'community', 'faq', 'contact'],
    ], true)) {
        $blocks = $defaultSections;
    }
    $paid = $packages->where('type','paid');
    $defaultHeadline = 'Publikasikan eventmu di Instagram.';
    $headline = $landing['headline'] ?? null;
    $headline = !$headline || in_array($headline, [
        'Bikin event kamu lebih terlihat.',
        'Promosikan eventmu di Instagram',
        'Kenalkan eventmu di Instagram.',
        'Publikasikan lomba, beasiswa, dan event di Instagram',
    ], true)
        ? $defaultHeadline : $headline;
    $instagramHandle = ltrim($contact['instagram'] ?? 'info.lomba.beasiswa', '@') ?: 'info.lomba.beasiswa';
    $prices = $paid->map(fn ($package) => $package->price - ($previews[$package->id]['promo'] ?? 0));
    $description = $landing['description'] ?? null;
    $description = !$description || in_array($description, [
        'Publikasikan lomba, beasiswa, dan event melalui jaringan media ILB Media.',
        'Promosi lomba, beasiswa, dan event dengan proses yang mudah dipantau.',
        'Media partner untuk lomba, beasiswa, dan acara kampus.',
        'Media partner untuk lomba, beasiswa, dan acara komunitas. Pilih paket, kirim materi, lalu pantau jadwal tayang.',
        'Pilih paket, kirim poster dan caption, lalu pantau jadwal serta hasil publikasi dari satu pesanan.',
    ], true)
        ? 'Media partner untuk lomba, beasiswa, dan acara kampus di @'.$instagramHandle.'.' : $description;
    $hasHeroImage = filled($landing['hero_image'] ?? null);
    $heroImage = $hasHeroImage ? asset('storage/'.$landing['hero_image']) : asset('images/hero-panitia-kampus.jpg');
    $heroAlt = $landing['hero_alt'] ?? 'Publikasi event ILB Media';
    $instagramUrl = 'https://www.instagram.com/'.rawurlencode($instagramHandle).'/';
    $cta = $landing['cta'] ?? null;
    $cta = !$cta || $cta === 'Pilih paket' ? 'Lihat paket & harga' : $cta;
@endphp
@section('head')
<script type="application/ld+json">{!! json_encode(['@context'=>'https://schema.org','@type'=>'WebSite','name'=>'ILB Media Partner','url'=>route('home')], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endsection
@section('main')
<div class="landing">
    <section class="landing-hero" aria-labelledby="landing-title">
        <div class="wrap landing-hero-grid">
            <div class="landing-hero-copy">
                <span class="hero-channel"><x-ilb-icon name="instagram" :size="15"/> Media partner Instagram</span>
                <h1 id="landing-title">
                    @if($headline === $defaultHeadline)
                        Publikasikan eventmu <span>di Instagram.</span>
                    @else
                        {{ $headline }}
                    @endif
                </h1>
                <p class="landing-lead">{{ $description }}</p>
                <div class="actions hero-actions">
                    <a class="button primary" href="{{ in_array('packages', $blocks, true) ? '#paket' : route('packages') }}">
                        {{ $cta }} <x-ilb-icon name="arrow-right" :size="16"/>
                    </a>
                    <a class="button outline" href="{{ $instagramUrl }}" rel="noopener noreferrer" target="_blank">
                        <x-ilb-icon name="instagram" :size="16"/> Buka Instagram
                    </a>
                </div>
                @if($prices->isNotEmpty())
                    <dl class="hero-facts">
                        <div><dt>Mulai dari</dt><dd>{{ \App\Services\Labels::rupiah($prices->min()) }}</dd></div>
                        <div><dt>Paket berbayar</dt><dd>{{ $paid->count() }} pilihan</dd></div>
                        <div><dt>Akses pesanan</dt><dd>Via email</dd></div>
                    </dl>
                @endif
            </div>
            <figure class="hero-profile" data-home-hero-art>
                <figcaption class="hero-profile-heading">
                    <span class="hero-profile-avatar"><x-ilb-icon name="instagram" :size="23"/></span>
                    <span><strong>ILB Media</strong><small>{{ '@'.$instagramHandle }}</small></span>
                    <a class="icon-button" href="{{ $instagramUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Buka profil Instagram ILB Media"><x-ilb-icon name="arrow-up-right" :size="18"/></a>
                </figcaption>
                <div @class(['landing-art', 'landing-art-custom' => $hasHeroImage])>
                    <img src="{{ $heroImage }}" fetchpriority="high"
                        @if(!$hasHeroImage) width="1080" height="608" @endif
                        alt="{{ $hasHeroImage ? $heroAlt : 'Ilustrasi foto panitia kampus mendiskusikan materi publikasi' }}">
                </div>
                <div class="hero-profile-topics">
                    <span><x-ilb-icon name="clipboard-list" :size="17"/> Lomba</span>
                    <span><x-ilb-icon name="newspaper" :size="17"/> Beasiswa</span>
                    <span><x-ilb-icon name="calendar-days" :size="17"/> Event</span>
                </div>
            </figure>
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
