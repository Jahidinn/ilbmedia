@if($item->package_snapshot['max_tags'] ?? 5)
    <label>Username Instagram yang ingin ditag <small>(opsional, maks. {{ $item->package_snapshot['max_tags'] ?? 5 }})</small>
        <input name="participant_handle" maxlength="700" value="{{ $publication->tags() ? '@'.implode(', @', $publication->tags()) : '' }}" placeholder="@akun1, @akun2">
    </label>
@endif
@if($item->package_snapshot['max_collaborators'] ?? 2)
    <label>Undang kolaborator <small>(opsional, maks. {{ $item->package_snapshot['max_collaborators'] ?? 2 }})</small>
        <input name="collaborators" maxlength="700" value="{{ $publication->collaborators ? '@'.implode(', @', $publication->collaborators) : '' }}" placeholder="@akun3, @akun4">
    </label>
@endif
<small>Pisahkan akun dengan koma. Gunakan akun berbeda untuk tag dan kolaborator.</small>
