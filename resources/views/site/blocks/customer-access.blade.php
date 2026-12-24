<section class="section site-page customer-page">
    <div class="wrap access-layout">
        <div class="access-card">
            <header class="access-heading">
                <span class="page-mark"><x-ilb-icon :name="$single ? 'clipboard-list' : 'layers'" :size="24"/></span>
                <h1>{{ $single ? 'Cek status' : 'Publikasi' }} <x-title-accent>{{ $single ? 'publikasi' : 'saya' }}</x-title-accent></h1>
                <p>{{ $single
                    ? 'Pantau pembayaran, jadwal tayang, dan hasil publikasi untuk satu pesanan.'
                    : 'Lihat semua pesanan yang terhubung ke emailmu dan lanjutkan pengelolaan materi publikasi.' }}</p>
            </header>
            <div class="access-body">
                <h2>{{ $single ? 'Cari pesanan' : 'Masuk dengan email' }}</h2>
                <p>{{ $single ? 'Gunakan ID transaksi dan email saat pemesanan.' : 'Masukkan email yang kamu gunakan saat memesan.' }}</p>
                <form class="form" action="{{ route($single ? 'track.send' : 'customer.send') }}" method="post" @if($single) data-async @endif>
                    @csrf
                    @if($single)
                        <label>ID transaksi
                            <input name="code" value="{{ old('code') }}" placeholder="ILB-A7K2M9X4QP" required maxlength="40" autocapitalize="characters" spellcheck="false">
                        </label>
                    @endif
                    <label>Email
                        <input type="email" name="email" value="{{ old('email') }}" autocomplete="email" placeholder="nama@contoh.com" maxlength="190" required>
                    </label>
                    <div class="access-note">
                        <x-ilb-icon name="mail" :size="18"/>
                        <span>Kami akan mengirim tautan sekali pakai ke emailmu. Tautan berlaku {{ config('ilb.access_minutes') }} menit.</span>
                    </div>
                    @if($single)<div class="form-feedback" aria-live="polite"></div>@endif
                    <button class="button primary" type="submit">
                        {{ $single ? 'Kirim tautan akses' : 'Kirim tautan masuk' }} <x-ilb-icon name="arrow-right" :size="16"/>
                    </button>
                </form>
                <a class="text-link" href="{{ route($single ? 'customer.account' : 'track') }}">
                    {{ $single ? 'Lihat semua pesanan dengan email' : 'Cek satu pesanan dengan ID transaksi' }}
                </a>
            </div>
        </div>
    </div>
</section>
