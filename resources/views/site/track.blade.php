@extends('site.layout')
@section('title', 'Cek status publikasi')
@section('main')
<section class="section workspace-section site-page"><div class="wrap access-layout">
    <header class="access-heading">
        <span class="page-mark"><x-ilb-icon name="clipboard-list" :size="21"/></span>
        <h1>Cek status publikasi</h1>
        <p>Masukkan kode dan email pesanan. Kami akan mengirim tautan akses.</p>
    </header>
    <form class="panel form" action="{{ route('track.send') }}" method="post" data-async>
        @csrf
        <label>Kode pesanan<input name="code" value="{{ old('code') }}" placeholder="ILB-2026-000001" required maxlength="40"></label>
        <label>Email<input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required></label>
        <div class="form-feedback" aria-live="polite"></div>
        <button class="button primary">Kirim tautan akses <x-ilb-icon name="arrow-right" :size="16"/></button>
    </form>
    <a class="text-link" href="{{ route('customer.account') }}">Masuk untuk melihat semua pesanan</a>
</div></section>
@endsection
