@extends('site.layout')
@section('title','Ajukan '.$package->name)
@section('main')
<section class="section workspace-section site-page"><div class="wrap information-layout application-layout">
    <div class="information-intro">
        <span class="page-mark"><x-ilb-icon name="clipboard-list" :size="21"/></span><h1>Ajukan {{ $package->name }}</h1>
        <p>Admin akan memeriksa pengajuan sebelum kamu dapat mengirim poster dan caption.</p>
        @if($package->requirements)<h2>Persyaratan</h2><ul class="feature-list">@foreach($package->requirements as $requirement)<li><x-ilb-icon name="check"/> {{ $requirement }}</li>@endforeach</ul>@endif
    </div>
    <form data-application action="{{ route('checkout.place') }}" method="post" class="panel form">
        @csrf
        <input type="hidden" name="checkout_key" value="{{ $checkoutKey }}"><input type="hidden" name="type" value="{{ $package->type }}"><input type="hidden" name="package_id" value="{{ $package->id }}">
        <div class="identity-grid">@include('site.identity-fields')</div>
        <label>Nama event<input name="event_name" value="{{ old('event_name') }}" required maxlength="160"></label>
        <label>Tanggal event <small>(opsional)</small><input name="event_date" type="date" value="{{ old('event_date') }}"></label>
        <label>Catatan event <small>(opsional)</small><textarea name="event_notes" maxlength="1200">{{ old('event_notes') }}</textarea></label>
        @if($package->type === 'free')
            <label>Nama pengguna Instagram<input name="instagram_username" value="{{ old('instagram_username') }}" required maxlength="31"></label>
            <label>Tautan profil Instagram<input name="instagram_url" type="url" value="{{ old('instagram_url') }}" required></label>
            <label class="check"><input name="follow_confirmed" type="checkbox" value="1" required @checked(old('follow_confirmed'))> Saya mengikuti akun @info.lomba.beasiswa.</label>
        @else
            <label>Tautan event Evenverse<input name="evenverse_url" type="url" value="{{ old('evenverse_url') }}" required></label>
        @endif
        <label class="check"><input name="terms" type="checkbox" value="1" required @checked(old('terms'))> Saya setuju data ini digunakan untuk memproses pengajuan.</label>
        <div class="form-feedback" role="status"></div>
        <button class="button primary">Kirim pengajuan <x-ilb-icon name="arrow-right" :size="17"/></button>
    </form>
</div></section>
@endsection
