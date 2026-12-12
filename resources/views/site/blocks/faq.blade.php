@if($faqs->isNotEmpty())
<section class="landing-section faq-section" aria-labelledby="landing-faq-title">
    <div class="wrap faq-layout">
        <div class="landing-heading faq-intro">
            <h2 id="landing-faq-title">Pertanyaan umum</h2>
            <a href="{{ route('help') }}" class="text-link">Buka pusat bantuan <x-ilb-icon name="arrow-up-right" :size="16"/></a>
        </div>
        <div class="landing-faq">
            @foreach($faqs as $question)
                <details name="landing-faq">
                    <summary>{{ $question->title }} <x-ilb-icon name="chevron-down" :size="18"/></summary>
                    <p>{{ $question->body }}</p>
                </details>
            @endforeach
        </div>
    </div>
</section>
@endif
