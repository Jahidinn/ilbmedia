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
                        <div class="poster-actions"><button class="icon-button" type="button" data-move="-1" aria-label="Geser lebih awal">←</button><button class="icon-button" type="button" data-move="1" aria-label="Geser lebih akhir">→</button><button class="icon-button" data-remove type="button" aria-label="Hapus poster">×</button></div>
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
