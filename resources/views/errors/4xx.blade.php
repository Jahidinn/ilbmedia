@extends('site.layout')
@section('title', 'Halaman tidak tersedia')
@section('main')
<section class="section"><div class="wrap narrow">
    <h1>Halaman belum dapat dibuka</h1>
    <p>{{ match($exception->getStatusCode()) { 403=>'Akses tidak tersedia untuk tindakan ini.', 404=>'Alamat tidak ditemukan atau memerlukan tautan akses.', 409=>'Data sudah berubah. Buka ulang pesanan atau hubungi admin.', 410=>'Tautan akses telah kedaluwarsa atau dicabut.', 419=>'Sesi kamu berakhir. Buka ulang halaman untuk melanjutkan.', 422=>'Periksa isian dan coba kembali.', 429=>'Terlalu banyak percobaan. Tunggu sebentar dan coba kembali.', default=>'Periksa alamat atau buka halaman sebelumnya.' } }}</p>
    <div class="actions"><a class="button primary" href="{{ route('track') }}">Cek status publikasi</a><a class="button outline" href="{{ \App\Services\Labels::adminContactUrl() }}" target="_blank" rel="noopener noreferrer">Hubungi admin</a></div>
</div></section>
@endsection
