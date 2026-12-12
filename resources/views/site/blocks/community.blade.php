<section class="landing-section community-section" id="pengajuan" aria-labelledby="landing-community-title">
    <div class="wrap">
        <header class="landing-heading launch-section-heading"><h2 id="landing-community-title">Publikasi komunitas</h2></header>
        <div class="community-grid">
            @foreach(['free' => 'Free', 'collaboration' => 'Kolaborasi Evenverse'] as $type => $title)
                <article class="community-card">
                    <span class="landing-icon"><x-ilb-icon :name="$type === 'free' ? 'instagram' : 'calendar-days'" :size="20"/></span>
                    <div>
                        <h3>{{ $title }}</h3>
                        <p>{{ $type === 'free' ? 'Untuk pengikut Instagram ILB Media. Pengajuan akan diperiksa admin.' : 'Kelola event dan penjualan tiket di Evenverse, lalu sertakan tautan event saat mengajukan kolaborasi.' }}</p>
                        @forelse($packages->where('type', $type) as $option)
                            <a class="button primary" href="{{ route('packages.apply', $option) }}">Ajukan {{ $option->name }} <x-ilb-icon name="arrow-right" :size="16"/></a>
                        @empty
                            <p class="community-closed">Pengajuan belum dibuka.</p>
                        @endforelse
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
