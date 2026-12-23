@php
    $timelineLabels = ['order.created'=>'Pesanan dibuat','item.cancelled'=>'Item dibatalkan','payment.paid'=>'Pembayaran diterima','verification.approved'=>'Pengajuan disetujui','verification.rejected'=>'Pengajuan ditolak','material.submitted'=>'Materi dikirim','material.approved'=>'Materi disetujui','material.revision'=>'Perlu perbaikan','schedule.confirmed'=>'Jadwal dikonfirmasi','schedule.changed'=>'Jadwal diubah','publication.published'=>'Posting terbit','insight.released'=>'Insight tersedia'];
    $showTimeline = $order->type !== 'paid' || in_array($order->payment_status, ['paid', 'no_payment_required'], true);
    $timeline = $showTimeline ? $order->history->filter(fn ($entry) => isset($timelineLabels[$entry->action])) : collect();
@endphp
@if($timeline->isNotEmpty())
    <details class="panel order-item portal-history" data-portal-history><summary>Riwayat pesanan <x-ilb-icon name="chevron-down" :size="18"/></summary>
        <ol class="order-timeline">
            @foreach($timeline as $entry)
                <li>
                    <strong>{{ $timelineLabels[$entry->action] }}</strong>
                    <time datetime="{{ $entry->created_at->toAtomString() }}">{{ $labels::date($entry->created_at) }}</time>
                </li>
            @endforeach
        </ol>
    </details>
@endif
