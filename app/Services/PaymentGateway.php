<?php

namespace App\Services;

use App\Models\PaymentAttempt;

class PaymentGateway
{
    public function driver(?PaymentAttempt $attempt = null): Midtrans|Xendit
    {
        return match ($attempt?->provider ?? config('ilb.payment_provider')) {
            'midtrans' => app(Midtrans::class),
            'xendit' => app(Xendit::class),
            default => abort(503, 'Penyedia pembayaran belum dikonfigurasi.'),
        };
    }
}
