@props(['status', 'paid'])

@php
    $steps = [$paid ? 'Pembayaran' : 'Verifikasi', 'Materi', 'Jadwal', 'Hasil publikasi'];
    $current = match ($status) {
        'pending_payment', 'pending_verification' => 0,
        'awaiting_material', 'under_review', 'revision_required' => 1,
        'approved', 'scheduled' => 2,
        'published' => 3,
        'completed' => count($steps),
        default => null,
    };
@endphp

@if($current !== null)
    <ol class="publication-track" aria-label="Tahap publikasi">
        @foreach($steps as $index => $step)
            <li @class(['is-complete' => $index < $current]) @if($index === $current) aria-current="step" @endif>
                <span class="track-mark" aria-hidden="true">
                    @if($index < $current)<x-ilb-icon name="check" :size="12"/>@endif
                </span>
                <span>{{ $step }}@if($index < $current)<span class="sr-only">, selesai</span>@endif</span>
            </li>
        @endforeach
    </ol>
@endif
