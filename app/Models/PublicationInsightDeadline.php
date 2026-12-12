<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PublicationInsightDeadline extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['due_at' => 'datetime', 'released_at' => 'datetime'];
    }

    public function publication(): BelongsTo
    {
        return $this->belongsTo(Publication::class);
    }

    public function report(): HasOne
    {
        return $this->hasOne(PublicationInsight::class, 'insight_deadline_id');
    }

    public function label(): string
    {
        return 'Laporan +'.$this->offset_hours.' jam';
    }
}
