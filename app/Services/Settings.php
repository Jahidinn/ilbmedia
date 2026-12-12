<?php

namespace App\Services;

use App\Models\Setting;

class Settings
{
    public static function get(string $key): array
    {
        return Setting::query()->where('key', $key)->value('value') ?? [];
    }
}
