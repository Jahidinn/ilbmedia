<?php

namespace Database\Seeders;

use App\Models\Package;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new \RuntimeException('DemoSeeder hanya untuk pengembangan dan pengujian.');
        }
        $this->call(DatabaseSeeder::class);
        Package::whereIn('slug', ['basic', 'standard', 'advance', 'premium', 'free', 'kolaborasi'])
            ->where('is_active', false)->update(['is_active' => true]);
    }
}
