<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Package extends Model
{
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'allow_ilb' => 'boolean',
            'allow_invite' => 'boolean',
            'benefits' => 'array',
            'requirements' => 'array',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'allow_schedule_request' => 'boolean',
            'requires_verification' => 'boolean',
            'includes_insight' => 'boolean',
            'additional_insight_hours' => 'array',
            'insight_metrics_required' => 'boolean',
        ];
    }
}
