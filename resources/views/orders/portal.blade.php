@php
    $contact = \App\Services\Settings::get('contact');
    $labels = \App\Services\Labels::class;
    $workflow = app(\App\Services\Workflow::class);
    $pending = in_array($order->payment_status,['pending','expired','failed','late_paid_review'],true);
@endphp
    <div class="order-masthead" data-portal-heading>
        <div class="section-heading">
            <div class="order-heading">
                <span class="page-mark"><x-ilb-icon name="clipboard-list" :size="20"/></span>
                <div><h1>Detail pesanan</h1><p><bdi>{{ $order->code }}</bdi> · {{ $order->items->count() }} item</p></div>
                <span class="item-status">{{ $labels::status($order->status) }}</span>
            </div>
            @if($order->invoice)<a class="button outline" href="{{ route('orders.invoice',$order) }}">{{ $order->type === 'paid' ? 'Unduh invoice PDF' : 'Unduh bukti pengajuan PDF' }}</a>@endif
        </div>
        @if($order->items->count() === 1)
            <x-publication-track :status="$order->status" :paid="$order->type === 'paid'"/>
        @endif
    </div>
    <div class="portal-workspace">
    <aside class="portal-side">
    @include('orders.payment')
    @include('orders.history')
    <div class="contact-panel panel portal-help"><h3>Bantuan pesanan</h3><x-contact-links :contact="$contact" :code="$order->code" :event="$order->items->first()?->event_name"/><p><a class="text-link" href="{{ route('help') }}">Buka panduan</a></p></div>
    </aside>
    <div class="portal-main">
    <div class="portal-items">
    @foreach($order->items as $item)
        <details class="panel order-item" @if($loop->first) open @endif id="item-{{ $item->id }}">
            <summary>
                <span class="order-item-heading">
                    <strong>{{ $item->event_name }}</strong>
                    <small>{{ $item->package_snapshot['name'] }} · {{ $item->publications->count() }} publikasi</small>
                    <span class="item-status">{{ $labels::status($item->status) }}</span>
                </span>
                <x-ilb-icon name="chevron-down" :size="18"/>
            </summary>
            <div class="item-body" @if($workflow->canEdit($item)) data-material data-draft="{{ route('orders.draft',[$order,$item]) }}" data-sort="{{ route('orders.sort',[$order,$item]) }}" @endif>
                @if($order->items->count() > 1)
                    <x-publication-track :status="$item->status" :paid="$order->type === 'paid'"/>
                @endif
                @if($item->review_notes)<p class="notice">{{ $item->review_notes }}</p>@endif
                @if($workflow->canAccessMaterials($item))
                    <h3>Materi publikasi</h3>
                    @if($workflow->canEdit($item))
                        <p class="item-next-step">Isi caption dan unggah poster. Gunakan pengaturan tiap jadwal jika materinya berbeda.</p>
                        <form method="post" action="{{ route('orders.draft',[$order,$item]) }}" class="form" data-async data-draft-form>
                            @csrf
                            <label>Caption<textarea name="caption" maxlength="2200" rows="4">{{ $item->caption }}</textarea><small><span data-caption-count>{{ mb_strlen($item->caption ?? '') }}</span>/2200</small></label>
                            <label>Catatan <small>(opsional)</small><textarea name="customer_notes" maxlength="2500" rows="2">{{ $item->customer_notes }}</textarea></label>
                            <div class="form-feedback" aria-live="polite"></div>
                            <button class="button outline">Simpan draf</button>
                        </form>
                        <form method="post" action="{{ route('orders.upload',[$order,$item]) }}" enctype="multipart/form-data" class="form uploader" data-upload>
                            @csrf
                            <label>Poster <small>(maksimal {{ $item->package_snapshot['max_posters'] }} gambar, {{ round(config('ilb.max_file_kb')/1024,1) }} MB per file)</small><input name="files[]" type="file" accept="image/jpeg,image/png,image/webp" multiple required></label>
                            <div class="form-feedback" aria-live="polite"></div>
                            <div data-upload-progress></div>
                            <button class="button outline">Unggah poster <x-ilb-icon name="image" :size="17"/></button>
                        </form>
                        @if($order->items->count() > 1)
                            <form method="post" action="{{ route('orders.duplicate',[$order,$item]) }}" class="form" data-async data-duplicate>
                                @csrf
                                <label>Salin dari item lain <small>(kosongkan poster pada item ini terlebih dahulu)</small><select name="source" required>
                                    @foreach($order->items->where('id','!=',$item->id) as $source)<option value="{{ $source->id }}">{{ $source->event_name }} · {{ $source->package_snapshot['name'] }}</option>@endforeach
                                </select></label>
                                <div class="form-feedback" aria-live="polite"></div>
                                <button class="button outline">Salin materi</button>
                            </form>
                        @endif
                    @elseif($item->caption)<p class="preline caption">{{ $item->caption }}</p>@endif
                    <div class="poster-grid" data-files data-delete-prefix="{{ route('orders.upload',[$order,$item]) }}">
                        @foreach($item->files as $file)
                            <div class="poster" data-file="{{ $file->id }}">
                                @include('orders.media-tile')
                                @if($workflow->canEdit($item))
                                    <div class="poster-actions"><button class="icon-button" type="button" data-move="-1" aria-label="Geser lebih awal">↑</button><button class="icon-button" type="button" data-move="1" aria-label="Geser lebih akhir">↓</button><button class="icon-button" data-remove type="button" aria-label="Hapus poster">×</button></div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                    <a class="text-link" data-zip @if($item->files->isEmpty()) hidden @endif href="{{ route('orders.zip',[$order,$item]) }}">Unduh semua poster ZIP</a>
                    <h3>Jadwal dan hasil posting</h3>
                    @foreach($item->publications as $publication)
                        @include('orders.publication')
                    @endforeach
                    @if($workflow->canEdit($item))
                        <form action="{{ route('orders.submit',[$order,$item]) }}" method="post" data-async data-submit-material>
                            @csrf
                            <div class="form-feedback" aria-live="polite"></div>
                            <button class="button primary">Kirim materi <x-ilb-icon name="arrow-right" :size="16"/></button>
                        </form>
                    @endif
                @elseif($item->verification_status === 'rejected')<p>Pengajuan ini ditolak. Hubungi admin jika kamu perlu penjelasan.</p>
                @else<p>Materi bisa dikirim setelah pembayaran atau pengajuan disetujui.</p>@endif
            </div>
        </details>
    @endforeach
    </div>
    @if($order->status === 'completed')<p><a class="button primary" href="{{ route('packages') }}">Pesan lagi</a></p>@endif
    </div>
    </div>
