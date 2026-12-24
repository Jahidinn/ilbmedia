<section class="landing-section" aria-labelledby="landing-contact-title">
    <div class="wrap">
        <div class="landing-contact">
            <div><h2 id="landing-contact-title">Butuh bantuan memilih paket?</h2></div>
            @php($adminChat = \App\Services\Labels::whatsapp($contact))
            @if($adminChat)
                <a class="button primary" href="{{ $adminChat }}" target="_blank" rel="noopener noreferrer">Hubungi via WhatsApp <x-ilb-icon name="arrow-up-right" :size="17"/></a>
            @else
                <a class="button primary" href="{{ route('contact') }}">Hubungi ILB Media <x-ilb-icon name="arrow-up-right" :size="17"/></a>
            @endif
        </div>
    </div>
</section>
