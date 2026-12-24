<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class Labels
{
    public static function rupiah(int $amount): string
    {
        return 'Rp'.number_format($amount, 0, ',', '.');
    }

    public static function status(?string $status): string
    {
        return match ($status) {
            'pending', 'pending_payment' => 'Menunggu pembayaran',
            'pending_verification' => 'Menunggu verifikasi',
            'verification_rejected', 'rejected' => 'Pengajuan ditolak',
            'awaiting_material' => 'Lengkapi materi',
            'draft' => 'Draf',
            'under_review' => 'Materi sedang diperiksa',
            'revision_required' => 'Perlu perbaikan',
            'approved' => 'Disetujui',
            'pending_schedule' => 'Menunggu jadwal',
            'scheduled' => 'Terjadwal',
            'published' => 'Sudah diposting',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
            'available' => 'Tersedia',
            'overdue' => 'Terlambat',
            'paid' => 'Lunas',
            'unpaid' => 'Belum lunas',
            'no_payment_required' => 'Tanpa pembayaran',
            'not_applicable', 'not_required' => 'Tidak diperlukan',
            'expired' => 'Kedaluwarsa',
            'failed' => 'Gagal',
            'late_paid_review' => 'Pembayaran sedang diperiksa',
            'refunded' => 'Dana dikembalikan',
            'partially_refunded' => 'Dana dikembalikan sebagian',
            'in_progress' => 'Sedang diproses',
            default => ucfirst(str_replace('_', ' ', $status ?? '')),
        };
    }

    public static function date(?\DateTimeInterface $date): string
    {
        return $date ? Carbon::instance($date)->timezone(config('ilb.timezone'))->locale('id')->translatedFormat('d M Y, H:i').' WIB' : '—';
    }

    public static function adminContactUrl(): string
    {
        return self::whatsapp(Settings::get('contact')) ?? route('contact');
    }

    public static function whatsapp(array $settings, ?string $code = null, ?string $event = null): ?string
    {
        if (($settings['active'] ?? true) === false) {
            return null;
        }
        try {
            $number = ltrim(Identity::phone(filled($settings['whatsapp'] ?? null) ? $settings['whatsapp'] : '6285166980701'), '+');
        } catch (ValidationException) {
            return null;
        }
        $message = strtr($settings['message'] ?? 'Halo Admin ILB Media, saya ingin bertanya tentang media partner.', ['{order_code}' => $code ?? '', '{event_name}' => $event ?? '']);

        return 'https://wa.me/'.$number.'?text='.rawurlencode($message);
    }
}
