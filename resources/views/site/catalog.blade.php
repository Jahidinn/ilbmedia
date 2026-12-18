@extends('site.layout')
@section('title','Paket publikasi')
@php($paid = $packages->where('type','paid'))
@section('main')
<div class="landing landing-catalog">
    @include('site.blocks.packages', ['showCommunity' => true, 'showPaid' => true])
    @include('site.blocks.compare')
</div>
@endsection
