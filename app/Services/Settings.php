<?php

namespace App\Services;

use App\Models\Setting;

class Settings
{
    public const LANDING_DEFAULTS = [
        'followers' => '490K',
        'visits' => '7 juta',
        'viewers' => '100K',
        'clients' => [],
    ];

    public static function get(string $key): array
    {
        return Setting::query()->where('key', $key)->value('value') ?? [];
    }
}
