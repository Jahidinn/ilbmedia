@php
    $isPaid = $package->type === 'paid';
    $preview = $isPaid ? ($previews[$package->id] ?? null) : null;
    $icon = match ($package->type) {
        'free' => 'instagram',
        'collaboration' => 'calendar-days',
        default => $package->publication_count > 1 ? 'layers' : 'newspaper',
    };
    $title = $package->type === 'collaboration' && $package->name === 'Kolaborasi'
        ? 'Kolaborasi Evenverse' : $package->name;
@endphp
<article @if($filterable) x-show="filter === 'all' || filter === '{{ $isPaid ? 'paid' : 'free' }}'" @endif
    @class(['landing-plan', $isPaid ? 'plan-paid' : 'plan-free', 'landing-plan-featured' => $package->is_featured])>
    <header class="landing-plan-header">
        <div class="landing-plan-title">
            <span class="landing-icon"><x-ilb-icon :name="$icon" :size="18"/></span>
            <div>
                <span class="plan-type">{{ $isPaid ? 'Paid Promote' : 'Media Partner Free' }}</span>
                <h3><a href="{{ route('packages.show', $package) }}">{{ $title }}</a></h3>
            </div>
            @if($package->is_featured)<span class="plan-highlight">Unggulan</span>@endif
        </div>
        <div class="landing-price">
            @if($preview)<s>{{ \App\Services\Labels::rupiah($package->price) }}</s>@endif
            @if($isPaid)
                <strong>{{ \App\Services\Labels::rupiah($package->price - ($preview['promo'] ?? 0)) }}</strong><small> / paket</small>
            @else
                <strong>Gratis</strong>
            @endif
        </div>
        @if($preview)
            <p class="landing-plan-meta">{{ $preview['promotions'][0]['label'] ?: 'Harga promo' }}@if($preview['promotion']->expires_at) · s.d. {{ \App\Services\Labels::date($preview['promotion']->expires_at) }}@endif</p>
            @if($preview['promotion']->banner)
                <img class="promo-image" src="{{ asset('storage/'.$preview['promotion']->banner) }}" loading="lazy" alt="{{ $preview['promotion']->label ?: 'Promo paket' }}">
            @endif
        @endif
        @if($package->description)
            <p class="landing-plan-description">{{ $package->description }}</p>
        @endif
    </header>
    <ul class="landing-benefits" aria-label="Manfaat paket {{ $package->name }}">
        <li><x-ilb-icon name="check" :size="15"/> {{ $package->publication_count }} posting Instagram</li>
        <li><x-ilb-icon name="check" :size="15"/> Maks. {{ $package->max_posters }} gambar per konten</li>
        @if(!$isPaid && !$package->description)
            <li><x-ilb-icon name="check" :size="15"/> {{ $package->type === 'free' ? 'Khusus pengikut Instagram ILB Media' : 'Sertakan tautan event Evenverse' }}</li>
        @endif
        @if($package->includes_insight)<li><x-ilb-icon name="check" :size="15"/> Screenshot insight</li>@endif
        @foreach($package->benefits ?? [] as $benefit)<li><x-ilb-icon name="check" :size="15"/> {{ $benefit }}</li>@endforeach
    </ul>
    <footer class="landing-plan-action">
        @if($isPaid)
            <button type="button" class="button {{ $package->is_featured ? 'primary' : 'outline' }}" data-add-package="{{ $package->id }}" data-quote="{{ route('checkout.quote') }}">
                Tambah ke keranjang <x-ilb-icon name="arrow-right" :size="15"/>
            </button>
        @else
            <a class="button outline" href="{{ route('packages.apply', $package) }}">
                Ajukan {{ $package->name }} <x-ilb-icon name="arrow-right" :size="15"/>
            </a>
        @endif
    </footer>
</article>
