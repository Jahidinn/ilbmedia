@extends('site.layout')
@section('title', 'Cek status publikasi')
@section('main')
<section class="section workspace-section site-page"><div class="wrap access-layout">
    <header class="access-heading">
        <span class="page-mark"><x-ilb-icon name="clipboard-list" :size="21"/></span>
        <h1>Cek status publikasi</h1>
        <p>Masukkan ID transaksi dan email saat pemesanan. Buka tautan sekali pakai yang kami kirim ke email tersebut.</p>
    </header>
    <form class="panel form" action="{{ route('track.send') }}" method="post" data-async>
        @csrf
        <label>ID transaksi<input name="code" value="{{ old('code') }}" placeholder="ILB-A7K2M9X4QP" required maxlength="40"></label>
        <label>Email<input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required></label>
        <div class="form-feedback" aria-live="polite"></div>
        <button class="button primary">Kirim tautan akses <x-ilb-icon name="arrow-right" :size="16"/></button>
    </form>
    <a class="text-link" href="{{ route('customer.account') }}">Masuk untuk melihat semua pesanan</a>
</div></section>
@endsection
