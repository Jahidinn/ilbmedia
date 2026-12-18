<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderItem extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'package_snapshot' => 'array',
            'pricing' => 'array',
            'verification_data' => 'array',
            'event_date' => 'date',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function publications(): HasMany
    {
        return $this->hasMany(Publication::class)->orderBy('sequence');
    }

    public function separateContent(): bool
    {
        if ($this->content_mode !== null) {
            return $this->content_mode === 'separate';
        }

        return $this->publications->count() > 1 && $this->publications->contains(
            fn (Publication $slot) => $slot->poster_ids !== null || filled($slot->caption_override)
        );
    }

    // Keep the same gallery when a customer changes only the posting method.
    public function sharedGallery(): Publication
    {
        return $this->publications->firstWhere('sequence', $this->shared_gallery_sequence ?? 1)
            ?? $this->publications->firstOrFail();
    }

    public function activeFiles(): Collection
    {
        $files = new Collection;
        foreach ($this->publications as $slot) {
            $slot->setRelation('item', $this);
            $files = $files->merge($slot->postersForPosting());
        }

        return $files;
    }

    public function files(): HasMany
    {
        return $this->hasMany(MediaFile::class)->whereNull('publication_insight_id')->orderBy('position');
    }
}
