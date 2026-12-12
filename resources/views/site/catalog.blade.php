@extends('site.layout')
@section('title','Paket publikasi')
@php($paid = $packages->where('type','paid'))
@section('main')
<div class="landing landing-catalog">
    <nav class="catalog-nav" aria-label="Bagian katalog">
        <div class="wrap">
            <a href="#paket">Paket berbayar</a>
            @if($packages->isNotEmpty())<a href="#bandingkan">Bandingkan paket</a>@endif
            <a href="#pengajuan">Pengajuan komunitas</a>
        </div>
    </nav>
    @include('site.blocks.packages')
    @include('site.blocks.compare')
    @include('site.blocks.community')
</div>
@endsection
