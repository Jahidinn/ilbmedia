@extends('site.layout')
@section('title', 'Publikasi saya')
@section('main')
<section class="section workspace-section site-page"><div @class(['wrap', 'account-layout' => $customer, 'access-layout' => !$customer])>
    <div @class(['access-heading' => !$customer, 'account-heading' => $customer])>
        @unless($customer)<span class="page-mark"><x-ilb-icon name="mail" :size="21"/></span>@endunless
        <h1>Publikasi saya</h1>
        @if($customer)
            <p>{{ $customer->email }}</p>
            <form method="post" action="{{ route('customer.logout') }}">
                @csrf
                <button class="button outline" type="submit">Keluar</button>
            </form>
        @else
            <p>Masuk dengan tautan email untuk melihat semua pesanan yang memakai alamat email tersebut.</p>
            <a class="text-link" href="{{ route('track') }}">Cek satu pesanan dengan ID transaksi</a>
        @endif
    </div>
    @if($customer)
        <div class="panel">
            <h2>Riwayat pesanan</h2>
            @forelse($orders as $order)
                <div class="checkout-option">
                    <div>
                        <strong>{{ $order->code }}</strong>
                        <small>{{ \App\Services\Labels::status($order->status) }} · {{ \App\Services\Labels::date($order->created_at) }}</small>
                    </div>
                    <a class="button outline" href="{{ route('orders.show', $order) }}" aria-label="Buka pesanan {{ $order->code }}">Buka</a>
                </div>
            @empty
                <p>Belum ada pesanan.</p><a class="button primary" href="{{ route('packages') }}">Pilih paket</a>
            @endforelse
            {{ $orders->links() }}
        </div>
    @else
        <form class="panel form" action="{{ route('customer.send') }}" method="post">
            @csrf
            <label>Email<input type="email" name="email" value="{{ old('email') }}" autocomplete="email" maxlength="190" required></label>
            <button class="button primary" type="submit">Kirim tautan masuk</button>
        </form>
    @endif
</div></section>
@endsection
