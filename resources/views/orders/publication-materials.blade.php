@if($publication->collaborators)
    <p>Kolaborator {{ '@'.implode(', @', $publication->collaborators) }} · {{ $publication->collaborators_sent ? 'Undangan dikirim' : 'Menunggu undangan' }}</p>
@endif
@if($publication->participant_handle)
    <p>Tag Instagram {{ '@'.implode(', @', $publication->tags()) }} · {{ $publication->participant_tagged ? 'Sudah ditag' : 'Menunggu konfirmasi' }}</p>
@endif
@if($multiple)
    @php($publication->setRelation('item', $item))
    @if($separate)
        @include('orders.gallery', ['gallerySlot' => $publication])
    @endif
    @if($editable)
        <form class="form" action="{{ route('orders.slot.materials', [$order, $item, $publication]) }}" method="post" data-async data-slot-materials data-content-draft>
            @csrf
            <input type="hidden" name="poster_mode" value="gallery">
            @if($separate)
                <label data-single-caption @if($publication->multiple_captions) hidden @endif>Caption konten {{ $publication->sequence }}
                    <textarea name="caption_override" maxlength="2200" rows="4" placeholder="Tulis caption untuk konten ini">{{ $publication->captionForPosting() }}</textarea>
                    <small><span data-caption-count>{{ mb_strlen($publication->captionForPosting() ?? '') }}</span>/2200</small>
                </label>
            @endif
            @include('orders.accounts')
            <div class="form-feedback" aria-live="polite"></div>
            <button class="button outline">{{ $separate ? 'Simpan konten '.$publication->sequence : 'Simpan tag' }}</button>
        </form>
    @elseif($separate && ! $publication->multiple_captions)
        <p class="preline caption">{{ $publication->captionForPosting() }}</p>
    @endif
@elseif($workflow->canEdit($item))
    <details class="slot-materials">
        <summary>Atur materi dan tag untuk posting ini</summary>
        <form class="form" action="{{ route('orders.slot.materials', [$order, $item, $publication]) }}" method="post" data-async data-slot-materials data-content-draft
            x-data="{ posterMode: @js($publication->poster_ids === null ? 'all' : 'select') }">
            @csrf
            <fieldset data-slot-specific>
            <label data-caption-override @if($publication->multiple_captions) hidden @endif>Caption khusus <small>(kosongkan untuk memakai caption utama)</small>
                <textarea name="caption_override" maxlength="2200" rows="3">{{ $publication->caption_override }}</textarea>
            </label>
            <label>Poster untuk posting ini
                <select name="poster_mode" x-model="posterMode">
                    <option value="all" @selected($publication->poster_ids === null)>Gunakan semua poster item</option>
                    <option value="select" @selected($publication->poster_ids !== null)>Pilih poster tertentu</option>
                </select>
            </label>
            <fieldset x-show="posterMode === 'select'">
                <legend>Pilih dari poster yang sudah diunggah</legend>
                <div class="slot-poster-grid" data-slot-poster-choices>
                    @forelse($item->files as $file)
                        <label class="slot-poster-choice">
                            <input type="checkbox" name="poster_ids[]" value="{{ $file->id }}" @checked(in_array($file->id, $publication->poster_ids ?? [], true))>
                            <img src="{{ route('orders.file', [$order, $file, 'preview' => 1]) }}" alt="">
                            <span>Poster {{ $loop->iteration }}</span>
                        </label>
                    @empty
                        <p>Unggah poster pada bagian materi publikasi.</p>
                    @endforelse
                </div>
            </fieldset>
            </fieldset>
            @include('orders.accounts')
            <div class="form-feedback" aria-live="polite"></div>
            <button class="button outline">Simpan materi posting</button>
        </form>
    </details>
@elseif($publication->caption_override || $publication->poster_ids !== null)
    <details class="slot-materials">
        <summary>Lihat materi posting ini</summary>
        @if(! $publication->multiple_captions && $publication->caption_override)<p class="preline">{{ $publication->caption_override }}</p>@endif
        <div class="poster-grid">
            @php($publication->setRelation('item', $item))
            @foreach($publication->postersForPosting() as $file)
                <div class="poster">@include('orders.media-tile')</div>
            @endforeach
        </div>
    </details>
@endif
