@php($hasShowcase = in_array('showcase', $blocks, true) && $showcases->isNotEmpty())
<section @class(['landing-section', 'landing-social' => !$hasShowcase]) id="contoh-posting" aria-labelledby="home-instagram-title">
    <div class="wrap">
        <div class="publication-source">
            <span class="landing-icon"><x-ilb-icon name="instagram" :size="20"/></span>
            <div><h2 id="home-instagram-title">Lihat publikasi terbaru</h2><p>{{ '@'.$instagramHandle }}</p></div>
            <a class="button primary" href="{{ $instagramUrl }}" rel="noopener noreferrer" target="_blank">
                Follow di Instagram <x-ilb-icon name="arrow-up-right" :size="16"/>
            </a>
        </div>
        @if($hasShowcase)
            <div class="landing-showcase">
                @foreach($showcases->take(3) as $entry)
                    <article @class(['showcase-lead' => $loop->first])>
                        @if($entry->image)
                            <div class="landing-showcase-image"><img src="{{ asset('storage/'.$entry->image) }}" alt="Poster {{ $entry->title }}" loading="lazy"></div>
                        @endif
                        <div class="showcase-copy">
                            <h3>
                                @if($entry->url)<a href="{{ $entry->url }}" rel="noopener noreferrer" target="_blank">{{ $entry->title }} <x-ilb-icon name="arrow-up-right" :size="14"/></a>
                                @else{{ $entry->title }}@endif
                            </h3>
                            @if($entry->body)<p>{{ $entry->body }}</p>@endif
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</section>
