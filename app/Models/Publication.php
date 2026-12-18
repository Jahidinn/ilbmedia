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
            'tag_handles' => 'array',
            'collaborators' => 'array',
            'collaborators_sent' => 'boolean',
            'multiple_captions' => 'boolean',
            'slide_captions' => 'array',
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

    public function invited(): bool
    {
        return $this->posting_method === 'invite';
    }

    public function tags(): array
    {
        return $this->tag_handles ?? ($this->participant_handle ? [$this->participant_handle] : []);
    }

    public function inviteLabel(): string
    {
        return match ($this->invite_status) {
            'sent' => 'Menunggu verifikasi admin',
            'missing' => 'Undangan belum masuk',
            'accepted' => 'Kolaborasi aktif',
            default => $this->scheduled_at ? 'Menunggu undangan' : 'Menunggu jadwal undangan',
        };
    }

    public function galleryOwner(): self
    {
        return $this->item->content_mode === 'shared' ? $this->item->sharedGallery() : $this;
    }

    public function slideCaptions(): array
    {
        return $this->galleryOwner()->slide_captions ?? [];
    }

    public function usesSlides(): bool
    {
        return ! $this->invited() && $this->galleryOwner()->multiple_captions && $this->postersForPosting()->isNotEmpty();
    }

    public function captionForPosting(): ?string
    {
        if ($this->invited()) {
            return null;
        }
        if ($this->usesSlides()) {
            return $this->slideCaptions()[$this->postersForPosting()->first()->id] ?? null;
        }

        return match ($this->item->content_mode) {
            'shared' => $this->item->caption,
            'separate' => $this->caption_override,
            default => $this->caption_override ?? $this->item->caption,
        };
    }

    public function postersForPosting(): Collection
    {
        if ($this->invited()) {
            return new Collection;
        }
        $item = $this->item;
        $source = $this->galleryOwner();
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
