@extends('site.layout')
@section('title','Pesan paket')
@section('main')
<section class="section workspace-section site-page"><div class="wrap">
    <a href="{{ route('packages') }}" class="text-link">← Kembali ke paket</a>
    <header class="checkout-heading"><h1>Pesan paket</h1>
    <ol class="checkout-steps" aria-label="Tahap pemesanan"><li aria-current="step">Pilih paket</li><li>Isi data diri</li><li>Pembayaran</li></ol></header>
    <form method="post" action="{{ route('checkout.place') }}" data-checkout data-quote="{{ route('checkout.quote') }}" class="checkout-grid">
        @csrf <input type="hidden" name="type" value="paid"> <input type="hidden" name="checkout_key" value="{{ $checkoutKey }}">
        <div>
            <div class="panel form" data-stage="1">
                <h2>Pilih paket</h2>
                <div class="checkout-picker">
                    @foreach($packages as $package)
                        <div class="checkout-option">
                            <div class="checkout-package">
                                <span class="page-mark"><x-ilb-icon :name="$package->publication_count > 1 ? 'layers' : 'newspaper'" :size="17"/></span>
                                <div><strong>{{ $package->name }}</strong><small>{{ \App\Services\Labels::rupiah($package->price) }} · {{ $package->publication_count }} publikasi</small></div>
                            </div>
                            <div class="quantity">
                                <button type="button" class="icon-button outline" data-delta="-1" aria-label="Kurangi {{ $package->name }}" hidden>−</button>
                                <output data-quantity="{{ $package->id }}" hidden>0</output>
                                <button type="button" class="button outline" data-delta="1" aria-label="Tambah {{ $package->name }}">Tambah</button>
                            </div>
                        </div>
                    @endforeach
                </div>
                @if($packages->isEmpty())<p>Belum ada paket berbayar yang tersedia.</p>@else
                    <button type="button" class="button primary" data-next>Lanjut isi data <x-ilb-icon name="arrow-right" :size="16"/></button>
                @endif
            </div>
            <div class="panel form" data-stage="2" hidden>
                <h2>Data diri dan event</h2>
                <div class="identity-grid">@include('site.identity-fields')</div>
                <div data-event-fields></div>
                <label class="check"><input name="terms" type="checkbox" value="1" required> Saya setuju data ini digunakan untuk memproses pesanan.</label>
                <div class="actions"><button type="button" class="button outline" data-prev>Kembali</button><button type="submit" class="button primary">Lanjut ke pembayaran <x-ilb-icon name="arrow-right" :size="16"/></button></div>
            </div>
            <div class="form-feedback" aria-live="polite"></div>
            <noscript><p>Aktifkan JavaScript untuk mengisi keranjang dan menghitung pesanan.</p></noscript>
        </div>
        <aside class="panel summary checkout-summary">
            <h2><x-ilb-icon name="shopping-bag" :size="17"/> Ringkasan pesanan</h2>
            <div data-selected><p class="muted">Keranjang masih kosong.</p></div>
            <a class="button outline" data-empty-cart-link href="{{ route('packages') }}">Jelajahi paket</a>
            <div class="form receipt-voucher" data-cart-voucher hidden>
                <label>Kode voucher <small>(opsional)</small><input type="text" name="voucher" maxlength="60"></label>
                <button type="button" class="button outline" data-voucher>Terapkan voucher</button>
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
            <a class="text-link" href="{{ route('help') }}">Panduan pemesanan</a>
        </aside>
    </form>
</div></section>
@endsection
