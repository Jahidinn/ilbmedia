@props(['contact', 'code' => null, 'event' => null])
@php($whatsapp = \App\Services\Labels::whatsapp($contact, $code, $event))
<div class="actions">
    @if($whatsapp)<a class="button primary" href="{{ $whatsapp }}" target="_blank" rel="noopener">Hubungi via WhatsApp <x-ilb-icon name="arrow-up-right" :size="16"/></a>@endif
    @if(($contact['active'] ?? true) && filter_var($contact['email'] ?? '', FILTER_VALIDATE_EMAIL))<a class="button outline" href="mailto:{{ $contact['email'] }}"><x-ilb-icon name="mail" :size="16"/> Kirim email</a>@endif
    <a class="button outline" href="https://www.instagram.com/{{ rawurlencode(ltrim($contact['instagram'] ?? 'info.lomba.beasiswa','@')) }}/" target="_blank" rel="noopener"><x-ilb-icon name="instagram" :size="16"/> Instagram</a>
</div>
