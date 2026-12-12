@php
    $query = \App\Models\DiscountUsage::where('kind',$kind)->where('discount_id',$rule->id);
    $confirmed = (clone $query)->where('status','confirmed');
    $held = (clone $query)->whereIn('status',['confirmed','reserved'])->count();
    $routeKey = $kind === 'promotion' ? 'promotion' : 'voucher';
@endphp
<div class="space-y-3">
    <dl class="grid gap-2 sm:grid-cols-3">
        <div><dt>Terkonfirmasi</dt><dd class="font-bold">{{ (clone $confirmed)->count() }}</dd></div>
        <div><dt>Kuota tersisa</dt><dd class="font-bold">{{ $rule->usage_limit === null ? 'Tanpa batas' : max(0,$rule->usage_limit-$held) }}</dd></div>
        <div><dt>Total potongan terkonfirmasi</dt><dd class="font-bold">{{ \App\Services\Labels::rupiah((int) (clone $confirmed)->sum('amount')) }}</dd></div>
    </dl>
    <a class="inline-flex min-h-11 items-center font-semibold admin-link underline" href="{{ route('admin.reports.csv',[$routeKey=>$rule->id]) }}">Ekspor pesanan terkait</a>
    <p class="text-sm">Maksimal 50 penggunaan terbaru.</p>
    @forelse($usages as $usage)
        <p class="border-b admin-divider pb-2">{{ $usage->created_at->timezone(config('ilb.timezone'))->format('d/m/Y H:i') }} · {{ $usage->order->code }} · {{ $usage->customer->name }} · {{ ['reserved'=>'Ditahan','confirmed'=>'Terkonfirmasi','released'=>'Dilepas'][$usage->status] ?? $usage->status }} · {{ \App\Services\Labels::rupiah($usage->amount) }}</p>
    @empty<p>Belum ada riwayat penggunaan.</p>@endforelse
</div>
