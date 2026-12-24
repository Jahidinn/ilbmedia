@if($order->invoice && $order->type === 'paid')
    <div class="panel order-pay" @if($pending) data-channels="{{ implode(',', $channels) }}" data-payment-status="{{ route('orders.status',$order) }}" data-payment-initial="{{ $order->payment_status }}" data-attempt-initial="{{ $attempt?->status }}" data-payment-ready="{{ $attempt?->status === 'pending' && !empty($attempt->actions) ? '1' : '0' }}" @endif>
        <div class="payment-overview">
            <p class="eyebrow">Pembayaran</p>
            @if(!$pending || !$channels || in_array($attempt?->status, ['pending','creating','unknown','failed_payment','late_paid_review'],true))
                <h2>{{ $labels::rupiah($order->totals['total']) }}</h2>
                @if(!empty($order->totals['platform_fee']) || !empty($order->totals['payment_fee']))
                    <small>Termasuk biaya platform {{ $labels::rupiah($order->totals['platform_fee'] ?? 0) }} dan pembayaran {{ $labels::rupiah($order->totals['payment_fee'] ?? 0) }}</small>
                @endif
            @endif
            <p class="payment-state">{{ $labels::status($order->payment_status) }}</p>
            <p class="form-feedback" aria-live="polite" data-payment-feedback></p>
        </div>
        @if($pending)
            @php($methods = \App\Services\MidtransMethod::LABELS)
            @if($attempt?->status === 'pending')
                @php($instructions = collect($attempt->actions ?? [])->keyBy('descriptor'))
                @php($expiresAt = $attempt->settlement_details['expires_at'] ?? null)
                @if($expiresAt)
                    <div class="payment-deadline" data-deadline="{{ $expiresAt }}" data-server-time="{{ now()->timestamp }}">
                        <x-ilb-icon name="clock" :size="19"/>
                        <div><strong>Bayar sebelum</strong>
                            <time datetime="{{ date('c', $expiresAt) }}">{{ \Illuminate\Support\Carbon::createFromTimestamp($expiresAt, 'Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i:s') }} WIB</time>
                        </div>
                        <strong role="timer" aria-label="Sisa waktu pembayaran" data-remaining></strong>
                        <p hidden data-check-expiry role="status">Waktu habis. Menunggu konfirmasi status dari Midtrans.</p>
                    </div>
                @endif
                <div class="payment-instructions" @if($expiresAt && $expiresAt <= now()->timestamp) hidden @endif>
                    <div class="method-selected">@include('orders.method-logo', ['code' => $attempt->channel])<strong>{{ $methods[$attempt->channel] ?? $attempt->channel }}</strong></div>
                    @if($instructions->has('VA') || $instructions->has('BILL'))
                        @if($instructions->has('BILL'))
                            <div>Kode perusahaan <strong>{{ $instructions['BILL']['code'] }}</strong></div>
                        @endif
                        <div>{{ $instructions->has('VA') ? 'Nomor Virtual Account' : 'Kode pembayaran' }}
                            <div class="payment-code">
                                <strong class="payment-number">{{ ($instructions->get('VA') ?? $instructions->get('BILL'))['value'] }}</strong>
                                <button type="button" class="button outline" data-copy-number>Salin nomor</button>
                            </div>
                        </div>
                        <p>Bayar sesuai nominal di atas melalui aplikasi bank atau ATM.</p>
                    @endif
                    @if($instructions->has('DEEPLINK'))
                        <a class="button primary" href="{{ $instructions['DEEPLINK']['value'] }}" rel="noreferrer">Buka {{ $methods[$attempt->channel] }} <x-ilb-icon name="arrow-up-right" :size="16"/></a>
                    @endif
                    @if($instructions->has('QR_IMAGE') || ($attempt->provider === 'xendit' && $instructions->isNotEmpty()))
                        <img width="232" height="232" class="qr" src="{{ route('orders.qr',$order) }}" alt="Kode QRIS pembayaran">
                        @if($attempt->provider === 'midtrans' && $attempt->mode === 'test')
                            <div class="sandbox-qr">
                                <strong>Simulasi Midtrans</strong>
                                <p>Tempel URL ini di simulator, lalu pilih Scan QR. Jangan gunakan saldo asli.</p>
                                <input type="text" readonly aria-label="URL QRIS sandbox" value="{{ app(\App\Services\Midtrans::class)->qrUrl($attempt) }}">
                                <button type="button" class="button outline" data-copy-qr>Salin URL QRIS</button>
                                <a class="text-link" href="https://simulator.sandbox.midtrans.com/qris/index" target="_blank" rel="noreferrer">Buka simulator Midtrans ↗</a>
                            </div>
                        @else
                            <p>Pindai QRIS dengan aplikasi pembayaran.</p>
                        @endif
                        <a class="text-link" download="ilb-media-qris.png" href="{{ route('orders.qr',$order) }}">Simpan gambar QRIS</a>
                    @endif
                    @if($instructions->isEmpty())
                        <p>Instruksi pembayaran belum tersedia. <a class="text-link" href="{{ \App\Services\Labels::adminContactUrl() }}" target="_blank" rel="noopener noreferrer">Hubungi admin</a></p>
                    @endif
                </div>
            @elseif($attempt?->provider === 'midtrans' && in_array($attempt->status, ['unknown', 'creating'], true))
                <p>Pembayaran sedang diperiksa. Jika instruksi belum muncul setelah dua menit, coba lagi dari sini.</p>
                <form method="post" data-pay action="{{ route('orders.pay', $order) }}">
                    @csrf
                    <input type="hidden" name="channel" value="{{ $attempt->channel }}">
                    <button class="button outline">Periksa pembayaran</button>
                </form>
            @elseif(in_array($attempt?->status,['unknown','creating','failed_payment','late_paid_review'],true))
                <p>Admin perlu memeriksa transaksi ini. <a class="text-link" href="{{ \App\Services\Labels::adminContactUrl() }}" target="_blank" rel="noopener noreferrer">Hubungi admin</a> jika instruksi belum tersedia.</p>
            @elseif($channels && $order->payment_status !== 'late_paid_review')
                @include('orders.payment-options')
            @else<p>Metode pembayaran belum tersedia. <a class="text-link" href="{{ \App\Services\Labels::adminContactUrl() }}" target="_blank" rel="noopener noreferrer">Hubungi admin</a>.</p>@endif
        @endif
    </div>
@endif
