@extends('site.layout')
@section('title','Panduan')
@section('main')
<section class="section site-page"><div class="wrap">
    <header class="help-masthead">
        <h1>Panduan publikasi</h1>
        <form action="{{ route('help') }}" class="search-box" data-help-search>
            <label class="sr-only" for="help-search">Cari panduan</label>
            <input type="search" id="help-search" name="q" value="{{ $query }}" maxlength="120" placeholder="Cari pembayaran, poster, atau jadwal">
            <button class="button primary" aria-label="Cari"><x-ilb-icon name="search"/></button>
        </form>
        <div class="form-feedback" aria-live="polite"></div>
    </header>
    <div id="help-results" aria-live="polite">@include('site.help-results')</div>
</div></section>
@endsection
