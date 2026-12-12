<?php

namespace App\Models;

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

    public function files(): HasMany
    {
        return $this->hasMany(MediaFile::class)->whereNull('publication_insight_id')->orderBy('position');
    }
}
