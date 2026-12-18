<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    // Only public portal routes use this session alias. Authorization is checked separately.
    public function getPortalKeyAttribute(): string
    {
        $key = 'order_links.'.$this->getKey();

        return session()->remember($key, fn () => bin2hex(random_bytes(24)));
    }

    public function resolveRouteBinding($value, $field = null)
    {
        if ($field !== 'portal_key') {
            return parent::resolveRouteBinding($value, $field);
        }

        $id = array_search($value, session('order_links', []), true);

        return $id === false ? null : static::find($id);
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    protected $attributes = ['access_version' => 1];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'customer_snapshot' => 'array',
            'totals' => 'array',
            'voucher_snapshot' => 'array',
            'paid_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(PaymentAttempt::class);
    }

    public function canDownloadCustomerDocument(): bool
    {
        return ($this->type !== 'paid' || $this->paid_at !== null) && $this->invoice !== null;
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }

    public function history(): HasMany
    {
        return $this->hasMany(ActivityLog::class)->latest();
    }
}
