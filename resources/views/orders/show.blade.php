@extends('site.layout')
@section('title',$order->code)
@section('main')
<section class="section workspace-section site-page order-page"><div class="wrap" data-order-portal data-fragment-url="{{ route('orders.show',$order) }}">
    @include('orders.portal')
</div></section>
@endsection
