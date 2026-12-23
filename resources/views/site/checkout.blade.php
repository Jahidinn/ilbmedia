@extends('site.layout')
@section('title','Pesan paket')
@section('main')
<section class="section workspace-section site-page checkout-page"><div class="wrap">
    <a href="{{ route('packages') }}" class="text-link">← Kembali ke paket</a>
    <header class="checkout-heading">
        <h1>Keranjang</h1>
        <ol class="checkout-steps" aria-label="Tahap pemesanan">
            <li aria-current="step">Pilih paket</li>
            <li>Isi data diri</li>
            <li>Pembayaran</li>
        </ol>
    </header>
    <form method="post" action="{{ route('checkout.place') }}" data-checkout data-quote="{{ route('checkout.quote') }}" class="checkout-grid">
        @csrf <input type="hidden" name="type" value="paid"> <input type="hidden" name="checkout_key" value="{{ $checkoutKey }}">
        <div>
            <div class="panel form" data-stage="1">
                <header>
                    <h2 tabindex="-1">Pilih paket</h2>
                    @if($packages->isNotEmpty())<p>Tambah paket atau sesuaikan jumlahnya di sini.</p>@endif
                </header>
                <button class="checkout-jump" type="button" data-review hidden>
                    Lihat ringkasan <strong></strong><x-ilb-icon name="chevron-down" :size="16"/>
                </button>
                <div class="checkout-picker">
                    @foreach($packages as $package)
                        <div class="checkout-option">
                            <div class="checkout-package">
                                <span class="page-mark"><x-ilb-icon :name="$package->publication_count > 1 ? 'layers' : 'newspaper'" :size="17"/></span>
                                <div>
                                    <strong>{{ $package->name }}</strong>
                                    <small>{{ $package->publication_count }} publikasi · Maks. {{ $package->max_posters }} gambar per konten</small>
                                </div>
                            </div>
                            <span class="checkout-price">{{ \App\Services\Labels::rupiah($package->price) }}</span>
                            <div class="quantity">
                                <button type="button" class="icon-button outline" data-delta="-1" aria-label="Kurangi {{ $package->name }}" hidden>−</button>
                                <output data-quantity="{{ $package->id }}" hidden>0</output>
                                <button type="button" class="button outline" data-delta="1" aria-label="Tambah {{ $package->name }}">Tambah</button>
                            </div>
                        </div>
                    @endforeach
                </div>
                @if($packages->isEmpty())<p>Belum ada paket berbayar yang tersedia.</p>@endif
                <a class="text-link" target="_self" href="{{ route('packages') }}#bandingkan">Bandingkan paket <x-ilb-icon name="arrow-right" :size="15"/></a>
            </div>
            <div class="panel form" data-stage="2" hidden>
                <header>
                    <h2 tabindex="-1">Data diri dan event</h2>
                    <p>Tautan untuk mengelola pesanan akan dikirim ke email ini.</p>
                </header>
                <div class="identity-grid">@include('site.identity-fields')</div>
                <div data-event-fields></div>
                <label class="check"><input name="terms" type="checkbox" value="1" required> Saya setuju data ini digunakan untuk memproses pesanan.</label>
            </div>
            <noscript><p>Aktifkan JavaScript untuk mengisi keranjang dan menghitung pesanan.</p></noscript>
        </div>
        <aside class="panel summary checkout-summary">
            <h2 tabindex="-1"><x-ilb-icon name="shopping-bag" :size="17"/> Ringkasan pesanan</h2>
            <div data-selected><p class="muted">Keranjang masih kosong.</p></div>
            <a class="button outline" data-empty-cart-link href="{{ route('packages') }}">Jelajahi paket</a>
            <div class="form receipt-voucher" data-cart-voucher hidden>
                <label>Kode voucher <small>(opsional)</small><input type="text" name="voucher" placeholder="Masukkan kode" maxlength="60"></label>
                <button type="button" class="button outline" data-voucher aria-label="Terapkan voucher">Terapkan</button>
            </div>
            <div class="form-feedback" data-quote-feedback aria-live="polite"></div>
            <dl data-cart-summary hidden>
                <div><dt>Publikasi</dt><dd data-total="publications">0</dd></div>
                <div><dt>Subtotal</dt><dd data-total="unit">Rp0</dd></div>
                <div data-optional hidden><dt>Potongan promo</dt><dd data-total="promo">Rp0</dd></div>
                <div data-optional hidden><dt>Potongan voucher</dt><dd data-total="voucher">Rp0</dd></div>
                <div data-optional hidden><dt>Pajak</dt><dd data-total="tax">Rp0</dd></div>
                <div data-optional hidden><dt>Biaya platform</dt><dd data-total="platform_fee">Rp0</dd></div>
                <div class="summary-total"><dt>Total</dt><dd data-total="total">Rp0</dd></div>
            </dl>
            <div class="checkout-actions">
                <div class="form-feedback" data-checkout-feedback aria-live="polite"></div>
                @if($packages->isNotEmpty())
                    <button type="button" class="button primary" data-next hidden>Lanjut isi data <x-ilb-icon name="arrow-right" :size="16"/></button>
                @endif
                <div data-payment-actions hidden>
                    <button type="submit" class="button primary">Lanjut ke pembayaran <x-ilb-icon name="arrow-right" :size="16"/></button>
                    <button type="button" class="button outline" data-prev>Kembali</button>
                </div>
                <a class="text-link" href="{{ route('help') }}">Panduan pemesanan <x-ilb-icon name="arrow-up-right" :size="15"/></a>
            </div>
        </aside>
    </form>
</div></section>
@endsection
