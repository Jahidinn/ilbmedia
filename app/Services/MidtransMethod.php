<?php

namespace App\Services;

use App\Models\PaymentAttempt;

class MidtransMethod
{
    public const LABELS = [
        'QRIS' => 'QRIS',
        'BCA_VA' => 'BCA Virtual Account',
        'BNI_VA' => 'BNI Virtual Account',
        'BRI_VA' => 'BRI Virtual Account',
        'CIMB_VA' => 'CIMB Niaga Virtual Account',
        'PERMATA_VA' => 'Permata Virtual Account',
        'MANDIRI_BILL' => 'Mandiri Bill Payment',
        'GOPAY' => 'GoPay',
        'SHOPEEPAY' => 'ShopeePay',
    ];

    // https://github.com/veritrans/logo/tree/782a5b1a9a1f1edcdcd488bc292a077b69eaae0e/logo
    public const LOGOS = [
        'QRIS' => 'qris',
        'GOPAY' => 'gopay_landscape',
        'SHOPEEPAY' => 'shopeepay',
        'BCA_VA' => 'bca',
        'BNI_VA' => 'bni',
        'BRI_VA' => 'bri',
        'CIMB_VA' => 'cimbniaga',
        'PERMATA_VA' => 'permata_bank',
        'MANDIRI_BILL' => 'mandiri',
    ];

    public static function refundable(string $channel): bool
    {
        return in_array($channel, ['QRIS', 'GOPAY', 'SHOPEEPAY'], true);
    }

    private static function type(string $channel): string
    {
        return match ($channel) {
            'BCA_VA', 'BNI_VA', 'BRI_VA', 'CIMB_VA', 'PERMATA_VA' => 'bank_transfer',
            'MANDIRI_BILL' => 'echannel',
            'QRIS', 'GOPAY', 'SHOPEEPAY' => strtolower($channel),
            default => abort(422, 'Metode pembayaran tidak tersedia.'),
        };
    }

    public static function charge(PaymentAttempt $attempt, string $returnUrl): array
    {
        $type = self::type($attempt->channel);

        $duration = $attempt->settlement_details['expiry_minutes'] ?? null;
        $expiry = $duration ? ['custom_expiry' => ['expiry_duration' => $duration, 'unit' => 'minute']] : [];

        return $expiry + [
            'payment_type' => $type,
            'transaction_details' => ['order_id' => $attempt->reference, 'gross_amount' => $attempt->amount],
        ] + match ($type) {
            'bank_transfer' => ['bank_transfer' => ['bank' => self::bank($attempt->channel)]],
            'echannel' => ['echannel' => ['bill_info1' => 'Pembayaran:', 'bill_info2' => 'ILB Media']],
            'gopay' => ['gopay' => ['enable_callback' => true, 'callback_url' => $returnUrl]],
            'shopeepay' => ['shopeepay' => ['callback_url' => $returnUrl]],
            default => [],
        };
    }

    private static function bank(string $channel): string
    {
        return strtolower(explode('_', $channel)[0]);
    }

    public static function matches(string $channel, array $data): bool
    {
        $type = $data['payment_type'] ?? null;
        if ($channel === 'GOPAY' && $type === 'qris') {
            // A GoPay charge paid via its QR is reported as QRIS.
            return true;
        }
        if ($channel === 'PERMATA_VA' && isset($data['permata_va_number'])) {
            return in_array($type, ['bank_transfer', 'permata'], true);
        }

        return $type === self::type($channel)
            && ($type !== 'bank_transfer' || ($data['va_numbers'][0]['bank'] ?? null) === self::bank($channel));
    }

    public static function instructions(PaymentAttempt $attempt, array $data): array
    {
        $type = self::type($attempt->channel);
        if ($type === 'bank_transfer') {
            $number = $attempt->channel === 'PERMATA_VA' && isset($data['permata_va_number'])
                ? $data['permata_va_number'] : ($data['va_numbers'][0]['va_number'] ?? null);

            return [['descriptor' => 'VA', 'value' => self::digits($number)]];
        }
        if ($type === 'echannel') {
            return [[
                'descriptor' => 'BILL',
                'code' => self::digits($data['biller_code'] ?? null),
                'value' => self::digits($data['bill_key'] ?? null),
            ]];
        }

        // A status response may omit the actions returned at charge time.
        $actions = collect($attempt->actions ?? [])->keyBy('descriptor');
        if (in_array($type, ['qris', 'gopay'], true)) {
            $actions->put('QR_IMAGE', $actions->get('QR_IMAGE', ['descriptor' => 'QR_IMAGE']));
        }
        foreach ($data['actions'] ?? [] as $action) {
            $url = $action['url'] ?? null;
            if (($action['method'] ?? '') !== 'GET' || ! is_string($url)) {
                continue;
            }
            if (($action['name'] ?? '') === 'generate-qr-code-v2' && $actions->has('QR_IMAGE')
                && preg_match('~^https://api(?:\.sandbox)?\.midtrans\.com/+v4/qris/(?:gopay/)?([a-zA-Z0-9_-]{1,128})/qr-code$~D', $url, $match)) {
                // Store only the opaque QR identifier. The API host is fixed by the attempt mode.
                $actions->put('QR_IMAGE', ['descriptor' => 'QR_IMAGE', 'id' => $match[1], 'gopay' => str_contains($url, '/qris/gopay/')]);
            }
            if (($action['name'] ?? '') === 'deeplink-redirect' && self::validLink($type, $url, $attempt->mode)) {
                $actions->put('DEEPLINK', ['descriptor' => 'DEEPLINK', 'value' => $url]);
            }
        }

        return $actions->values()->all();
    }

    private static function digits(mixed $number): string
    {
        abort_unless(is_string($number) && preg_match('/^[0-9]{1,32}$/D', $number), 422, 'Nomor pembayaran tidak valid.');

        return $number;
    }

    private static function validLink(string $type, string $url, string $mode): bool
    {
        if (! in_array($type, ['gopay', 'shopeepay'], true) || ! filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }
        $parts = parse_url($url);
        $host = strtolower($parts['host'] ?? '');
        if (isset($parts['user']) || isset($parts['port'])) {
            return false;
        }
        if ($type === 'gopay' && ($parts['scheme'] ?? '') === 'gojek' && $host === 'gopay') {
            return true;
        }
        if (($parts['scheme'] ?? '') !== 'https') {
            return false;
        }
        if ($mode === 'test' && $host === 'simulator.sandbox.midtrans.com') {
            return true;
        }
        $domains = $type === 'gopay' ? ['gojek.com', 'gopay.co.id', 'gojek.link', 'gopayapp.page.link'] : ['shopee.co.id', 'shopeepay.co.id', 'airpay.co.id'];
        foreach ($domains as $domain) {
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                return true;
            }
        }

        return false;
    }
}
