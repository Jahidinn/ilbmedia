<?php

namespace App\Jobs;

use App\Models\NotificationLog;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class DeliverNotice implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public array $backoff = [30, 120, 300];

    public function __construct(public int $logId, public string $title, public string $message, public ?string $url, public string $orderCode) {}

    public function middleware(): array
    {
        return [(new WithoutOverlapping('notice:'.$this->logId))->expireAfter(120)];
    }

    public function handle(): void
    {
        $log = NotificationLog::findOrFail($this->logId);
        if ($log->status === 'sent') {
            return;
        }
        Mail::send('site.email', ['notice' => $this], fn ($mail) => $mail->to($log->recipient)->subject($this->title));
        $log->update(['status' => 'sent']);
    }

    public function failed(): void
    {
        $failed = NotificationLog::whereKey($this->logId)->where('status', 'queued')->update(['status' => 'failed']);
        if ($failed) {
            Log::error('ilb.notification.delivery_failed', ['notification_id' => $this->logId]);
        }
    }
}
