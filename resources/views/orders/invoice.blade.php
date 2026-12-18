@php
    $issuer = $invoice->issuer;
    $receipt = $order->type !== 'paid';
    $money = \App\Services\Labels::class;
    $subtotal = $order->totals;
    $grouped = $order->items->groupBy(fn ($item) => $item->package_snapshot['name'].'|'.$item->pricing['unit']);
    $accent = preg_match('/^#[0-9a-fA-F]{6}$/D', $issuer['accent'] ?? '') ? $issuer['accent'] : '#263D63';
    $paid = $order->paid_at ? $subtotal['total'] : 0;
    $due = in_array($invoice->status,['refunded','partially_refunded','paid','no_payment_required'],true) ? 0 : $subtotal['total'];
@endphp
<!doctype html>
<html lang="id"><head><meta charset="utf-8"><title>{{ $invoice->number }}</title>
<style>
@page { margin: 34pt 38pt 46pt; }
body { font-family: 'DejaVu Sans', sans-serif; font-size: 9.5pt; color:#171717; }
h1 { font-size:17pt; letter-spacing:.3pt; color:{{ $accent }}; margin:0 0 8pt; }
h2 { font-size:14pt; color:{{ $accent }}; margin:0 0 4pt; }
p { margin:3pt 0; }
table { border-collapse:collapse; width:100%; }
thead { display:table-header-group; }
tr { page-break-inside:avoid; }
td,th { vertical-align:top; text-align:left; }
.head { border-top: 3pt solid {{ $accent }}; }
.head td { padding:15pt 0; line-height:1.4; }
.right { text-align:right; }
.recipient { border-top:1pt solid #d7dde2; padding:13pt 0; }
.lines th { background:#f2f5f8; color:{{ $accent }}; }
.lines th,.lines td { padding:8pt 6pt; border-bottom:1px solid #dce2e9; }
.totals { width:55%; margin:12pt 0 14pt auto; }
.totals td { padding:4pt 0 4pt 8pt; }
.grand td { color:{{ $accent }}; font-weight:bold; font-size:12pt; border-top:1pt solid {{ $accent }}; }
.document-footer { position:fixed; bottom:-20pt; color:#525252; font-size:7.5pt; }
</style></head><body>
@if($previewOnly ?? false)<p><strong>PRATINJAU TEMPLATE</strong></p>@endif
<table class="head"><tr>
<td width="55%">
@if(!empty($issuer['logo']) && is_file(storage_path('app/public/'.$issuer['logo'])))
    <p><img src="{{ storage_path('app/public/'.$issuer['logo']) }}" style="max-width:105pt;max-height:38pt"></p>
@endif
<h2>{{ $issuer['name'] ?? 'ILB Media' }}</h2>
@foreach(['legal_name','address','website','instagram','email','whatsapp'] as $field)@if(!empty($issuer[$field]))<p>{{ $issuer[$field] }}</p>@endif @endforeach
@if(!empty($issuer['npwp']))<p>NPWP {{ $issuer['npwp'] }}</p>@endif
</td><td class="right"><h1>{{ $receipt ? 'BUKTI PENGAJUAN' : ($issuer['title'] ?? 'INVOICE') }}</h1><p><strong>{{ $invoice->number }}</strong></p><p>ID transaksi {{ $order->code }}</p><p>Terbit {{ $money::date($invoice->created_at) }}</p>@if($order->paid_at)<p>Dibayar {{ $money::date($order->paid_at) }}</p>@endif<p>Status {{ $money::status($receipt ? $order->status : $invoice->status) }}</p></td>
</tr></table>
<div class="recipient"><strong>{{ $receipt ? 'Pemohon' : 'Ditagihkan kepada' }}</strong><p>{{ $order->customer_snapshot['name'] }}</p><p>{{ $order->customer_snapshot['email'] }} · {{ $order->customer_snapshot['whatsapp'] }}</p></div>
<table class="lines"><thead><tr><th>Layanan</th><th class="right">Jumlah</th><th class="right">Harga satuan</th><th class="right">Subtotal</th></tr></thead><tbody>
@foreach($grouped as $group)
<tr><td><strong>{{ $group->first()->package_snapshot['name'] }}</strong><br>{{ $group->pluck('event_name')->unique()->join(', ') }}</td><td class="right">{{ $group->count() }}</td><td class="right">{{ $money::rupiah($group->first()->pricing['unit']) }}</td><td class="right">{{ $money::rupiah($group->sum('pricing.unit')) }}</td></tr>
@endforeach
</tbody></table>
<table class="totals">
<tr><td>Subtotal</td><td class="right">{{ $money::rupiah($subtotal['unit']) }}</td></tr>
@if($subtotal['promo'])<tr><td>Potongan promo</td><td class="right">−{{ $money::rupiah($subtotal['promo']) }}</td></tr>@endif
@if($subtotal['voucher'])<tr><td>Potongan voucher</td><td class="right">−{{ $money::rupiah($subtotal['voucher']) }}</td></tr>@endif
@if($subtotal['tax'] && ($issuer['show_tax'] ?? true))<tr><td>Dasar perhitungan</td><td class="right">{{ $money::rupiah($subtotal['tax_base']) }}</td></tr><tr><td>Pajak</td><td class="right">{{ $money::rupiah($subtotal['tax']) }}</td></tr>@endif
@foreach(['platform_fee'=>'Biaya platform', 'payment_fee'=>'Biaya pembayaran'] as $key=>$label)
@if(!empty($subtotal[$key]))<tr><td>{{ $label }}</td><td class="right">{{ $money::rupiah($subtotal[$key]) }}</td></tr>@endif
@endforeach
<tr class="grand"><td>Total</td><td class="right">{{ $money::rupiah($subtotal['total']) }}</td></tr>
<tr><td>Dibayar</td><td class="right">{{ $money::rupiah($paid) }}</td></tr>
@if($refunded)<tr><td>Dikembalikan</td><td class="right">{{ $money::rupiah($refunded) }}</td></tr>@endif
<tr><td>Sisa tagihan</td><td class="right">{{ $money::rupiah($due) }}</td></tr>
</table>
@if($receipt)<p>Dokumen ini mencatat penerimaan pengajuan. Status persetujuan dapat diperiksa di detail pesanan.</p>@endif
@if(!$receipt && $due && !empty($issuer['payment_information']))<p>{{ $issuer['payment_information'] }}</p>@endif
@if($attempt)<p>Metode {{ \App\Services\MidtransMethod::LABELS[$attempt->channel] ?? $attempt->channel }} · Ref. {{ $attempt->payment_id }}</p>@endif
@if(!empty($issuer['notes']))<p>{{ $issuer['notes'] }}</p>@endif
@foreach(['signature' => 'Tanda tangan', 'stamp' => 'Stempel'] as $key => $label)
    @php($seal = !empty($issuer[$key]) && str_starts_with($issuer[$key], 'invoice-seals/') ? \Illuminate\Support\Facades\Storage::disk('local')->path($issuer[$key]) : null)
    @if($seal && is_file($seal))
        <img src="{{ $seal }}" alt="{{ $label }}" style="max-width:75pt;max-height:54pt;margin-right:8pt">
    @endif
@endforeach
<div class="document-footer">{{ $issuer['footer'] ?? 'Dokumen ini diterbitkan secara elektronik oleh sistem ILB Media.' }}</div>
</body></html>
