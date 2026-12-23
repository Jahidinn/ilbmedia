@extends('site.layout')
@section('title', 'Ajukan '.$package->name)
@section('main')
@php
    $free = $package->type === 'free';
    $title = match ([$package->type, $package->name]) {
        ['free', 'Free'] => 'Media Partner Free',
        ['collaboration', 'Kolaborasi'] => 'Kolaborasi Evenverse',
        default => $package->name,
    };
@endphp
<section class="section workspace-section site-page application-page">
    <div class="wrap">
        <a href="{{ route('packages') }}" class="text-link">← Kembali ke paket</a>
        <header class="checkout-heading">
            <h1>Ajukan {{ $title }}</h1>
            <ol class="checkout-steps" aria-label="Tahap pengajuan">
                <li aria-current="step">Isi formulir</li>
                <li>Verifikasi</li>
                <li>Kirim materi</li>
            </ol>
        </header>
        <div class="application-layout">
            <aside class="panel application-summary" aria-label="Ringkasan paket">
                <div class="application-package">
                    <span class="page-mark"><x-ilb-icon :name="$free ? 'instagram' : 'calendar-days'" :size="22"/></span>
                    <h2>{{ $title }}</h2>
                    <strong>Gratis</strong>
                </div>
                <ul class="feature-list">
                    <li><x-ilb-icon name="layers" :size="17"/> {{ $package->publication_count }} publikasi Instagram</li>
                    <li><x-ilb-icon name="image" :size="17"/> Maks. {{ $package->max_posters }} gambar per konten</li>
                    @if($package->includes_insight)
                        <li><x-ilb-icon name="chart-no-axes-combined" :size="17"/> Screenshot insight</li>
                    @endif
                    @foreach($package->benefits ?? [] as $benefit)
                        <li><x-ilb-icon name="check" :size="17"/> {{ $benefit }}</li>
                    @endforeach
                </ul>
                @if($package->requirements)
                    <h3>Persyaratan</h3>
                    <ul class="feature-list">
                        @foreach($package->requirements as $requirement)
                            <li><x-ilb-icon name="check" :size="17"/> {{ $requirement }}</li>
                        @endforeach
                    </ul>
                @endif
                <a class="button outline" href="{{ $free ? 'https://www.instagram.com/info.lomba.beasiswa/' : 'https://evenverse.id/' }}" target="_blank" rel="noopener noreferrer">
                    {{ $free ? 'Buka Instagram ILB Media' : 'Buka Evenverse' }} <x-ilb-icon name="arrow-up-right" :size="16"/>
                </a>
            </aside>
            <form data-application action="{{ route('checkout.place') }}" method="post" class="panel application-form">
                @csrf
                <input type="hidden" name="checkout_key" value="{{ $checkoutKey }}">
                <input type="hidden" name="type" value="{{ $package->type }}">
                <input type="hidden" name="package_id" value="{{ $package->id }}">
                <fieldset>
                    <legend>Data kontak</legend>
                    <p>Tautan untuk memantau pengajuan akan dikirim ke email ini.</p>
                    <div class="identity-grid">@include('site.identity-fields')</div>
                </fieldset>
                <fieldset>
                    <legend>Detail event</legend>
                    <div class="application-event">
                        <label>Nama event<input name="event_name" value="{{ old('event_name') }}" required maxlength="160"></label>
                        <label>Tanggal event <small>(opsional)</small><input name="event_date" type="date" value="{{ old('event_date') }}"></label>
                        <label>Catatan event <small>(opsional)</small><textarea name="event_notes" rows="2" maxlength="1200">{{ old('event_notes') }}</textarea></label>
                    </div>
                </fieldset>
                <fieldset>
                    @if($free)
                        <legend>Verifikasi Instagram</legend>
                        <p>Gunakan akun yang mengikuti Instagram ILB Media.</p>
                        <label>Nama pengguna Instagram<input name="instagram_username" value="{{ old('instagram_username') }}" placeholder="@panitia.event" autocapitalize="none" spellcheck="false" required maxlength="31"></label>
                        <label>Tautan profil Instagram<input name="instagram_url" type="url" value="{{ old('instagram_url') }}" placeholder="https://instagram.com/panitia.event/" required maxlength="250"></label>
                        <label class="check"><input name="follow_confirmed" type="checkbox" value="1" required @checked(old('follow_confirmed'))> Saya mengikuti akun @info.lomba.beasiswa.</label>
                    @else
                        <legend>Verifikasi Evenverse</legend>
                        <p>Salin tautan halaman event yang sudah terbit di evenverse.id.</p>
                        <label>Tautan event Evenverse<input name="evenverse_url" type="url" value="{{ old('evenverse_url') }}" placeholder="https://evenverse.id/…" required maxlength="250"></label>
                    @endif
                </fieldset>
                <div class="application-submit">
                    <p><x-ilb-icon name="clock" :size="18"/> Kamu bisa mengirim poster dan caption setelah admin menyetujui pengajuan.</p>
                    <label class="check"><input name="terms" type="checkbox" value="1" required @checked(old('terms'))> Saya setuju data ini digunakan untuk memproses pengajuan.</label>
                    <div class="form-feedback" role="status"></div>
                    <button type="submit" class="button primary">Kirim pengajuan <x-ilb-icon name="arrow-right" :size="17"/></button>
                </div>
            </form>
        </div>
    </div>
</section>
@endsection
