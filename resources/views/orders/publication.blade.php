<div class="publication" data-publication="{{ $publication->sequence }}">
    <h4>{{ $separate ? 'Konten ' : 'Posting ke-' }}{{ $publication->sequence }} <span>{{ $labels::status($publication->status) }}</span></h4>
    <dl><div><dt>Permintaan</dt><dd>{{ $labels::date($publication->requested_at) }}</dd></div><div><dt>Jadwal final</dt><dd>{{ $labels::date($publication->scheduled_at) }}</dd></div></dl>
    @include('orders.publication-materials')
    @if($workflow->canEdit($item) && $item->package_snapshot['allow_schedule_request'])
        @if($multiple)<h5>Jadwal publikasi {{ $publication->sequence }}</h5>@endif
        <form class="form schedule-form" data-schedule="{{ json_encode($schedule) }}" action="{{ route('orders.slot.save',[$order,$item,$publication]) }}" method="post" data-async data-slot-check="{{ route('orders.slot.check',[$order,$item,$publication]) }}">
            @csrf
            <div class="option-grid"><label>Tanggal WIB<input type="date" name="date" required min="{{ now(config('ilb.timezone'))->toDateString() }}" value="{{ $publication->requested_at?->copy()->timezone(config('ilb.timezone'))->format('Y-m-d') }}"></label>
            <label>Jam WIB<input type="time" name="time" required value="{{ $publication->requested_at?->copy()->timezone(config('ilb.timezone'))->format('H:i') }}"></label></div>
            <label>Catatan jadwal <small>(opsional)</small><input name="notes" maxlength="500" value="{{ $publication->request_notes }}"></label>
            <div class="form-feedback" aria-live="polite"></div><button class="button outline">Simpan permintaan jadwal</button>
        </form>
    @endif
    @if($publication->instagram_url)<p><a class="text-link" href="{{ $publication->instagram_url }}" target="_blank" rel="noopener">Lihat postingan <x-ilb-icon name="arrow-up-right" :size="16"/></a></p>@endif
    @if($publication->insight_due_at)<p>Insight {{ $publication->insight_status === 'available' ? 'tersedia' : 'dijadwalkan hingga '.$labels::date($publication->insight_due_at) }}</p>@endif
    @if($publication->insightDeadlines->isNotEmpty())
        <ul>
            @foreach($publication->insightDeadlines as $deadline)
                <li>{{ $deadline->label() }} · {{ $deadline->released_at ? 'Dirilis' : 'Tenggat '.$labels::date($deadline->due_at) }}</li>
            @endforeach
        </ul>
    @endif
    @foreach($publication->insights as $insight)
        <div class="insight"><strong>{{ $insight->deadline?->label() ?? 'Hasil posting' }} · {{ $insight->captured_on->locale('id')->translatedFormat('d M Y') }}</strong>
        @if($insight->notes)<p>{{ $insight->notes }}</p>@endif
        @if($insight->metrics)<dl>@foreach($insight->metrics as $name => $count)<div><dt>{{ ucfirst($name) }}</dt><dd>{{ number_format($count,0,',','.') }}</dd></div>@endforeach</dl>@endif
        <div class="poster-grid">@foreach($insight->files as $file)<div class="poster">@include('orders.media-tile')</div>@endforeach</div></div>
    @endforeach
</div>
