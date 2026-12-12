@if($order->invoice && $order->type === 'paid')
    <div class="panel order-pay" @if($pending) data-payment-status="{{ route('orders.status',$order) }}" data-payment-initial="{{ $order->payment_status }}" data-attempt-initial="{{ $attempt?->status }}" data-payment-ready="{{ $attempt?->status === 'pending' && !empty($attempt->actions) ? '1' : '0' }}" @endif>
        <div><p class="eyebrow">Pembayaran</p><h2>{{ $labels::rupiah($order->totals['total']) }}</h2><p>{{ $labels::status($order->payment_status) }}</p><p class="form-feedback" aria-live="polite" data-payment-feedback></p></div>
        @if($pending)
            @if($attempt?->status === 'pending' && !empty($attempt->actions))
                <div><img width="232" height="232" class="qr" src="{{ route('orders.qr',$order) }}" alt="Kode QRIS pembayaran"><p>Pindai QRIS dengan aplikasi pembayaran.</p><a class="text-link" download="ilb-media-qris.png" href="{{ route('orders.qr',$order) }}">Simpan gambar QRIS</a></div>
            @elseif($attempt?->status === 'pending')
                <p>Instruksi QRIS sedang disiapkan.</p>
            @elseif($attempt?->provider === 'midtrans' && in_array($attempt->status, ['unknown', 'creating'], true))
                <p>Pembuatan QRIS sedang diperiksa. Jika QRIS belum muncul setelah dua menit, coba lagi dari sini.</p>
                <form method="post" action="{{ route('orders.pay', $order) }}">
                    @csrf
                    <input type="hidden" name="channel" value="QRIS">
                    <button class="button outline">Periksa dan siapkan QRIS</button>
                </form>
            @elseif(in_array($attempt?->status,['unknown','creating','failed_payment','late_paid_review'],true))
                <p>Admin perlu memeriksa transaksi ini. <a class="text-link" href="{{ route('contact') }}">Hubungi admin</a> jika instruksi belum tersedia.</p>
            @elseif($channels && $order->payment_status !== 'late_paid_review')
                <form method="post" action="{{ route('orders.pay',$order) }}">@csrf<input type="hidden" name="channel" value="QRIS"><button class="button primary">Bayar dengan QRIS</button></form>
            @else<p>Metode pembayaran belum tersedia. <a class="text-link" href="{{ route('contact') }}">Hubungi admin</a>.</p>@endif
        @endif
    </div>
@endif
