@extends('site.layout')
@section('title', isset($account) ? 'Masuk ke ILB Media' : 'Buka pesanan')
@section('main')
<section class="section site-page customer-page">
    <div class="wrap">
        <div class="panel access-confirmation">
            <span class="page-mark"><x-ilb-icon name="shield-check" :size="24"/></span>
            <h1>{{ isset($account) ? 'Masuk ke ILB Media' : 'Buka pesanan' }}</h1>
            <p>Gunakan tautan ini satu kali untuk membuka {{ isset($account) ? 'daftar pesanan' : 'pesanan' }} di perangkat ini.</p>
            <form action="{{ route(isset($account) ? 'customer.login' : 'order.access', $token) }}" method="post" class="form">
                @csrf
                <button class="button primary">{{ isset($account) ? 'Masuk' : 'Buka pesanan' }} <x-ilb-icon name="arrow-right" :size="16"/></button>
            </form>
            <a class="text-link" href="{{ route(isset($account) ? 'customer.account' : 'track') }}">Minta tautan baru</a>
        </div>
    </div>
</section>
@endsection
