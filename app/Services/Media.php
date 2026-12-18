<?php

namespace App\Services;

use App\Models\MediaFile;
use App\Models\OrderItem;
use App\Models\Publication;
use App\Models\PublicationInsight;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Media
{
    public function __construct(private Workflow $workflow) {}

    public function disk()
    {
        return Storage::disk(config('ilb.disk'));
    }

    private function gallery(OrderItem $item, ?int $publication): ?Publication
    {
        abort_unless($this->workflow->canEdit($item), 403);
        $this->workflow->initializeContent($item);
        abort_if($item->publications->every(fn ($slot) => $slot->invited()), 409);
        if ($item->publications->count() === 1) {
            abort_if($publication !== null, 409);

            return null;
        }
        abort_unless($item->separateContent() === ($publication !== null), 409);
        $slot = $publication ? $item->publications->find($publication) : $item->sharedGallery();
        abort_if($publication && $slot?->invited(), 409);
        abort_unless($slot && ! in_array($slot->status, ['published', 'cancelled'], true), 409);

        return $slot;
    }

    public function posters(OrderItem $item, array $uploads, ?int $publication = null): array
    {
        return $this->workflow->updateItem($item, function (OrderItem $fresh) use ($uploads, $publication) {
            $slot = $this->gallery($fresh, $publication);
            $position = (int) $fresh->files()->max('position');
            $this->quota(($slot ? count($slot->poster_ids) : $fresh->files()->count()) + count($uploads), $fresh->package_snapshot['max_posters']);
            $files = array_map(function ($upload) use ($fresh, &$position) {
                return $this->store($fresh, $upload, ++$position);
            }, $uploads);
            if ($slot) {
                $slot->update(['poster_ids' => [...$slot->poster_ids, ...array_column($files, 'id')]]);
            }

            return $files;
        });
    }

    public function replace(OrderItem $item, int $id, UploadedFile $upload, ?int $publication): void
    {
        $this->workflow->updateItem($item, function ($fresh) use ($id, $upload, $publication) {
            $slot = $this->gallery($fresh, $publication);
            $old = $fresh->files()->findOrFail($id);
            $owner = $slot ?? $fresh->sharedGallery();
            abort_if($slot && ! in_array($id, $slot->poster_ids, true), 404);
            $new = $this->store($fresh, $upload, $old->position);
            $captions = $owner->slide_captions ?? [];
            if (array_key_exists($id, $captions)) {
                $captions[$new->id] = $captions[$id];
                unset($captions[$id]);
            }
            $owner->update([
                'slide_captions' => $captions,
                'poster_ids' => $owner->poster_ids === null ? null : array_map(fn ($key) => $key === $id ? $new->id : $key, $owner->poster_ids),
            ]);
            if (! $fresh->publications->contains(fn ($other) => in_array($id, $other->poster_ids ?? [], true))) {
                $old->delete();
            }
            Audit::record('material.file_replaced', $fresh->order, ['old' => $id, 'new' => $new->id]);
        });
    }

    public function remove(OrderItem $item, MediaFile $file, ?int $publication = null): void
    {
        $this->workflow->updateItem($item, function (OrderItem $fresh) use ($file, $publication) {
            $slot = $this->gallery($fresh, $publication);
            $poster = $fresh->files()->whereKey($file->id)->firstOrFail();
            if ($slot) {
                abort_unless(in_array($file->id, $slot->poster_ids, true), 404);
                $slot->update(['poster_ids' => array_values(array_diff($slot->poster_ids, [$file->id]))]);
            } else {
                $single = $fresh->sharedGallery();
                if ($single->poster_ids !== null) {
                    $single->update(['poster_ids' => array_values(array_diff($single->poster_ids, [$file->id]))]);
                }
            }
            $owner = $slot ?? $single;
            $captions = $owner->slide_captions ?? [];
            unset($captions[$file->id]);
            $owner->slide_captions = $captions;
            $remaining = $slot ? $slot->poster_ids : $fresh->files()->whereKeyNot($file->id)->pluck('id')->all();
            if ($owner->multiple_captions && count($remaining) < 2) {
                $owner->multiple_captions = false;
                $caption = $captions[$remaining[0] ?? 0] ?? null;
                if ($fresh->separateContent()) {
                    $owner->caption_override = $caption;
                } else {
                    $fresh->update(['caption' => $caption]);
                    $owner->caption_override = null;
                }
            }
            $owner->save();
            if (! $fresh->publications->contains(fn ($other) => in_array($file->id, $other->poster_ids ?? [], true))) {
                $poster->delete();
            }
            Audit::record('material.file_removed', $fresh->order, ['item' => $fresh->id, 'file' => $file->id, 'publication' => $publication]);
        });
    }

    public function sort(OrderItem $item, array $ids, ?int $publication = null): void
    {
        $this->workflow->updateItem($item, function (OrderItem $fresh) use ($ids, $publication) {
            $slot = $this->gallery($fresh, $publication);
            $ids = array_map('intval', $ids);
            $current = $slot ? $slot->poster_ids : $fresh->files()->pluck('id')->all();
            abort_unless(count($ids) === count($current) && ! array_diff($current, $ids), 409);
            if ($slot) {
                $slot->update(['poster_ids' => $ids]);

                return;
            }
            $single = $fresh->sharedGallery();
            if ($single->poster_ids !== null) {
                $single->update(['poster_ids' => array_values(array_intersect($ids, $single->poster_ids))]);
            }
            $files = $fresh->files()->get()->keyBy('id');
            foreach ($ids as $position => $id) {
                $files[$id]->update(['position' => $position + 1]);
            }
        });
    }

    public function duplicate(OrderItem $target, OrderItem $source): void
    {
        $this->workflow->updateItem($target, function (OrderItem $item) use ($source) {
            abort_unless($this->workflow->canEdit($item) && $item->order_id === $source->order_id && $item->id !== $source->id, 403);
            $source = OrderItem::query()->findOrFail($source->id);
            abort_if($item->separateContent() || $source->separateContent(), 409, 'Gunakan mode satu konten untuk menyalin materi.');
            $this->gallery($item, null);
            $origin = $source->publications->first(fn ($slot) => ! $slot->invited());
            abort_unless($origin, 409, 'Item undangan tidak memiliki materi untuk disalin.');
            $origin->setRelation('item', $source);
            $files = $source->activeFiles();
            $copies = [];
            $captions = [];
            $multiple = $origin->usesSlides();
            abort_if($multiple && ! InstagramPublication::slidesEnabled(), 409, 'Caption per poster sedang dinonaktifkan.');
            $this->quota($files->count(), $item->package_snapshot['max_posters']);
            abort_if($item->files()->exists(), 409, 'Kosongkan poster pada item tujuan sebelum menyalin.');
            foreach ($files->values() as $position => $file) {
                $path = 'orders/'.$item->order_id.'/'.Str::uuid().'.'.pathinfo($file->path, PATHINFO_EXTENSION);
                $preview = $file->preview_path ? $path.'.webp' : null;
                if (! $this->disk()->copy($file->path, $path) || ($preview && ! $this->disk()->copy($file->preview_path, $preview))) {
                    throw new \RuntimeException('Salinan poster gagal dibuat.');
                }
                $copy = $item->files()->create(['path' => $path, 'preview_path' => $preview, 'name' => $file->name, 'position' => $position + 1]);
                $copies[] = $copy->id;
                $captions[$copy->id] = $origin->slideCaptions()[$file->id] ?? null;
            }
            $item->sharedGallery()->update([
                'poster_ids' => $item->content_mode === 'shared' ? $copies : null,
                'multiple_captions' => $multiple, 'slide_captions' => $captions, 'caption_override' => null,
            ]);
            $item->update(['caption' => $origin->captionForPosting(), 'customer_notes' => $source->customer_notes]);
            Audit::record('material.duplicated', $item->order, ['source' => $source->id, 'item' => $item->id]);
        });
    }

    public function insight(Publication $publication, array $data): void
    {
        $this->workflow->updateItem($publication->item, function (OrderItem $item) use ($publication, $data) {
            $slot = $item->publications()->whereKey($publication->id)->lockForUpdate()->firstOrFail();
            abort_unless($slot->status === 'published' && $item->package_snapshot['includes_insight'], 409);
            $files = $data['files'] ?? [];
            $this->quota(count($files), $item->package_snapshot['max_insight_files']);
            if (! $files) {
                throw ValidationException::withMessages(['files' => 'Unggah minimal satu screenshot insight.']);
            }
            $deadline = null;
            if (! empty($data['deadline'])) {
                $deadline = $slot->insightDeadlines()->lockForUpdate()->findOrFail($data['deadline']);
                abort_if($deadline->report()->exists(), 409, 'Tenggat ini sudah memiliki laporan. Buka laporan tersebut untuk melanjutkan.');
            }
            $insight = $slot->insights()->create([
                'insight_deadline_id' => $deadline?->id,
                'user_id' => auth()->id(), 'captured_on' => $data['captured_on'], 'notes' => $data['notes'] ?? null,
                'metrics' => [], 'released_at' => ($data['release'] ?? false) ? now() : null,
            ]);
            foreach ($files as $index => $file) {
                $this->store($item, $file, $index + 1, $insight);
            }
            if ($insight->released_at) {
                $this->recordInsightRelease($item, $insight);
            } else {
                Audit::record('insight.draft', $item->order, ['insight' => $insight->id]);
            }
        });
    }

    public function release(PublicationInsight $insight): void
    {
        $this->workflow->updateItem($insight->publication->item, function (OrderItem $item) use ($insight) {
            $fresh = PublicationInsight::query()->lockForUpdate()->findOrFail($insight->id);
            if (! $fresh->released_at) {
                if (! $fresh->files()->exists()) {
                    throw ValidationException::withMessages(['report' => 'Tambahkan screenshot sebelum menerbitkan laporan.']);
                }
                $fresh->update(['released_at' => now()]);
                $this->recordInsightRelease($item, $fresh);
            }
        });
    }

    private function recordInsightRelease(OrderItem $item, PublicationInsight $insight): void
    {
        if ($insight->insight_deadline_id) {
            $insight->deadline()->update(['released_at' => $insight->released_at]);
        } else {
            $insight->publication()->update(['insight_status' => 'available']);
        }
        $this->workflow->event($item, 'insight.released', 'Hasil posting tersedia', context: [
            'publication' => $insight->publication_id, 'insight' => $insight->id, 'deadline' => $insight->insight_deadline_id,
        ]);
    }

    public function updateInsight(PublicationInsight $insight, array $data): void
    {
        $this->workflow->updateItem($insight->publication->item, function (OrderItem $item) use ($insight, $data) {
            $fresh = PublicationInsight::query()->lockForUpdate()->findOrFail($insight->id);
            $files = $fresh->files()->get();
            $remove = $data['remove'] ?? [];
            $uploads = $data['files'] ?? [];
            abort_if(array_diff($remove, $files->pluck('id')->all()), 422);
            $remaining = $files->whereNotIn('id', $remove);
            $this->quota($remaining->count() + count($uploads), $item->package_snapshot['max_insight_files']);
            if ($remaining->isEmpty() && $uploads === []) {
                throw ValidationException::withMessages(['remove' => 'Laporan harus memiliki minimal satu screenshot.']);
            }
            if ($remove) {
                $fresh->files()->whereIn('id', $remove)->delete();
            }
            $position = (int) $remaining->max('position');
            $added = [];
            foreach ($uploads as $file) {
                $added[] = $this->store($item, $file, ++$position, $fresh)->id;
            }
            Audit::record('insight.files_updated', $item->order, ['insight' => $fresh->id, 'removed' => $remove, 'added' => $added]);
        });
    }

    public function store(OrderItem $item, UploadedFile $upload, int $position, ?PublicationInsight $insight = null): MediaFile
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($upload->getRealPath());
        $extension = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
        $info = @getimagesize($upload->getRealPath());
        if (! $extension || ! $info || $info['mime'] !== $mime || $info[0] * $info[1] > 24000000 || $upload->getSize() > config('ilb.max_file_kb') * 1024) {
            throw ValidationException::withMessages(['files' => 'Gunakan JPG, PNG atau WebP dalam batas ukuran yang ditentukan.']);
        }
        $image = @imagecreatefromstring(file_get_contents($upload->getRealPath()));
        if (! $image) {
            throw ValidationException::withMessages(['files' => 'Gambar tidak dapat dibaca.']);
        }
        $factor = min(1, 680 / max($info[0], $info[1]));
        $thumb = imagescale($image, max(1, (int) ($info[0] * $factor)), max(1, (int) ($info[1] * $factor)));
        ob_start();
        imagewebp($thumb, null, 76);
        $thumbnail = ob_get_clean();
        $key = (string) Str::uuid();
        $path = 'orders/'.$item->order_id.'/'.$key.'.'.$extension;
        $preview = 'orders/'.$item->order_id.'/'.$key.'.webp.thumb';
        $stream = fopen($upload->getRealPath(), 'rb');
        try {
            if (! $this->disk()->put($path, $stream) || ! $this->disk()->put($preview, $thumbnail)) {
                throw new \RuntimeException('Penyimpanan gambar gagal.');
            }
        } finally {
            fclose($stream);
        }

        return MediaFile::create([
            'order_item_id' => $item->id, 'publication_insight_id' => $insight?->id, 'name' => 'poster-'.$key.'.'.$extension,
            'path' => $path, 'preview_path' => $preview, 'position' => $position,
        ]);
    }

    private function quota(int $count, int $maximum): void
    {
        if ($count > $maximum) {
            throw ValidationException::withMessages(['files' => "Maksimal {$maximum} gambar untuk konten ini."]);
        }
    }
}
