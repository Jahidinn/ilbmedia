@foreach($item->publications as $slot)
    <fieldset class="posting-method" data-posting-method="{{ route('orders.slot.method', [$order,$item,$slot]) }}">
        <legend>Metode publikasi{{ $multiple ? ' '.$slot->sequence : '' }}</legend>
        @foreach(['ilb' => 'Diposting ILB Media', 'invite' => 'Saya mengundang ILB Media'] as $key => $label)
            @if($item->package_snapshot['allow_'.$key] ?? true)
                <label><input type="radio" name="posting-{{ $slot->id }}" value="{{ $key }}" @checked($slot->posting_method === $key)> {{ $label }}</label>
            @endif
        @endforeach
        @if($multiple && $loop->first)
            <button type="button" class="text-link" data-all-methods>Terapkan ke semua jadwal</button>
        @endif
    </fieldset>
@endforeach
