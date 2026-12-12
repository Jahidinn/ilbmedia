<section class="landing-section pricing-section" id="paket" aria-labelledby="package-title">
    <div class="wrap">
        <header class="landing-heading pricing-heading launch-section-heading">
            <div>
                @if(request()->routeIs('packages'))
                    <h1 id="package-title">Paket publikasi</h1>
                @else
                    <h2 id="package-title">Pilih paket publikasi</h2>
                @endif
                <p>Mulai dengan satu posting atau pilih paket untuk beberapa jadwal tayang.</p>
            </div>
            <a class="button outline" href="{{ route('cart') }}"><x-ilb-icon name="shopping-bag" :size="17"/> Buka keranjang</a>
        </header>
        @if($paid->isEmpty())
            <div class="panel pricing-empty">
                <span class="landing-icon"><x-ilb-icon name="layers" :size="18"/></span>
                <div><h3>Paket berbayar belum tersedia</h3><a class="text-link" href="{{ route('contact') }}">Tanyakan jadwal publikasi</a></div>
            </div>
        @else
            <div class="landing-pricing">
                @foreach($paid as $package)
                    @php($preview = $previews[$package->id] ?? null)
                    <article @class(['landing-plan', 'landing-plan-featured' => $package->is_featured])>
                        <header class="landing-plan-header">
                            <div class="landing-plan-title">
                                <span class="landing-icon"><x-ilb-icon :name="$package->publication_count > 1 ? 'layers' : 'newspaper'" :size="18"/></span>
                                <h3><a href="{{ route('packages.show', $package) }}">{{ $package->name }}</a></h3>
                                @if($package->is_featured)<span class="plan-highlight">Unggulan</span>@endif
                            </div>
                            <div class="landing-price">
                                @if($preview)<s>{{ \App\Services\Labels::rupiah($package->price) }}</s>@endif
                                <strong>{{ \App\Services\Labels::rupiah($package->price - ($preview['promo'] ?? 0)) }}</strong><small> / paket</small>
                            </div>
                            @if($preview)
                                <p class="landing-plan-meta">{{ $preview['promotions'][0]['label'] ?: 'Harga promo' }}@if($preview['promotion']->expires_at) · s.d. {{ \App\Services\Labels::date($preview['promotion']->expires_at) }}@endif</p>
                                @if($preview['promotion']->banner)
                                    <img class="promo-image" src="{{ asset('storage/'.$preview['promotion']->banner) }}" loading="lazy" alt="{{ $preview['promotion']->label ?: 'Promo paket' }}">
                                @endif
                            @endif
                            @if($package->description)<p class="landing-plan-description">{{ $package->description }}</p>@endif
                        </header>
                        <ul class="landing-benefits" aria-label="Manfaat paket {{ $package->name }}">
                            <li><x-ilb-icon name="check" :size="15"/> {{ $package->publication_count }} posting Instagram</li>
                            <li><x-ilb-icon name="check" :size="15"/> Maks. {{ $package->max_posters }} poster</li>
                            @if($package->includes_insight)<li><x-ilb-icon name="check" :size="15"/> Screenshot insight</li>@endif
                            @foreach($package->benefits ?? [] as $benefit)<li><x-ilb-icon name="check" :size="15"/> {{ $benefit }}</li>@endforeach
                        </ul>
                        <footer class="landing-plan-action">
                            <button type="button" class="button {{ $package->is_featured ? 'primary' : 'outline' }}" data-add-package="{{ $package->id }}" data-quote="{{ route('checkout.quote') }}">
                                Tambah ke keranjang <x-ilb-icon name="arrow-right" :size="15"/>
                            </button>
                        </footer>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</section>
