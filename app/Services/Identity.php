<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

class Identity
{
    public static function phone(string $number): string
    {
        $digits = preg_replace('/[\s().-]/', '', trim($number));
        $digits = preg_replace('/^(?:\+|00)/', '', $digits);
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }
        if (! preg_match('/^[1-9]\d{7,14}$/D', $digits)) {
            throw ValidationException::withMessages(['whatsapp' => 'Masukkan nomor WhatsApp yang valid.']);
        }

        return '+'.$digits;
    }

    public static function httpsHost(string $url, array $hosts): bool
    {
        $parts = parse_url($url);

        return filter_var($url, FILTER_VALIDATE_URL)
            && ($parts['scheme'] ?? null) === 'https'
            && ! isset($parts['user'], $parts['pass'])
            && ! isset($parts['user']) && ! isset($parts['port'])
            && in_array(strtolower($parts['host'] ?? ''), $hosts, true);
    }
}
