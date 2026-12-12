<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PublicationInsight extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'metrics' => 'array',
            'captured_on' => 'date',
            'released_at' => 'datetime',
        ];
    }

    public function publication(): BelongsTo
    {
        return $this->belongsTo(Publication::class);
    }

    public function deadline(): BelongsTo
    {
        return $this->belongsTo(PublicationInsightDeadline::class, 'insight_deadline_id');
    }

    public function files(): HasMany
    {
        return $this->hasMany(MediaFile::class)->orderBy('position');
    }
}
