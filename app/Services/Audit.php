<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Order;

class Audit
{
    public static function record(string $action, ?Order $order = null, array $context = []): void
    {
        ActivityLog::create([
            'action' => $action,
            'order_id' => $order?->id,
            'user_id' => auth()->id(),
            'context' => $context,
        ]);
    }
}
