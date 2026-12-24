@extends('site.layout')
@section('title', 'Publikasi saya')
@section('main')
@if(!$customer)
    @include('site.blocks.customer-access', ['single' => false])
@else
    <section class="section workspace-section site-page customer-page account-page">
        <div class="wrap account-layout">
            <header class="account-heading">
                <div>
                    <h1>Publikasi <x-title-accent>saya</x-title-accent></h1>
                    <p><x-ilb-icon name="mail" :size="16"/> <bdi>{{ $customer->email }}</bdi></p>
                </div>
                <form method="post" action="{{ route('customer.logout') }}">
                    @csrf
                    <button class="button outline" type="submit">Keluar</button>
                </form>
            </header>
            <div class="account-toolbar">
                <h2>Riwayat pesanan <span>{{ $orders->total() }}</span></h2>
                @if($orders->isNotEmpty())
                    <a class="button primary" href="{{ route('packages') }}">Pesan paket <x-ilb-icon name="arrow-right" :size="16"/></a>
                @endif
            </div>
            <div class="account-orders">
                @forelse($orders as $order)
                    <article class="panel account-order">
                        <div class="account-reference">
                            <h3><bdi>{{ $order->code }}</bdi></h3>
                            <time datetime="{{ $order->created_at->toAtomString() }}">{{ \App\Services\Labels::date($order->created_at) }}</time>
                        </div>
                        <span class="item-status" data-status="{{ $order->status }}">{{ \App\Services\Labels::status($order->status) }}</span>
                        <a class="button outline" href="{{ route('orders.show', $order) }}" aria-label="Buka pesanan {{ $order->code }}">
                            Buka pesanan <x-ilb-icon name="arrow-right" :size="16"/>
                        </a>
                        <x-publication-track :status="$order->status" :paid="$order->type === 'paid'"/>
                    </article>
                @empty
                    <div class="panel account-empty">
                        <span class="page-mark"><x-ilb-icon name="shopping-bag" :size="22"/></span>
                        <p>Belum ada pesanan.</p>
                        <a class="button primary" href="{{ route('packages') }}">Pilih paket</a>
                    </div>
                @endforelse
            </div>
            {{ $orders->links() }}
        </div>
    </section>
@endif
@endsection
