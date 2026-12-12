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
        return $this->caption_override ?? $this->item->caption;
    }

    public function postersForPosting(): Collection
    {
        $files = $this->item->files;

        return $this->poster_ids === null ? $files : $files->whereIn('id', $this->poster_ids)->values();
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
