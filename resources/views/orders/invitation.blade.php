@php($target = '@'.\App\Services\InstagramPublication::account())
<p><strong>{{ $publication->inviteLabel() }}</strong></p>
@if($publication->invite_note)<p class="notice">{{ $publication->invite_note }}</p>@endif
<p x-data="{ copied: false }">Undang <strong x-ref="account">{{ $target }}</strong> sebagai kolaborator di Instagram sesuai jadwal final.
    <button class="text-link" type="button" x-on:click="await navigator.clipboard.writeText($refs.account.textContent); copied = true" x-text="copied ? 'Disalin' : 'Salin akun'">Salin akun</button>
</p>
@if($editable)
    <form class="form" method="post" action="{{ route('orders.slot.sender', [$order,$item,$publication]) }}" data-async data-slot-materials data-content-draft>
        @csrf
        <label>Akun Instagram pengirim undangan
            <input name="sender_handle" maxlength="31" required placeholder="@namaakun" value="{{ $publication->sender_handle }}">
        </label>
        <div class="form-feedback" aria-live="polite"></div>
        <button class="button outline">Simpan akun</button>
    </form>
@else
    <p>Pengirim {{ '@'.$publication->sender_handle }}</p>
    @if($publication->status === 'scheduled' && $publication->invite_status !== 'sent')
        <form class="form" method="post" action="{{ route('orders.slot.sent', [$order,$item,$publication]) }}" data-async data-invite-sent>
            @csrf
            <label>Tautan postingan Instagram (opsional)<input type="url" name="instagram_url" maxlength="255"></label>
            <div class="form-feedback" aria-live="polite"></div>
            <button class="button primary" data-invite-at="{{ $publication->scheduled_at->getTimestampMs() }}" data-server-time="{{ now()->getTimestampMs() }}" @disabled($publication->scheduled_at->isFuture())>Saya sudah mengirim undangan</button>
            <small>Konfirmasi tersedia mulai jadwal final. Admin akan memeriksa undangan di Instagram.</small>
        </form>
    @endif
@endif
