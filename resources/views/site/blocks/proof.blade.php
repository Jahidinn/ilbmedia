<section class="landing-section instagram-reach" aria-labelledby="reach-title">
    <div class="wrap">
        <header class="landing-heading">
            <a href="{{ $instagramUrl }}" class="reach-account" target="_blank" rel="noopener noreferrer">
                <x-ilb-icon name="instagram" :size="16"/> {{ '@'.$instagramHandle }}
            </a>
            <h2 id="reach-title">Jangkau lebih banyak calon peserta</h2>
        </header>
        <dl class="reach-stats">
            <div><dt>Pengikut Instagram</dt><dd>{{ $landing['followers'] }}</dd></div>
            <div><dt>Kunjungan profil dalam 30 hari terakhir</dt><dd>{{ $landing['visits'] }}</dd></div>
            <div><dt>Penonton dalam 30 hari terakhir</dt><dd>{{ $landing['viewers'] }}</dd></div>
        </dl>
        @if($proof->isNotEmpty())
            <div class="landing-lined-list">
                @foreach($proof as $entry)
                    <article><h3>{{ $entry->title }}</h3><p>{{ $entry->body }}</p></article>
                @endforeach
            </div>
        @endif
    </div>
</section>
