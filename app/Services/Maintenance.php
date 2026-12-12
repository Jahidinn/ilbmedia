<?php

namespace App\Services;

use App\Models\AdminSession;
use App\Models\DiscountUsage;
use App\Models\Order;
use App\Models\OrderAccessToken;
use App\Models\Publication;
use App\Models\PublicationInsightDeadline;
use Illuminate\Support\Facades\DB;

class Maintenance
{
    public function run(): void
    {
        AdminSession::where('last_seen_at', '<', now()->subMinutes(max(10080, (int) config('session.lifetime') + 1440)))->delete();
        OrderAccessToken::where('expires_at', '<', now()->subDays(7))->delete();
        Order::where('type', 'paid')->where('payment_status', 'pending')->where('created_at', '<', now()->subHours(2))
            ->whereDoesntHave('attempts', fn ($q) => $q->whereNotIn('status', ['rejected', 'expired']))->chunkById(100, function ($orders) {
                foreach ($orders as $order) {
                    DB::transaction(function () use ($order) {
                        $current = Order::lockForUpdate()->findOrFail($order->id);
                        if ($current->payment_status === 'pending' && ! $current->attempts()->whereNotIn('status', ['rejected', 'expired'])->exists()) {
                            $current->update(['payment_status' => 'expired']);
                            DiscountUsage::where('order_id', $current->id)->where('status', 'reserved')->update(['status' => 'released']);
                            Audit::record('order.payment_abandoned', $current);
                        }
                    }, 3);
                }
            });

        Publication::where('status', 'published')->where('insight_status', 'pending')->where('insight_due_at', '<', now())->update(['insight_status' => 'overdue']);
        $schedule = Settings::get('schedule');
        $lookAhead = $schedule['reminder_minutes'] ?? 30;
        $grace = $schedule['grace_minutes'] ?? 15;
        Publication::where('status', 'scheduled')->where('scheduled_at', '<=', now()->addMinutes($lookAhead))->with('item.order', 'assignee')
            ->chunkById(100, function ($slots) use ($grace) {
                foreach ($slots as $slot) {
                    $late = $slot->scheduled_at->lessThan(now()->subMinutes($grace));
                    $this->adminNotice($slot, $late ? 'posting.overdue' : 'posting.reminder', $late ? 'Posting terlambat' : 'Jadwal posting mendekat');
                }
            });
        Publication::where('status', 'published')->whereIn('insight_status', ['pending', 'overdue'])->where('insight_due_at', '<=', now()->addHours(168))
            ->with('item.order', 'assignee')->chunkById(100, function ($slots) {
                foreach ($slots as $slot) {
                    $late = $slot->insight_due_at->isPast();
                    $hours = $slot->item->package_snapshot['insight_reminder_hours'] ?? 12;
                    if (! $late && ($hours === 0 || $slot->insight_due_at->gt(now()->addHours($hours)))) {
                        continue;
                    }
                    $this->adminNotice($slot, $late ? 'insight.overdue' : 'insight.reminder', $late ? 'Insight terlambat' : 'Deadline insight mendekat');
                }
            });

        PublicationInsightDeadline::whereNull('released_at')->where('due_at', '<=', now()->addHours(168))
            ->whereHas('publication.item.order', fn ($query) => $query->whereNotIn('payment_status', ['refunded']))
            ->with('publication.item.order', 'publication.assignee')->chunkById(100, function ($deadlines) {
                foreach ($deadlines as $deadline) {
                    $slot = $deadline->publication;
                    $late = $deadline->due_at->isPast();
                    $hours = $slot->item->package_snapshot['insight_reminder_hours'] ?? 12;
                    if (! $late && ($hours === 0 || $deadline->due_at->gt(now()->addHours($hours)))) {
                        continue;
                    }
                    $event = $late ? 'insight.overdue' : 'insight.reminder';
                    $this->adminNotice($slot, $event, $deadline->label().($late ? ' terlambat' : ' mendekati tenggat'), 'deadline-'.$deadline->id);
                }
            });
    }

    private function adminNotice(Publication $slot, string $event, string $title, ?string $subject = null): void
    {
        $assignee = $slot->assignee;
        $recipient = $assignee?->canDo('operations') ? $assignee->email : config('ilb.operations_email');
        if ($recipient) {
            Notices::queue($slot->item->order, $recipient, $event, $title, $slot->item->event_name.' · Posting ke-'.$slot->sequence, route('filament.admin.pages.posting-center'), $slot->id.'|'.($subject ?? $slot->scheduled_at?->timestamp ?? 0));
        }
    }
}
