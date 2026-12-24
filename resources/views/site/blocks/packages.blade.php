<section class="landing-section pricing-section" id="paket" x-data="{ filter: location.hash === '#pengajuan' ? 'free' : 'all' }"
    x-on:show-community.window="filter = 'free'" aria-labelledby="package-title">
    <div class="wrap">
        <header class="landing-heading pricing-heading launch-section-heading">
            <div>
                @if(request()->routeIs('packages'))
                    <h1 id="package-title">Paket Media <x-title-accent>Partner</x-title-accent></h1>
                @else
                    <h2 id="package-title">Paket Media Partner</h2>
                @endif
                @if($showCommunity)
                    <p>{{ $showPaid ? 'Ajukan publikasi gratis atau pilih paket berbayar sesuai kebutuhan event.' : 'Ajukan publikasi gratis untuk event kamu.' }}</p>
                @else
                    <p>Mulai dengan satu posting atau pilih paket untuk beberapa jadwal tayang.</p>
                @endif
            </div>
            <a class="button outline" href="{{ route('cart') }}"><x-ilb-icon name="shopping-bag" :size="17"/> Buka keranjang</a>
        </header>
        @php
            $plans = ($showCommunity) ? $packages->whereIn('type', ['free', 'collaboration']) : collect();
            if ($showPaid) {
                $plans = $plans->concat($paid);
            }
        @endphp
        @if($plans->isNotEmpty())
            @php($filterable = $plans->contains('type', 'paid') && $plans->contains(fn ($plan) => $plan->type !== 'paid'))
            @if($filterable)
                <div id="pengajuan">
                    <div class="plan-filters" role="group" aria-label="Jenis paket" x-cloak>
                        @foreach(['all' => 'Semua', 'free' => 'Gratis', 'paid' => 'Berbayar'] as $value => $label)
                            <button type="button" @click="filter = '{{ $value }}'" :aria-pressed="filter === '{{ $value }}'">{{ $label }}</button>
                        @endforeach
                    </div>
                </div>
            @endif
            <div class="landing-pricing" @if($showCommunity && !$filterable) id="pengajuan" @endif>
                @foreach($plans as $package)
                    @include('site.blocks.plan')
                @endforeach
            </div>
        @elseif($showCommunity)
            <p id="pengajuan">Pengajuan gratis belum dibuka.</p>
        @endif
        @if($showPaid && $paid->isEmpty())
            <div class="panel pricing-empty">
                <span class="landing-icon"><x-ilb-icon name="layers" :size="18"/></span>
                <div><h3>Paket berbayar belum tersedia</h3><a class="text-link" href="{{ route('contact') }}">Tanyakan jadwal publikasi</a></div>
            </div>
        @endif
        @if($plans->isNotEmpty())
            @php($adminChat = \App\Services\Labels::whatsapp($contact ?? \App\Services\Settings::get('contact')))
            <aside class="custom-plan" aria-labelledby="custom-plan-title">
                <span class="landing-icon"><x-ilb-icon name="layers" :size="20"/></span>
                <h3 id="custom-plan-title">Butuh paket custom sesuai kebutuhanmu selain paket media partner di atas?</h3>
                <a class="button primary" href="{{ $adminChat ?? route('contact') }}" @if($adminChat) target="_blank" rel="noopener noreferrer" @endif>
                    Hubungi admin <x-ilb-icon name="arrow-up-right" :size="16"/>
                </a>
            </aside>
        @endif
    </div>
</section>
