<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Publication;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Workflow
{
    public function canEdit(OrderItem $item): bool
    {
        return $this->canAccessMaterials($item) && in_array($item->material_status, ['draft', 'revision_required'], true);
    }

    public function canAccessMaterials(OrderItem $item): bool
    {
        return in_array($item->order->payment_status, ['paid', 'no_payment_required', 'not_applicable', 'partially_refunded'], true)
            && in_array($item->verification_status, ['approved', 'not_required'], true)
            && $item->status !== 'cancelled';
    }

    public function updateItem(OrderItem $item, callable $callback): mixed
    {
        return DB::transaction(function () use ($item, $callback) {
            $order = Order::query()->lockForUpdate()->findOrFail($item->order_id);
            $fresh = OrderItem::query()->lockForUpdate()->findOrFail($item->id);
            $fresh->setRelation('order', $order);
            $result = $callback($fresh);
            $this->refreshItem($fresh);
            $this->aggregate($order);

            return $result;
        }, 3);
    }

    public function verify(OrderItem $item, bool $approved, ?string $reason): void
    {
        $this->updateItem($item, function (OrderItem $fresh) use ($approved, $reason) {
            abort_unless($fresh->status !== 'cancelled' && $fresh->verification_status === 'pending', 409);
            if (! $approved && blank($reason)) {
                throw ValidationException::withMessages(['reason' => 'Jelaskan alasan penolakan pengajuan.']);
            }
            $fresh->update(['verification_status' => $approved ? 'approved' : 'rejected', 'review_notes' => $reason]);
            $this->event($fresh, $approved ? 'verification.approved' : 'verification.rejected', $approved ? 'Pengajuan disetujui' : 'Pengajuan ditolak', $reason);
        });
    }

    public function canCancel(OrderItem $item): bool
    {
        return in_array($item->order->payment_status, ['not_applicable', 'no_payment_required'], true)
            && ! in_array($item->status, ['verification_rejected', 'cancelled'], true)
            && ! $item->publications->contains('status', 'published');
    }

    public function cancel(OrderItem $item, string $reason): void
    {
        $this->updateItem($item, function (OrderItem $fresh) use ($reason) {
            abort_unless($this->canCancel($fresh), 409, 'Item ini sudah dipublikasikan atau terkait dengan pembayaran.');
            $fresh->publications()->update(['status' => 'cancelled']);
            $fresh->update(['review_notes' => $reason, 'status' => 'cancelled']);
            $this->event($fresh, 'item.cancelled', 'Item pesanan dibatalkan', $reason);
        });
    }

    public function submit(OrderItem $item, bool $agreeInvite = false): void
    {
        $this->updateItem($item, function (OrderItem $fresh) use ($agreeInvite) {
            abort_unless($this->canEdit($fresh), 403);
            $this->initializeContent($fresh);
            $slots = $fresh->publications;
            if ($slots->isEmpty() || $slots->count() !== (int) $fresh->package_snapshot['publication_count']) {
                throw ValidationException::withMessages(['files' => 'Jumlah posting tidak sesuai paket. Hubungi admin.']);
            }
            $fresh->load('files');
            foreach ($slots as $slot) {
                $slot->setRelation('item', $fresh);
                if ($slot->invited()) {
                    if (! $agreeInvite) {
                        throw ValidationException::withMessages(['agree_invite' => 'Konfirmasikan kesediaan mengirim undangan sesuai jadwal.']);
                    }
                    if (! $slot->sender_handle || ! $slot->requested_at || ! $slot->requested_at->isFuture()) {
                        throw ValidationException::withMessages(['sender_handle' => "Lengkapi akun dan jadwal undangan ke-{$slot->sequence}."]);
                    }

                    continue;
                }
                if ($slot->usesSlides() && $slot->postersForPosting()->contains(fn ($file) => blank($slot->slideCaptions()[$file->id] ?? null))) {
                    throw ValidationException::withMessages(['slides' => "Lengkapi caption setiap poster untuk posting ke-{$slot->sequence}."]);
                }
                if ($slot->postersForPosting()->count() > $fresh->package_snapshot['max_posters']) {
                    throw ValidationException::withMessages(['files' => "Kuota gambar posting ke-{$slot->sequence} terlampaui."]);
                }
                if (blank($slot->captionForPosting()) || $slot->postersForPosting()->isEmpty()) {
                    throw ValidationException::withMessages(['caption' => "Lengkapi caption dan minimal satu poster untuk posting ke-{$slot->sequence}."]);
                }
            }
            $fresh->update(['material_status' => 'under_review']);
            $submission = [
                'agree_invite' => $agreeInvite,
                'caption' => $fresh->separateContent() || $slots->every(fn ($slot) => $slot->invited()) ? null : $fresh->caption, 'notes' => $fresh->customer_notes,
                'file_ids' => $fresh->activeFiles()->modelKeys(),
                'requests' => $slots->map(fn (Publication $slot) => [
                    'sequence' => $slot->sequence, 'requested_at' => $slot->requested_at, 'request_notes' => $slot->request_notes,
                    'caption' => $slot->captionForPosting(), 'file_ids' => $slot->postersForPosting()->modelKeys(),
                    'posting_method' => $slot->posting_method,
                    'participant_handle' => $slot->invited() ? null : $slot->participant_handle,
                    'sender' => $slot->invited() ? $slot->sender_handle : null,
                    'tags' => $slot->invited() ? [] : $slot->tags(),
                    'collaborators' => $slot->invited() ? [] : $slot->collaborators,
                    'slides' => $slot->usesSlides() ? array_intersect_key($slot->slideCaptions(), array_flip($slot->postersForPosting()->modelKeys())) : [],
                ])->all(),
            ];
            $this->event($fresh, 'material.submitted', 'Materi diterima', context: $submission);
        });
    }

    public function review(OrderItem $item, bool $approved, ?string $reason): void
    {
        $this->updateItem($item, function (OrderItem $fresh) use ($approved, $reason) {
            abort_unless($this->canAccessMaterials($fresh) && $fresh->material_status === 'under_review', 409);
            if (! $approved && blank($reason)) {
                throw ValidationException::withMessages(['reason' => 'Jelaskan perbaikan yang diperlukan.']);
            }
            $fresh->update(['material_status' => $approved ? 'approved' : 'revision_required', 'review_notes' => $reason]);
            $this->event($fresh, $approved ? 'material.approved' : 'material.revision', $approved ? 'Materi disetujui' : 'Materi perlu diperbaiki', $reason);
        });
    }

    public function draft(OrderItem $item, array $data): void
    {
        $this->updateItem($item, function (OrderItem $fresh) use ($data) {
            abort_unless($this->canEdit($fresh), 403);
            $fresh->update(array_intersect_key($data, array_flip(['caption', 'customer_notes', 'event_name', 'event_date'])));
        });
    }

    // Called under the item lock. The first gallery also supplies the shared mode.
    public function initializeContent(OrderItem $item): void
    {
        if ($item->content_mode !== null || $item->publications->count() < 2) {
            return;
        }
        $separate = $item->separateContent();
        $slots = $item->publications;
        $empty = $slots->every(fn ($slot) => $slot->poster_ids === []);
        foreach ($slots as $slot) {
            $slot->setRelation('item', $item);
            $ids = $separate || $slot->sequence === 1 ? $slot->postersForPosting()->modelKeys() : [];
            $caption = $slot->caption_override;
            if ($separate && (! $empty || $slot->sequence === 1)) {
                $caption ??= $item->caption;
            }
            $slot->update(['poster_ids' => $ids, 'caption_override' => $caption]);
        }
        $item->update(['content_mode' => $separate ? 'separate' : 'shared']);
    }

    public function contentMode(OrderItem $item, string $mode): void
    {
        $this->updateItem($item, function (OrderItem $fresh) use ($mode) {
            abort_unless($this->canEdit($fresh), 403);
            $slots = $fresh->publications;
            abort_if($slots->count() < 2 || $slots->whereIn('status', ['published', 'cancelled'])->isNotEmpty(), 409);
            $this->initializeContent($fresh);
            if ($mode === $fresh->content_mode) {
                return;
            }
            if ($mode === 'shared') {
                $source = $slots->first(fn ($slot) => ! $slot->invited());
                abort_unless($source, 409);
                $fresh->shared_gallery_sequence = $source->sequence;
                $fresh->caption = $source->caption_override;
            } else {
                $source = $fresh->sharedGallery();
                $source->update(['caption_override' => $fresh->caption]);
                // A shared gallery may still be stored on a slot now using Invite.
                // Seed an empty ILB slot without overwriting an existing draft.
                if ($source->invited()) {
                    $target = $slots->first(fn ($slot) => ! $slot->invited());
                    if ($target && ! $target->poster_ids && blank($target->caption_override)) {
                        $target->update($source->only(['poster_ids', 'caption_override', 'multiple_captions', 'slide_captions']));
                    }
                }
            }
            $fresh->update(['content_mode' => $mode]);
        });
    }

    public function publicationMaterials(OrderItem $item, Publication $publication, array $data): void
    {
        $this->updateItem($item, function (OrderItem $fresh) use ($publication, $data) {
            abort_unless($this->canEdit($fresh), 403);
            $slot = $fresh->publications()->lockForUpdate()->findOrFail($publication->id);
            abort_if(in_array($slot->status, ['published', 'cancelled'], true), 409);
            abort_if($slot->invited(), 409);
            $accounts = InstagramPublication::accounts($fresh, $data);
            if ($fresh->publications->count() > 1) {
                $this->initializeContent($fresh);
                abort_unless($data['poster_mode'] === 'gallery', 422);
                abort_if(isset($data['caption_override']) && ! $fresh->separateContent(), 409);
                $changes = $accounts;
                if ($fresh->separateContent()) {
                    $changes['caption_override'] = $data['caption_override'] ?? null;
                }
                $slot->update($changes);

                return;
            }
            abort_if($data['poster_mode'] === 'gallery', 422);
            $ids = $data['poster_mode'] === 'select' ? array_map('intval', $data['poster_ids'] ?? []) : null;
            if ($ids !== null && (empty($ids) || array_diff($ids, $fresh->files()->pluck('id')->all()))) {
                throw ValidationException::withMessages(['poster_ids' => 'Pilih minimal satu poster dari item ini.']);
            }
            $slot->update([
                'caption_override' => $data['caption_override'] ?? null,
                'poster_ids' => $ids,
                ...$accounts,
            ]);
        });
    }

    public function markParticipantTagged(Publication $publication, bool $tagged): void
    {
        $this->updateItem($publication->item, function (OrderItem $item) use ($publication, $tagged) {
            $slot = $item->publications()->lockForUpdate()->findOrFail($publication->id);
            abort_unless($this->canAccessMaterials($item) && ! $slot->invited() && $slot->status === 'published' && $slot->participant_handle, 409);
            if ($slot->participant_tagged !== $tagged) {
                $slot->update(['participant_tagged' => $tagged]);
                Audit::record('publication.participant_tag_updated', $item->order, ['publication' => $slot->id, 'tagged' => $tagged]);
            }
        });
    }

    public function schedule(Publication $publication, array $data, bool $confirmed): void
    {
        $this->updateItem($publication->item, function (OrderItem $item) use ($publication, $data, $confirmed) {
            $slot = $item->publications()->whereKey($publication->id)->lockForUpdate()->firstOrFail();
            abort_if(in_array($slot->status, ['published', 'cancelled'], true), 409);
            abort_unless($confirmed ? $this->canAccessMaterials($item) && $item->material_status === 'approved' : $this->canEdit($item) && ($slot->invited() || $item->package_snapshot['allow_schedule_request']), 403);
            $settings = $this->scheduleSettings();
            $at = $this->validateTime($data['date'], $data['time'], $slot, $settings);
            if ($confirmed) {
                $day = $at->copy()->timezone(config('ilb.timezone'))->toDateString();
                DB::table('sequences')->insertOrIgnore(['name' => 'schedule:'.$day, 'value' => 0]);
                DB::table('sequences')->where('name', 'schedule:'.$day)->lockForUpdate()->first();
                $this->checkCapacity($at, $slot, $settings, true);
                $changed = $slot->scheduled_at !== null;
                if ($changed && $slot->invited() && ! $slot->scheduled_at->equalTo($at)) {
                    $slot->fill(['invite_status' => null, 'invite_url' => null, 'invite_note' => null]);
                }
                $slot->update(['scheduled_at' => $at, 'status' => 'scheduled', 'assigned_to' => $data['assigned_to'] ?? auth()->id(), 'admin_notes' => $data['notes'] ?? null]);
                $title = $slot->invited() ? 'Jadwal undangan' : 'Jadwal posting';
                $this->event($item, $changed ? 'schedule.changed' : 'schedule.confirmed', $title.($changed ? ' diubah' : ' dikonfirmasi'), $at->copy()->timezone(config('ilb.timezone'))->format('d/m/Y H:i').' WIB', ['publication' => $slot->id]);
            } else {
                $this->checkCapacity($at, $slot, $settings);
                $slot->update(['requested_at' => $at, 'request_notes' => $data['notes'] ?? null]);
            }
        });
    }

    public function available(Publication $slot, array $data): void
    {
        abort_unless($this->canEdit($slot->item) && ($slot->invited() || $slot->item->package_snapshot['allow_schedule_request']), 403);
        $settings = $this->scheduleSettings();
        $at = $this->validateTime($data['date'], $data['time'], $slot, $settings);
        $this->checkCapacity($at, $slot, $settings);
    }

    public function scheduleOptions(): array
    {
        $settings = $this->scheduleSettings();

        return array_intersect_key($settings, array_flip(['opens', 'closes', 'interval', 'days', 'holidays'])) + [
            'earliest' => now(config('ilb.timezone'))->addHours((int) $settings['lead_hours'])->format('Y-m-d H:i:s'),
        ];
    }

    private function scheduleSettings(): array
    {
        return Settings::get('schedule') + ['opens' => '08:00', 'closes' => '22:00', 'days' => [1, 2, 3, 4, 5, 6, 7], 'holidays' => [], 'lead_hours' => 24, 'interval' => 30, 'capacity' => 15, 'allow_conflicts' => false];
    }

    private function validateTime(string $date, string $time, Publication $slot, array $settings): Carbon
    {
        $local = Carbon::createFromFormat('!Y-m-d H:i', $date.' '.$time, config('ilb.timezone'));
        [$openHour, $openMinute] = array_map('intval', explode(':', $settings['opens']));
        $minutes = $local->hour * 60 + $local->minute - $openHour * 60 - $openMinute;
        $alreadySet = $slot->scheduled_at?->equalTo($local);
        if (! $alreadySet && ($local->lessThan(now()->addHours((int) $settings['lead_hours'])) || $time < $settings['opens'] || $time > $settings['closes']
            || ! in_array($local->dayOfWeekIso, array_map('intval', $settings['days']), true)
            || in_array($date, $settings['holidays'], true) || $minutes % max(1, $settings['interval']) !== 0)) {
            throw ValidationException::withMessages(['time' => 'Pilih waktu sesuai hari kerja, interval, dan waktu minimum pemesanan.']);
        }

        return $local->utc();
    }

    private function checkCapacity(Carbon $at, Publication $slot, array $settings, bool $lock = false): void
    {
        $start = $at->copy()->timezone(config('ilb.timezone'))->startOfDay()->utc();
        $query = Publication::query()->whereKeyNot($slot->id)->whereIn('status', ['scheduled', 'published'])
            ->where('scheduled_at', '>=', $start)->where('scheduled_at', '<', $start->copy()->addDay());
        $booked = ($lock ? $query->lockForUpdate() : $query)->get(['id', 'scheduled_at']);
        if ($booked->count() >= $settings['capacity'] || (! $settings['allow_conflicts'] && $booked->contains(fn ($row) => $row->scheduled_at->equalTo($at)))) {
            throw ValidationException::withMessages(['time' => 'Slot ini penuh. Pilih waktu lain.']);
        }
    }

    public function publish(Publication $publication, string $url, ?string $notes): void
    {
        InstagramPublication::checkUrl($url);
        $this->updateItem($publication->item, function (OrderItem $item) use ($publication, $url, $notes) {
            $slot = $item->publications()->whereKey($publication->id)->lockForUpdate()->firstOrFail();
            abort_unless($this->canAccessMaterials($item) && $item->material_status === 'approved' && $slot->status === 'scheduled', 409);
            if ($slot->invited()) {
                abort_unless($slot->invite_status === 'sent', 409, 'Pengirim belum mengonfirmasi undangan.');
                $slot->invite_status = 'accepted';
            }
            $publishedAt = now();
            $slot->update([
                'status' => 'published', 'instagram_url' => $url, 'published_at' => $publishedAt,
                'published_by' => auth()->id(), 'admin_notes' => $notes ?? $slot->admin_notes,
                'insight_due_at' => $item->package_snapshot['includes_insight'] ? $publishedAt->copy()->addHours($item->package_snapshot['insight_due_hours']) : null,
            ]);
            if ($item->package_snapshot['includes_insight']) {
                foreach ($item->package_snapshot['additional_insight_hours'] ?? [] as $hours) {
                    $slot->insightDeadlines()->create([
                        'offset_hours' => $hours, 'due_at' => $publishedAt->copy()->addHours($hours),
                    ]);
                }
            }
            $this->event($item, 'publication.published', $slot->invited() ? 'Kolaborasi aktif' : 'Postingan telah terbit', $url, ['publication' => $slot->id]);
        });
    }

    public function refreshItem(OrderItem $item): void
    {
        $slots = $item->publications()->withExists(['insightDeadlines as has_open_insight_deadlines' => fn ($query) => $query->whereNull('released_at')])->get()->where('status', '!=', 'cancelled');
        $material = $item->material_status;
        $status = match (true) {
            $item->status === 'cancelled', $item->order->payment_status === 'refunded' => 'cancelled',
            in_array($item->order->payment_status, ['pending', 'expired', 'failed', 'late_paid_review'], true) => 'pending_payment',
            $item->verification_status === 'rejected' => 'verification_rejected',
            in_array($item->verification_status, ['pending', 'awaiting_payment'], true) => 'pending_verification',
            $material === 'draft' => 'awaiting_material',
            $material !== 'approved' => $material,
            $slots->isNotEmpty() && $slots->every(fn ($slot) => $slot->status === 'published' && in_array($slot->insight_status, ['available', 'not_required'], true) && ! $slot->has_open_insight_deadlines) => 'completed',
            $slots->isNotEmpty() && $slots->every(fn ($slot) => $slot->status === 'published') => 'published',
            $slots->contains(fn ($slot) => in_array($slot->status, ['scheduled', 'published'], true)) => 'scheduled',
            default => 'approved',
        };
        if ($status !== $item->status) {
            Audit::record('item.status', $item->order, ['item' => $item->id, 'from' => $item->status, 'to' => $status]);
            $item->update(['status' => $status]);
        }
    }

    public function aggregate(Order $order): void
    {
        $items = $order->items()->pluck('status');
        if ($items->isEmpty()) {
            return;
        }
        $active = $items->diff(['cancelled', 'verification_rejected']);
        $status = match (true) {
            $active->isEmpty() => $items->contains('verification_rejected') ? 'verification_rejected' : 'cancelled',
            $active->every(fn ($status) => $status === 'completed') => 'completed',
            $active->unique()->count() === 1 => $active->first(),
            default => 'in_progress',
        };
        if ($status !== $order->status) {
            Audit::record('order.status', $order, ['from' => $order->status, 'to' => $status]);
            $order->update(['status' => $status]);
            if ($status === 'completed') {
                Notices::send($order, 'order.completed', 'Pesanan selesai', 'Seluruh publikasi yang termasuk dalam pesanan Anda telah selesai.', route('track'));
            }
        }
    }

    public function event(OrderItem $item, string $event, string $title, ?string $notes = null, array $context = []): void
    {
        Audit::record($event, $item->order, $context + ['item' => $item->id, 'notes' => $notes]);
        if ($event === 'material.submitted' && ($operations = config('ilb.operations_email'))) {
            Notices::queue($item->order, $operations, 'material.new_admin', 'Materi baru', $item->event_name, route('filament.admin.pages.orders'), (string) Str::uuid());
        }
        Notices::send($item->order, $event, $title, $notes ?: $title.'.', route('track'), (string) Str::uuid());
    }
}
