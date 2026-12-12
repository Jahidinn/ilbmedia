@extends('site.layout')
@section('title', isset($account) ? 'Masuk ke ILB Media' : 'Buka pesanan')
@section('main')
<section class="section site-page"><div class="wrap access-layout">
    <div class="panel access-confirmation">
        <header class="access-heading">
            <span class="page-mark"><x-ilb-icon name="mail" :size="21"/></span>
            <h1>{{ isset($account) ? 'Masuk ke ILB Media' : 'Buka pesanan' }}</h1>
            <p>Gunakan tautan ini satu kali untuk membuka {{ isset($account) ? 'daftar pesanan' : 'pesanan' }} di perangkat ini.</p>
        </header>
        <form action="{{ route(isset($account) ? 'customer.login' : 'order.access', $token) }}" method="post" class="form">
            @csrf
            <button class="button primary">{{ isset($account) ? 'Masuk' : 'Buka pesanan' }} <x-ilb-icon name="arrow-right" :size="16"/></button>
        </form>
    </div>
    <a class="text-link" href="{{ route(isset($account) ? 'customer.account' : 'track') }}">Minta tautan baru</a>
</div></section>
@endsection
