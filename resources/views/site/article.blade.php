@extends('site.layout')
@section('title', $article->title)
@section('main')
<section class="section site-page"><div class="wrap">
    @if($article->kind === 'help')<a class="text-link" href="{{ route('help') }}">← Pusat bantuan</a>@endif
    <div @class(['reading-layout', 'reading-split' => $related->isNotEmpty()])>
        <article class="reading-content">
            <h1>{{ $article->title }}</h1>
            @if($article->image)<img class="article-img" src="{{ asset('storage/'.$article->image) }}" loading="lazy" alt="Tangkapan layar untuk {{ $article->title }}">@endif
            <p class="preline">{{ $article->body }}</p>
            @if($article->url)<a class="text-link" href="{{ $article->url }}">Buka referensi <x-ilb-icon name="arrow-up-right" :size="16"/></a>@endif
        </article>
        @if($related->isNotEmpty())
            <aside class="detail-group related-guide">
                <h2>Artikel terkait</h2>
                <ul>@foreach($related as $entry)<li><a class="text-link" href="{{ route('help.show', $entry->slug) }}">{{ $entry->title }}</a></li>@endforeach</ul>
            </aside>
        @endif
    </div>
</div></section>
@endsection
