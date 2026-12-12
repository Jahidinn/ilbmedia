<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Promotion extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'eligible_packages' => 'array',
            'bundle' => 'array',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
            'is_public' => 'boolean',
            'allow_stacking' => 'boolean',
            'allow_voucher' => 'boolean',
            'new_customers_only' => 'boolean',
        ];
    }
}
