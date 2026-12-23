@php
    $base = $order->totals['total'] - ($order->totals['payment_fee'] ?? 0);
    $rules = \App\Services\PaymentFees::settings()['methods'];
    $choices = collect($channels)->mapWithKeys(function ($code) use ($base, $rules) {
        $fee = config('ilb.payment_provider') === 'midtrans' && isset($rules[$code])
            ? \App\Services\PaymentFees::method($base, $code, $rules[$code])['payment_fee'] : 0;
        return [$code => $fee];
    });
    $groups = [
        ['QRIS', ['QRIS']],
        ['E-wallet', ['GOPAY', 'SHOPEEPAY']],
        ['Transfer bank', array_diff($channels, ['QRIS', 'GOPAY', 'SHOPEEPAY'])],
    ];
@endphp
<form method="post" class="payment-method" data-pay action="{{ route('orders.pay', $order) }}" data-base="{{ $base }}">
    @csrf
    <input type="hidden" name="payment_fee" value="{{ $choices->first() }}">
    <section class="panel payment-choices">
        <h2>Pilih metode pembayaran</h2>
        @foreach($groups as [$title, $codes])
            @if($available = array_intersect($codes, $channels))
                <details name="payment-category" class="method-category" @if(in_array($channels[0], $available, true)) open @endif>
                    <summary>
                        <span>{{ $title }}</span>
                        <span class="method-current">Dipilih</span>
                        <span class="method-count">{{ count($available) }} metode</span>
                        <x-ilb-icon name="chevron-down" :size="16"/>
                    </summary>
                    <fieldset class="method-group" aria-label="{{ $title }}">
                    @foreach($available as $channel)
                        <label class="method-tile">
                            <input type="radio" name="channel" value="{{ $channel }}" data-label="{{ $methods[$channel] ?? $channel }}" data-fee="{{ $choices[$channel] }}" required @checked($channel === $channels[0])>
                            @include('orders.method-logo', ['code' => $channel])
                            <span><strong>{{ $methods[$channel] ?? $channel }}</strong>
                                <small>{{ $choices[$channel] ? '+'.$labels::rupiah($choices[$channel]) : 'Tanpa biaya tambahan' }}</small>
                            </span>
                        </label>
                    @endforeach
                    </fieldset>
                </details>
            @endif
        @endforeach
    </section>
    <section class="panel payment-receipt">
        <h2><x-ilb-icon name="shopping-bag" :size="18"/> Ringkasan pembayaran</h2>
        <div class="payment-items">
            @foreach($order->items->groupBy('package_snapshot.name') as $name => $items)
                <div><strong>{{ $name }}</strong><span>× {{ $items->count() }}</span></div>
            @endforeach
        </div>
        <dl class="pay-breakdown">
            <div><dt>Paket setelah diskon dan pajak</dt><dd>{{ $labels::rupiah($base - ($order->totals['platform_fee'] ?? 0)) }}</dd></div>
            <div><dt>Biaya platform</dt><dd>{{ $labels::rupiah($order->totals['platform_fee'] ?? 0) }}</dd></div>
            <div><dt>Biaya <span data-method-label>{{ $methods[$channels[0]] ?? $channels[0] }}</span></dt><dd data-method-fee>{{ $labels::rupiah($choices->first()) }}</dd></div>
            <div aria-live="polite"><dt>Total pembayaran</dt><dd data-pay-total>{{ $labels::rupiah($base + $choices->first()) }}</dd></div>
        </dl>
        <small>Selama pembayaran aktif, metode tidak dapat diganti.</small>
        <button type="submit" class="button primary">Lanjutkan pembayaran <x-ilb-icon name="arrow-right" :size="16"/></button>
        <div class="form-feedback" role="status"></div>
    </section>
</form>
