<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Publication extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'poster_ids' => 'array',
            'participant_tagged' => 'boolean',
            'requested_at' => 'datetime',
            'scheduled_at' => 'datetime',
            'published_at' => 'datetime',
            'insight_due_at' => 'datetime',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }

    public function captionForPosting(): ?string
    {
        return match ($this->item->content_mode) {
            'shared' => $this->item->caption,
            'separate' => $this->caption_override,
            default => $this->caption_override ?? $this->item->caption,
        };
    }

    public function postersForPosting(): Collection
    {
        $item = $this->item;
        $source = $item->content_mode === 'shared' ? $item->publications->first() : $this;
        $ids = $source->poster_ids;
        if ($ids === null) {
            return $item->files;
        }
        // Recover a legacy unassigned gallery when the old selector was still empty.
        if ($item->content_mode === null && $source->sequence === 1 && ! $ids
            && $item->publications->every(fn ($slot) => $slot->poster_ids === [])) {
            return $item->files;
        }

        return $item->files->whereIn('id', $ids)->sortBy(fn ($file) => array_search($file->id, $ids))->values();
    }

    public function insights(): HasMany
    {
        return $this->hasMany(PublicationInsight::class);
    }

    public function insightDeadlines(): HasMany
    {
        return $this->hasMany(PublicationInsightDeadline::class)->orderBy('due_at');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }
}
