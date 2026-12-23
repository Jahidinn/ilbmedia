@php
    $contact = \App\Services\Settings::get('contact');
    $labels = \App\Services\Labels::class;
    $workflow = app(\App\Services\Workflow::class);
    $schedule = $workflow->scheduleOptions();
    $pending = in_array($order->payment_status,['pending','expired','failed','late_paid_review'],true);
@endphp
    <div class="order-masthead" data-portal-heading>
        <div class="section-heading">
            <div class="order-heading">
                <span class="page-mark"><x-ilb-icon name="clipboard-list" :size="20"/></span>
                <div><h1>{{ $pending ? 'Pembayaran' : 'Detail pesanan' }}</h1><p>ID transaksi <bdi>{{ $order->code }}</bdi> · {{ $order->items->count() }} item</p>
                    @if($order->type !== 'paid' && $order->invoice)<p>No. pengajuan <bdi>{{ $order->invoice->number }}</bdi></p>@endif</div>
                <span class="item-status" data-status="{{ $order->status }}">{{ $labels::status($order->status) }}</span>
            </div>
            @if($order->canDownloadCustomerDocument())<a class="button outline" href="{{ route('orders.invoice',$order) }}">{{ $order->type === 'paid' ? 'Unduh invoice PDF' : 'Unduh bukti pengajuan PDF' }}</a>@endif
        </div>
        @if($pending)
            <div class="checkout-heading">
                <ol class="checkout-steps" aria-label="Tahap pemesanan"><li class="is-done">Pilih paket</li><li class="is-done">Isi data diri</li><li aria-current="step">Pembayaran</li></ol>
            </div>
        @elseif($order->items->count() === 1)
            <x-publication-track :status="$order->status" :paid="$order->type === 'paid'"/>
        @endif
    </div>
    @if($pending) @include('orders.payment') @endif
    <div class="portal-workspace">
    <aside class="portal-side">
    @if(!$pending) @include('orders.payment') @endif
    @include('orders.history')
    <div class="contact-panel panel portal-help"><h3>Bantuan pesanan</h3><x-contact-links :contact="$contact" :code="$order->code" :event="$order->items->first()?->event_name"/><p><a class="text-link" href="{{ route('help') }}">Buka panduan</a></p>
        <form method="post" action="{{ route('customer.logout') }}">
            @csrf
            <button class="button outline" type="submit">Keluar dari semua pesanan</button>
        </form>
    </div>
    </aside>
    <div class="portal-main">
    <div class="portal-items">
    @if($pending)<h2>Detail pesanan</h2>@endif
    @foreach($order->items as $item)
        <details class="panel order-item" @if($loop->first) open @endif id="item-{{ $item->id }}">
            <summary>
                <span class="order-item-heading">
                    <strong>{{ $item->event_name }}</strong>
                    <small>{{ $item->package_snapshot['name'] }} · {{ $item->publications->count() }} publikasi</small>
                    <span class="item-status" data-status="{{ $item->status }}">{{ $labels::status($item->status) }}</span>
                </span>
                <x-ilb-icon name="chevron-down" :size="18"/>
            </summary>
            <div class="item-body" @if($workflow->canEdit($item)) data-material data-draft="{{ route('orders.draft',[$order,$item]) }}" @endif>
                @if(!$pending && $order->items->count() > 1)
                    <x-publication-track :status="$item->status" :paid="$order->type === 'paid'"/>
                @endif
                @if($item->review_notes)<p class="notice">{{ $item->review_notes }}</p>@endif
                @if($workflow->canAccessMaterials($item))
                    <h3>Materi publikasi</h3>
                    @php($multiple = $item->publications->count() > 1)
                    @php($separate = $item->separateContent())
                    @php($limit = $item->package_snapshot['max_posters'])
                    @php($editable = $workflow->canEdit($item))
                    @php($hasIlb = $item->publications->contains(fn ($slot) => ! $slot->invited()))
                    @php($hasInvite = $item->publications->contains(fn ($slot) => $slot->invited()))
                    @if($editable)
                        @include('orders.methods')
                        @if($multiple && $hasIlb)
                            <fieldset class="content-modes" data-content-modes="{{ route('orders.content-mode', [$order, $item]) }}">
                                <legend>Bagaimana materi untuk {{ $item->publications->count() }} postingan ini?</legend>
                                @foreach(['shared' => ['Satu konten, banyak jadwal', 'Semua posting ILB memakai galeri dan caption yang sama.'], 'separate' => ['Konten berbeda per jadwal', 'Setiap jadwal punya galeri dan caption sendiri.']] as $key => [$title,$note])
                                    <label class="method-tile">
                                        <input type="radio" name="mode-{{ $item->id }}" value="{{ $key }}" @checked($separate === ($key === 'separate'))>
                                        <span><strong>{{ $title }}</strong><small>{{ $note }}</small></span>
                                    </label>
                                @endforeach
                            </fieldset>
                            <p class="item-next-step">{{ $separate ? "Setiap konten bisa berisi hingga {$limit} gambar." : "Satu galeri berisi hingga {$limit} gambar untuk semua jadwal ILB." }}</p>
                        @elseif($hasIlb)
                            <p class="item-next-step">Unggah poster dan isi caption. Gunakan pengaturan tiap jadwal jika materinya berbeda.</p>
                        @endif
                    @endif
                    @unless($separate || ! $hasIlb)
                        @include('orders.gallery', ['gallerySlot' => null])
                    @endunless
                    @if($editable)
                        <form method="post" action="{{ route('orders.draft',[$order,$item]) }}" class="form" data-async data-draft-form>
                            @csrf
                            @unless($separate || ! $hasIlb)
                            <label data-single-caption @if($item->sharedGallery()->multiple_captions) hidden @endif>{{ $multiple ? 'Caption utama' : 'Caption' }}<textarea name="caption" maxlength="2200" rows="4">{{ $item->caption }}</textarea><small><span data-caption-count>{{ mb_strlen($item->caption ?? '') }}</span>/2200</small></label>
                            @endunless
                            <label>Catatan <small>(opsional)</small><textarea name="customer_notes" maxlength="2500" rows="2">{{ $item->customer_notes }}</textarea></label>
                            <div class="form-feedback" aria-live="polite"></div>
                            <button class="button outline">Simpan draf</button>
                        </form>
                        @if($hasIlb && !$separate && $order->items->count() > 1)
                            <form method="post" action="{{ route('orders.duplicate',[$order,$item]) }}" class="form" data-async data-duplicate>
                                @csrf
                                <label>Salin dari item lain <small>(kosongkan poster pada item ini terlebih dahulu)</small><select name="source" required>
                                    @foreach($order->items->where('id','!=',$item->id) as $source)<option value="{{ $source->id }}">{{ $source->event_name }} · {{ $source->package_snapshot['name'] }}</option>@endforeach
                                </select></label>
                                <div class="form-feedback" aria-live="polite"></div>
                                <button class="button outline">Salin materi</button>
                            </form>
                        @endif
                    @elseif($hasIlb && !$separate && ! $item->sharedGallery()->multiple_captions && $item->caption)<p class="preline caption">{{ $item->caption }}</p>@endif
                    <h3>{{ $separate ? 'Konten dan jadwal publikasi' : 'Jadwal dan hasil posting' }}</h3>
                    @foreach($item->publications as $publication)
                        @include('orders.publication')
                    @endforeach
                    @if($workflow->canEdit($item))
                        <form action="{{ route('orders.submit',[$order,$item]) }}" method="post" data-async data-submit-material>
                            @csrf
                            <div class="form-feedback" aria-live="polite"></div>
                            @if($hasInvite)
                                <label><input type="checkbox" name="agree_invite" value="1" required> Saya akan mengirim undangan sesuai jadwal yang disetujui.</label>
                            @endif
                            <button class="button primary">{{ $hasIlb ? 'Kirim materi' : 'Ajukan jadwal undangan' }} <x-ilb-icon name="arrow-right" :size="16"/></button>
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
