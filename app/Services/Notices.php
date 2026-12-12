<?php

namespace App\Services;

use App\Jobs\DeliverNotice;
use App\Models\NotificationLog;
use App\Models\Order;

class Notices
{
    public static function send(Order $order, string $event, string $title, string $message, ?string $url = null, string $identifier = ''): void
    {
        self::queue($order, $order->customer_snapshot['email'], $event, $title, $message, $url, $identifier);
    }

    public static function queue(Order $order, string $recipient, string $event, string $title, string $message, ?string $url = null, string $identifier = ''): void
    {
        $template = Settings::get('notification_'.$event);
        if (($template['active'] ?? true) === false) {
            return;
        }
        $log = NotificationLog::createOrFirst(['dedupe_key' => hash('sha256', $order->id.'|'.$event.'|'.$identifier.'|'.$recipient)], [
            'event' => $event, 'recipient' => $recipient, 'status' => 'queued',
        ]);
        if ($log->wasRecentlyCreated) {
            DeliverNotice::dispatch($log->id, $template['title'] ?? $title, $template['body'] ?? $message, $url, $order->code)->afterCommit();
        }
    }
}
