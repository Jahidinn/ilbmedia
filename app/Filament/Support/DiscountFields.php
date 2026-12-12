<?php

namespace App\Filament\Support;

use App\Models\Package;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Illuminate\Validation\ValidationException;

class DiscountFields
{
    public static function common(bool $promotion): array
    {
        $types = ['percent' => 'Persentase', 'fixed' => 'Nominal'];
        if ($promotion) {
            $types['special_price'] = 'Harga khusus';
        }

        return [
            Fields::text('name', 'Nama')->required(),
            Select::make('type')->label('Jenis potongan')->options($types)->required()->live(),
            Fields::integer('value', 'Nilai potongan', 10000000, 1)->required()
                ->maxValue(fn ($get) => $get('type') === 'percent' ? 100 : 10000000),
            Fields::integer('max_discount', 'Maksimal potongan (Rp)'),
            Fields::integer('minimum_purchase', 'Minimum transaksi (Rp)')->required()->default(0),
            Fields::integer('minimum_quantity', 'Minimum unit', 24, 1)->required()->default(1),
            Fields::packages('eligible_packages', 'Paket yang berlaku (kosong = semua paket berbayar)'),
            Fields::dateTime('starts_at', 'Mulai WIB'),
            Fields::dateTime('expires_at', 'Berakhir WIB')->after('starts_at'),
            Fields::integer('usage_limit', 'Batas total penggunaan', 10000000, 1),
            Fields::integer('usage_limit_per_customer', 'Batas per pelanggan', 10000000, 1),
            Toggle::make('is_active')->label('Aktif')->default(false),
            Toggle::make('is_public')->label('Visibilitas publik')->default(false),
        ];
    }

    public static function promotion(): array
    {
        return [
            ...self::common(true),
            Textarea::make('description')->label('Deskripsi')->maxLength(1500),
            Fields::text('label', 'Label promo', 55),
            Fields::image('banner', 'Banner promo'),
            Fields::integer('priority', 'Prioritas', 1000)->default(0)->required(),
            Toggle::make('allow_voucher')->label('Dapat digabung dengan voucher'),
            Toggle::make('allow_stacking')->label('Dapat digabung dengan promo lain'),
            Toggle::make('new_customers_only')->label('Khusus pelanggan baru'),
            KeyValue::make('bundle')->label('Syarat bundling')->keyLabel('ID paket')->valueLabel('Jumlah minimum')
                ->helperText('ID paket berbayar tersedia di menu Manajemen Paket.')->columnSpanFull(),
        ];
    }

    public static function verifyBundle(array $data): array
    {
        foreach ($data['bundle'] ?? [] as $id => $quantity) {
            if (! ctype_digit((string) $id) || ! ctype_digit((string) $quantity) || $quantity < 1 || $quantity > 24
                || ! Package::whereKey($id)->where('type', 'paid')->exists()) {
                throw ValidationException::withMessages(['mountedActions.0.data.bundle' => 'Masukkan ID paket berbayar dan kuantitas 1–24.']);
            }
        }

        return $data;
    }
}
