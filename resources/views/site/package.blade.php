@extends('site.layout')
@section('title', $package->name)
@section('main')
<section class="section site-page"><div class="wrap">
    <a href="{{ route('packages') }}" class="text-link">← Semua paket</a>
    <div class="detail-layout">
        <div class="detail-content">
            <header class="page-title">
                <h1>{{ $package->name }}</h1>
                @if($package->description)<p>{{ $package->description }}</p>@endif
            </header>
            <section class="detail-group" aria-labelledby="package-benefits">
                <h2 id="package-benefits">Yang termasuk dalam paket</h2>
                <ul class="feature-list">
                    <li><x-ilb-icon name="image" :size="16"/> {{ $package->max_posters }} gambar per konten</li>
                    <li><x-ilb-icon name="calendar-days" :size="16"/> {{ $package->publication_count }} publikasi</li>
                    @if($package->includes_insight)<li><x-ilb-icon name="layers" :size="16"/> Screenshot insight</li>@endif
                    @foreach($package->benefits ?? [] as $benefit)<li><x-ilb-icon name="check" :size="16"/> {{ $benefit }}</li>@endforeach
                </ul>
            </section>
            @if($package->requirements)
                <section class="detail-group">
                    <h2>Persyaratan</h2>
                    <ul class="feature-list">@foreach($package->requirements as $requirement)<li><x-ilb-icon name="check" :size="16"/> {{ $requirement }}</li>@endforeach</ul>
                </section>
            @endif
        </div>
        <aside class="panel detail-summary" aria-label="Ringkasan paket">
            <h2>{{ $package->name }}</h2>
            <strong class="price">{{ \App\Services\Labels::rupiah($package->price) }}</strong>
            @if($package->type === 'paid')
                <button class="button primary" type="button" data-add-package="{{ $package->id }}" data-quote="{{ route('checkout.quote') }}">Tambah ke keranjang</button>
                <a class="text-link" href="{{ route('checkout') }}">Buka keranjang <x-ilb-icon name="arrow-right" :size="16"/></a>
            @else
                <a class="button primary" href="{{ route('packages.apply', $package) }}">Ajukan paket</a>
            @endif
        </aside>
    </div>
</div></section>
@endsection
