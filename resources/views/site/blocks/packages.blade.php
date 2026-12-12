<section class="landing-section pricing-section" id="paket" aria-labelledby="package-title">
    <div class="wrap">
        <header class="landing-heading pricing-heading launch-section-heading">
            <div>
                @if(request()->routeIs('packages'))
                    <h1 id="package-title">Paket publikasi</h1>
                @else
                    <h2 id="package-title">Paket Media Partner</h2>
                @endif
                @if($showCommunity ?? false)
                    <p>{{ $showPaid ? 'Ajukan publikasi gratis atau pilih paket berbayar sesuai kebutuhan event.' : 'Ajukan publikasi gratis untuk event kamu.' }}</p>
                @else
                    <p>Mulai dengan satu posting atau pilih paket untuk beberapa jadwal tayang.</p>
                @endif
            </div>
            <a class="button outline" href="{{ route('cart') }}"><x-ilb-icon name="shopping-bag" :size="17"/> Buka keranjang</a>
        </header>
        @php
            $plans = ($showCommunity ?? false) ? $packages->whereIn('type', ['free', 'collaboration']) : collect();
            if ($showPaid ?? true) {
                $plans = $plans->concat($paid);
            }
        @endphp
        @if($plans->isNotEmpty())
            <div class="landing-pricing" @if($showCommunity ?? false) id="pengajuan" @endif>
                @foreach($plans as $package)
                    @include('site.blocks.plan')
                @endforeach
            </div>
        @elseif($showCommunity ?? false)
            <p id="pengajuan">Pengajuan gratis belum dibuka.</p>
        @endif
        @if(($showPaid ?? true) && $paid->isEmpty())
            <div class="panel pricing-empty">
                <span class="landing-icon"><x-ilb-icon name="layers" :size="18"/></span>
                <div><h3>Paket berbayar belum tersedia</h3><a class="text-link" href="{{ route('contact') }}">Tanyakan jadwal publikasi</a></div>
            </div>
        @endif
    </div>
</section>
