<?php

namespace App\Services;

use App\Models\OrderItem;
use App\Models\Publication;
use Illuminate\Validation\ValidationException;

class InstagramPublication
{
    public function __construct(private Workflow $workflow) {}

    public static function account(): string
    {
        return strtolower(ltrim(Settings::get('contact')['instagram'] ?? '', '@')) ?: 'info.lomba.beasiswa';
    }

    public static function slidesEnabled(): bool
    {
        return Settings::get('contact')['multiple_captions'] ?? true;
    }

    public function canChangeMethod(OrderItem $item): bool
    {
        return $this->workflow->canAccessMaterials($item)
            && in_array($item->material_status, ['under_review', 'approved'], true)
            && ($item->package_snapshot['allow_ilb'] ?? true) && ($item->package_snapshot['allow_invite'] ?? true)
            && $item->publications->every(fn ($slot) => $slot->status === 'pending_schedule');
    }

    public function method(OrderItem $item, Publication $publication, string $method, bool $all, bool $resubmit): void
    {
        $this->workflow->updateItem($item, function ($fresh) use ($publication, $method, $all, $resubmit) {
            if ($resubmit) {
                abort_unless($this->canChangeMethod($fresh), 403);
                $fresh->update(['material_status' => 'draft']);
                $this->workflow->event($fresh, 'material.reopened', 'Metode publikasi diubah', 'Kirim kembali materi untuk ditinjau.', ['publication' => $publication->id]);
            } else {
                abort_unless($this->workflow->canEdit($fresh), 403);
            }
            abort_unless($fresh->package_snapshot['allow_'.$method] ?? true, 403);
            $this->workflow->initializeContent($fresh);
            $slots = $fresh->publications()->when(! $all, fn ($q) => $q->whereKey($publication->id))->lockForUpdate()->get();
            abort_if($slots->isEmpty(), 404);
            foreach ($slots as $slot) {
                abort_unless($slot->status === 'pending_schedule', 409);
                abort_if($resubmit && $slot->posting_method === $method, 409);
                if ($method === 'ilb' && ! $fresh->package_snapshot['allow_schedule_request']) {
                    $slot->fill(['requested_at' => null, 'request_notes' => null]);
                }
                $slot->update(['posting_method' => $method]);
            }
        });
    }

    private static function handles(?string $input, int $limit, string $field): array
    {
        $values = preg_split('/[\s,;]+/', strtolower($input ?? ''), -1, PREG_SPLIT_NO_EMPTY);
        $handles = [];
        foreach ($values as $value) {
            if (! preg_match('/^@?([a-z0-9._]{1,30})$/D', $value, $matches)) {
                throw ValidationException::withMessages([$field => 'Gunakan username Instagram, pisahkan akun dengan koma.']);
            }
            $handles[] = $matches[1];
        }
        if (count($handles) > $limit || count(array_unique($handles)) !== count($handles)) {
            throw ValidationException::withMessages([$field => "Maksimal {$limit} akun tanpa duplikat."]);
        }

        return $handles;
    }

    public static function accounts(OrderItem $item, array $data): array
    {
        $tags = self::handles($data['participant_handle'] ?? null, $item->package_snapshot['max_tags'] ?? 5, 'participant_handle');
        $partners = self::handles($data['collaborators'] ?? null, $item->package_snapshot['max_collaborators'] ?? 2, 'collaborators');
        if ($partners && in_array(self::account(), $partners, true)) {
            throw ValidationException::withMessages(['collaborators' => 'ILB Media tidak dapat mengundang akunnya sendiri.']);
        }
        if (array_intersect($tags, $partners)) {
            throw ValidationException::withMessages(['collaborators' => 'Pilih tag atau kolaborator untuk akun yang sama.']);
        }

        return ['participant_handle' => $tags[0] ?? null, 'tag_handles' => $tags, 'collaborators' => $partners];
    }

    public function sender(OrderItem $item, Publication $publication, array $data): void
    {
        $this->workflow->updateItem($item, function ($fresh) use ($publication, $data) {
            abort_unless($this->workflow->canEdit($fresh), 403);
            $slot = $fresh->publications()->findOrFail($publication->id);
            abort_unless($slot->invited() && $slot->status === 'pending_schedule', 409);
            if ($data['sender_handle'] === null) {
                $slot->update(['sender_handle' => null]);

                return;
            }
            $sender = self::handles($data['sender_handle'], 1, 'sender_handle')[0] ?? null;
            if (! $sender || $sender === self::account()) {
                throw ValidationException::withMessages(['sender_handle' => 'Masukkan akun pengirim milik Anda.']);
            }
            $slot->update(['sender_handle' => $sender]);
        });
    }

    public function slides(OrderItem $item, Publication $publication, array $data): void
    {
        $this->workflow->updateItem($item, function ($fresh) use ($publication, $data) {
            abort_unless($this->workflow->canEdit($fresh), 403);
            $this->workflow->initializeContent($fresh);
            $owner = $fresh->publications->findOrFail($publication->id);
            abort_if(! $fresh->separateContent() && ! $owner->is($fresh->sharedGallery()), 409);
            $active = $fresh->separateContent() ? $owner : $fresh->publications->first(fn ($p) => ! $p->invited());
            abort_if(! $active || $active->invited(), 409);
            $active->setRelation('item', $fresh);
            $ids = $fresh->publications->count() === 1 ? $fresh->files->modelKeys() : $active->postersForPosting()->modelKeys();
            $captions = $data['slides'] ?? [];
            $multiple = $data['caption_mode'] === 'multiple';
            if (array_diff(array_keys($captions), $ids) || ($multiple && count($ids) < 2)) {
                throw ValidationException::withMessages(['slides' => 'Galeri berubah. Muat ulang sebelum menyimpan caption.']);
            }
            abort_if($multiple && ! self::slidesEnabled() && ! $owner->multiple_captions, 403);
            $owner->update(['multiple_captions' => $multiple, 'slide_captions' => array_replace($owner->slide_captions ?? [], $captions)]);
        });
    }

    public static function checkUrl(string $url): void
    {
        if (! Identity::httpsHost($url, ['instagram.com', 'www.instagram.com'])
            || ! preg_match('~^/(p|reel|tv)/[A-Za-z0-9_-]+/?$~D', parse_url($url, PHP_URL_PATH) ?? '')) {
            throw ValidationException::withMessages(['instagram_url' => 'Masukkan tautan postingan atau Reel Instagram yang valid.']);
        }
    }

    public function invitation(Publication $publication, bool $sent, ?string $value): void
    {
        $this->workflow->updateItem($publication->item, function ($item) use ($publication, $sent, $value) {
            $slot = $item->publications()->lockForUpdate()->findOrFail($publication->id);
            abort_unless($this->workflow->canAccessMaterials($item) && $item->material_status === 'approved'
                && $slot->invited() && $slot->status === 'scheduled', 409);
            abort_if(! $slot->scheduled_at || $slot->scheduled_at->isFuture(), 409, 'Tunggu hingga jadwal undangan.');
            if ($sent) {
                abort_if($slot->invite_status === 'sent', 409, 'Undangan sudah dikonfirmasi.');
                if ($value !== null) {
                    self::checkUrl($value);
                }
            } elseif (blank($value)) {
                throw ValidationException::withMessages(['notes' => 'Jelaskan perbaikan yang diperlukan.']);
            }
            $slot->update(['invite_status' => $sent ? 'sent' : 'missing', 'invite_url' => $sent ? $value : null, 'invite_note' => $sent ? null : $value]);
            $this->workflow->event($item, 'invite.'.$slot->invite_status, $sent ? 'Undangan dikirim, menunggu verifikasi' : 'Periksa kembali undangan Instagram', $value, ['publication' => $slot->id]);
        });
    }

    public function confirmOutgoing(Publication $publication, bool $sent): void
    {
        $this->workflow->updateItem($publication->item, function ($item) use ($publication, $sent) {
            $slot = $item->publications()->lockForUpdate()->findOrFail($publication->id);
            abort_unless($this->workflow->canAccessMaterials($item) && ! $slot->invited() && $slot->status === 'published' && $slot->collaborators, 409);
            if ($slot->collaborators_sent === $sent) {
                return;
            }
            $slot->update(['collaborators_sent' => $sent]);
            Audit::record('publication.collaborators', $item->order, ['publication' => $slot->id, 'sent' => $slot->collaborators_sent]);
        });
    }
}
