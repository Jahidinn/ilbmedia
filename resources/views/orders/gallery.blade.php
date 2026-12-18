@php
    $params = [$order, $item, 'publication' => $gallerySlot?->id];
    $galleryFiles = $gallerySlot ? $gallerySlot->postersForPosting() : ($multiple ? $item->activeFiles() : $item->files);
@endphp
<section class="poster-gallery" aria-label="Galeri poster" data-limit="{{ $limit }}">
    <div class="poster-heading">Poster <span aria-live="polite"><span data-poster-count>{{ $galleryFiles->count() }}</span> / {{ $limit }}</span></div>
    @if($editable)
        <p>JPG, PNG, atau WebP · Maksimal {{ round(config('ilb.max_file_kb')/1024,1) }} MB per gambar</p>
    @endif
    <div class="poster-grid">
        <div class="poster-list" data-files data-delete-prefix="{{ route('orders.upload', [$order,$item]) }}" data-sort="{{ route('orders.sort', $params) }}" data-publication-id="{{ $gallerySlot?->id }}">
            @foreach($galleryFiles as $file)
                <div class="poster" data-file="{{ $file->id }}">
                    @include('orders.media-tile')
                    @if($workflow->canEdit($item))
                        <button type="button" class="text-link" data-replace>Ganti poster</button><div class="poster-actions"><button class="icon-button" type="button" data-move="-1" aria-label="Geser lebih awal">←</button><button class="icon-button" type="button" data-move="1" aria-label="Geser lebih akhir">→</button><button class="icon-button" data-remove type="button" aria-label="Hapus poster">×</button></div>
                    @endif
                </div>
            @endforeach
        </div>
        @if($editable)
            <form method="post" action="{{ route('orders.upload', $params) }}" enctype="multipart/form-data" data-upload @if($galleryFiles->count() >= $limit) hidden @endif>
                @csrf
                <label class="poster-add">
                    <input class="sr-only" name="files[]" type="file" accept="image/jpeg,image/png,image/webp" @if($limit > 1) multiple @endif required>
                    <span aria-hidden="true">+</span>Tambah poster
                </label>
                <noscript><button class="button outline">Unggah poster</button></noscript>
            </form>
        @endif
    </div>
    <div data-upload-progress></div>
    <div class="form-feedback" aria-live="polite"></div>
    <a class="text-link" data-zip @if($galleryFiles->isEmpty()) hidden @endif href="{{ route('orders.zip', $params) }}">Unduh semua poster ZIP</a>
</section>
@php($owner = $gallerySlot ?? $item->sharedGallery())
@if($editable && $limit > 1 && ($owner->multiple_captions || \App\Services\InstagramPublication::slidesEnabled()))
    <form class="form" method="post" data-async data-slides data-content-draft
          action="{{ route('orders.slot.slides', [$order,$item,$owner]) }}" @if($galleryFiles->count() < 2) hidden @endif>
        @csrf
        <fieldset class="posting-method">
            <legend>Caption carousel</legend>
            <label><input type="radio" name="caption_mode" value="single" @checked(! $owner->multiple_captions)> Satu caption</label>
            <label><input type="radio" name="caption_mode" value="multiple" @checked($owner->multiple_captions)> Per poster</label>
        </fieldset>
        <div data-slide-list @if(! $owner->multiple_captions) hidden @endif>
            @foreach($galleryFiles as $file)
                <label class="slide-caption" data-slide="{{ $file->id }}">
                    <img src="{{ route('orders.file', [$order,$file,'preview'=>1]) }}" alt="">
                    <span>Caption poster {{ $loop->iteration }}</span>
                    <textarea name="slides[{{ $file->id }}]" maxlength="2200" rows="3">{{ $owner->slide_captions[$file->id] ?? '' }}</textarea>
                </label>
            @endforeach
        </div>
        <div class="form-feedback" aria-live="polite"></div>
        <button class="button outline">Simpan caption</button>
    </form>
@elseif(! $editable && $owner->multiple_captions)
    @foreach($galleryFiles as $file)
        <p class="preline"><strong>Poster {{ $loop->iteration }}</strong> · {{ $owner->slide_captions[$file->id] ?? '' }}</p>
    @endforeach
@endif
