@if($proof->isNotEmpty())
<section class="landing-section" aria-labelledby="landing-proof-title">
    <div class="wrap landing-split">
        <div class="landing-heading"><h2 id="landing-proof-title">Jangkauan publikasi</h2></div>
        <div class="landing-lined-list">
            @foreach($proof as $entry)
                <article><h3>{{ $entry->title }}</h3><p>{{ $entry->body }}</p></article>
            @endforeach
        </div>
    </div>
</section>
@endif
