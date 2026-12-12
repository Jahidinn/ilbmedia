@extends('site.layout')
@section('title', 'Kontak')
@section('main')
@php($contact = \App\Services\Settings::get('contact'))
<section class="section site-page"><div class="wrap detail-layout">
    <div class="detail-content">
        <span class="page-mark"><x-ilb-icon name="mail" :size="21"/></span>
        <h1>Hubungi ILB Media</h1>
        <p>{{ $contact['name'] ?? 'Tanyakan layanan media partner atau kebutuhan publikasi event kamu.' }}</p>
    </div>
    <div class="panel contact-directory">
        <h2>Saluran kontak</h2>
        @if(!empty($contact['hours']))<p>Jam operasional {{ $contact['hours'] }}</p>@endif
        <x-contact-links :contact="$contact"/>
    </div>
</div></section>
@endsection
