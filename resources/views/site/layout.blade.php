@php
    $brand = \App\Services\Settings::get('brand');
    $contact = \App\Services\Settings::get('contact');
    $seo = \App\Services\Settings::get('seo');
    $visibleBlocks = \App\Services\Settings::get('landing')['sections'] ?? ['steps'];
    $name = $brand['name'] ?? 'ILB Media';
    $private = request()->is('orders/*','access/*','akun','akun/*','track','checkout','cart');
    $activePackages = request()->routeIs('packages*');
    $activeOrders = request()->routeIs('track','track.send','orders.*','order.access','customer.*');
    $customerSignedIn = session('customer_portal.expires', 0) >= now()->timestamp;
    $ordersUrl = route($customerSignedIn ? 'customer.account' : 'track');
    $ordersLabel = $customerSignedIn ? 'Publikasi saya' : 'Cek status publikasi';
    $adminSignedIn = app(\App\Services\AdminSessions::class)->canOpenDashboard(request());
    $activeCart = request()->routeIs('cart','checkout','checkout.place');
    $pageTitle = trim($__env->yieldContent('title'));
    $description = $seo['description'] ?? 'Layanan media partner Instagram untuk lomba, beasiswa, dan event.';
@endphp
<!doctype html>
<html lang="id" class="ilb-site {{ request()->routeIs('home') ? 'ilb-home' : 'ilb-inner' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ $description }}">
    @if($private)<meta name="robots" content="noindex,nofollow">@else
        <link rel="canonical" href="{{ url()->current() }}">
        <meta property="og:title" content="{{ $pageTitle ?: ($seo['title'] ?? 'ILB Media Partner') }}">
        <meta property="og:description" content="{{ $description }}">
        <meta property="og:url" content="{{ url()->current() }}">
        @if(!empty($seo['image']))<meta property="og:image" content="{{ asset('storage/'.$seo['image']) }}">@endif
    @endif
    @if(!empty($brand['favicon']))<link rel="icon" href="{{ asset('storage/'.$brand['favicon']) }}">@endif
    <title>{{ $pageTitle ? $pageTitle.' · '.$name : ($seo['title'] ?? 'ILB Media Partner') }}</title>
    @vite(['resources/css/app.css','resources/js/app.js'])
    @yield('head')
</head>
<body class="site-app-shell" x-data="{ menu: false }" @resize.window="if (window.innerWidth > 1023 && menu) $refs.mobileDrawer.close()">
<a class="skip-link" href="#main">Langsung ke isi</a>
<header class="header">
    <div class="wrap nav">
        <a href="{{ route('home') }}" class="wordmark" aria-label="{{ $name }} beranda">
            @if(!empty($brand['logo']))<img class="brand-logo" src="{{ asset('storage/'.$brand['logo']) }}" alt="{{ $name }}">@else<span class="brand-tile" aria-hidden="true">ilb.</span><span>{{ $name }}</span>@endif
        </a>
        <nav class="desktop-nav" aria-label="Navigasi utama">
            <a href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" @endif>Beranda</a>
            <a href="{{ route('packages') }}" @if($activePackages) aria-current="page" @endif>Paket</a>
            @if(in_array('community', $visibleBlocks, true))<a href="{{ route('home') }}#pengajuan" @click="$dispatch('show-community')">Kolaborasi</a>@endif
            @if(in_array('steps',$visibleBlocks,true))<a href="{{ route('home') }}#cara-kerja">Cara kerja</a>@endif
            <a href="{{ route('help') }}" @if(request()->routeIs('help*')) aria-current="page" @endif>Panduan</a>
        </nav>
        <div class="nav-actions">
            <a class="cart-link" href="{{ route('cart') }}" aria-label="Keranjang" @if($activeCart) aria-current="page" @endif><x-ilb-icon name="shopping-bag"/><span data-cart-count hidden>0</span></a>
            @if($adminSignedIn)
                <a class="button outline nav-dashboard" href="{{ \App\Filament\Pages\Overview::getUrl(panel: 'admin') }}">
                    <x-ilb-icon name="layout-dashboard" :size="16"/> Dashboard
                </a>
            @endif
            <a class="button primary nav-cta" href="{{ $ordersUrl }}" @if($activeOrders) aria-current="page" @endif>{{ $customerSignedIn ? $ordersLabel : 'Cek status' }} <x-ilb-icon name="arrow-right" :size="16"/></a>
            <button class="icon-button mobile-menu" type="button" x-ref="mobileMenuButton" @click="$refs.mobileDrawer.showModal(); menu = true" :aria-expanded="menu" aria-controls="mobile-drawer" aria-label="Menu navigasi"><x-ilb-icon name="menu"/></button>
        </div>
    </div>
    <dialog id="mobile-drawer" class="mobile-drawer" x-ref="mobileDrawer" @close="menu = false; $refs.mobileMenuButton.focus()"
        @click.self="$refs.mobileDrawer.close()" aria-labelledby="mobile-drawer-title">
        <div class="mobile-drawer-content">
            <div class="mobile-drawer-header">
                <strong id="mobile-drawer-title">{{ $name }}</strong>
                <button class="icon-button" type="button" autofocus @click="$refs.mobileDrawer.close()" aria-label="Tutup menu">
                    <x-ilb-icon name="x"/>
                </button>
            </div>
            <nav id="mobile-nav" class="mobile-nav" aria-label="Navigasi seluler" @click="if ($event.target.closest('a')) $refs.mobileDrawer.close()">
                <a href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" @endif>Beranda</a>
                <a href="{{ route('packages') }}" @if($activePackages) aria-current="page" @endif>Paket</a>
                @if(in_array('steps',$visibleBlocks,true))<a href="{{ route('home') }}#cara-kerja">Cara kerja</a>@endif
                <a href="{{ route('help') }}" @if(request()->routeIs('help*')) aria-current="page" @endif>Panduan</a>
                <a href="{{ route('contact') }}" @if(request()->routeIs('contact')) aria-current="page" @endif>Kontak</a>
                <a href="{{ $ordersUrl }}" @if($activeOrders) aria-current="page" @endif>{{ $ordersLabel }}</a>
                <a href="{{ route('cart') }}" @if($activeCart) aria-current="page" @endif>Keranjang</a>
            </nav>
        </div>
    </dialog>
</header>
<main id="main">
    @if(session('notice'))<div class="wrap"><p class="notice" role="status">{{ session('notice') }}</p></div>@endif
    @if($errors->any())
        <div class="wrap"><div class="notice error" role="alert"><ul>@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div></div>
    @endif
    @yield('main')
</main>
<nav class="site-mobile-tabs" aria-label="Navigasi utama">
    <a href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" @endif><x-ilb-icon name="newspaper" :size="19"/><span>Beranda</span></a>
    <a href="{{ route('packages') }}" @if($activePackages) aria-current="page" @endif><x-ilb-icon name="layers" :size="19"/><span>Paket</span></a>
    <a href="{{ $ordersUrl }}" @if($activeOrders) aria-current="page" @endif><x-ilb-icon name="clipboard-list" :size="19"/><span>Status</span></a>
    <a href="{{ route('cart') }}" class="site-tab-cart" @if($activeCart) aria-current="page" @endif><span class="site-tab-cart-icon"><x-ilb-icon name="shopping-bag" :size="19"/><span class="site-cart-badge" data-cart-count hidden>0</span></span><span>Keranjang</span></a>
</nav>
<footer class="footer">
    <div class="wrap footer-top">
        <div><a href="{{ route('home') }}" class="wordmark">@if(!empty($brand['logo']))<img class="brand-logo" src="{{ asset('storage/'.$brand['logo']) }}" alt="{{ $name }}">@else<span class="brand-tile" aria-hidden="true">ilb.</span><span>{{ $name }}</span>@endif</a>
            <p>{{ $brand['footer'] ?? 'Media partner Instagram untuk lomba, beasiswa, dan event.' }}</p></div>
        <div class="footer-links"><strong>Layanan</strong><a href="{{ route('packages') }}" @if($activePackages) aria-current="page" @endif>Paket publikasi</a><a href="{{ $ordersUrl }}" @if($activeOrders) aria-current="page" @endif>{{ $ordersLabel }}</a><a href="{{ route('cart') }}" @if($activeCart) aria-current="page" @endif>Keranjang</a><a href="{{ route('help') }}" @if(request()->routeIs('help*')) aria-current="page" @endif>Pusat bantuan</a></div>
        <div class="footer-links"><strong>ILB Media</strong><a href="{{ route('contact') }}" @if(request()->routeIs('contact')) aria-current="page" @endif>Kontak</a><a href="https://www.instagram.com/{{ rawurlencode(ltrim($contact['instagram'] ?? 'info.lomba.beasiswa','@')) }}/">Instagram <x-ilb-icon name="arrow-up-right" :size="14"/></a>
            @if(\App\Models\ContentEntry::where('kind','terms')->where('published',true)->exists())<a href="{{ route('terms') }}">Syarat dan ketentuan</a>@endif
            @if(\App\Models\ContentEntry::where('kind','privacy')->where('published',true)->exists())<a href="{{ route('privacy') }}">Kebijakan privasi</a>@endif
            @unless($adminSignedIn)
                <a class="button outline footer-admin-login" href="{{ route('filament.admin.auth.login') }}"><x-ilb-icon name="arrow-up-right" :size="16"/> Login admin</a>
            @endunless
        </div>
    </div>
    <div class="wrap footer-bottom"><span>© {{ now(config('ilb.timezone'))->year }} {{ $name }}</span><span>Indonesia · WIB</span></div>
</footer>
<div id="feedback" class="toast" role="status" aria-live="polite" hidden></div>
<dialog id="preview" aria-labelledby="image-preview-title">
    <div class="preview-toolbar"><strong id="image-preview-title">Pratinjau gambar</strong><button type="button" class="icon-button" aria-label="Tutup gambar"><x-ilb-icon name="x"/></button></div>
    <img alt="Gambar ukuran asli">
    <a class="button outline" href="">Unduh gambar</a>
</dialog>
</body>
</html>
