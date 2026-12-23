<?php

use App\Models\Package;
use App\Models\PaymentAttempt;
use App\Models\Role;
use App\Models\User;
use App\Models\Voucher;
use App\Services\Checkout;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Str;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! app()->environment('local') || config('database.default') !== 'sqlite'
    || ! str_ends_with(config('database.connections.sqlite.database'), '/browser.sqlite')) {
    throw new RuntimeException('Fixture browser membutuhkan SQLite lokal terisolasi.');
}
$admin = User::create([
    'name' => 'Penguji', 'email' => getenv('ILB_BROWSER_ADMIN_EMAIL'),
    'password' => getenv('ILB_BROWSER_ADMIN_PASSWORD'), 'role_id' => Role::where('name', 'Super Admin')->value('id'),
]);
Role::create([
    'name' => 'Peran pengujian tabel',
    'permissions' => ['operational-test-'.str_repeat('permission', 10), 'website', 'operations', 'business'],
]);
Voucher::create(['name' => 'Fixture browser', 'code' => 'BROWSER100', 'is_active' => true, 'type' => 'percent', 'value' => 100]);

$package = Package::where('slug', 'basic')->firstOrFail();
$package->replicate(['seed_key'])->fill([
    'slug' => 'uji-nama-paket-panjang',
    'sort_order' => 0,
    'name' => 'Paket publikasi kampus '.str_repeat('KompetisiPendidikan', 5),
    'is_active' => false,
])->save();
$today = today(config('ilb.timezone'));
foreach ([
    ['Pekan Karya Mahasiswa', $today->copy()->setTime(18, 30)],
    ['Kelas Persiapan Beasiswa '.str_repeat('KelasPersiapanBeasiswa', 6), $today->copy()->addDay()->setTime(10, 0)],
] as [$eventName, $slotTime]) {
    $order = app(Checkout::class)->place([
        'type' => 'paid', 'name' => 'Panitia Simulasi', 'email' => 'panitia-'.str_repeat('kampus', 9).'@kompetisipendidikan.example.test',
        'whatsapp' => '081234567890', 'checkout_key' => (string) Str::uuid(), 'voucher' => 'BROWSER100',
        'cart' => [['package_id' => $package->id, 'quantity' => 1, 'event_name' => $eventName]],
    ]);
    $item = $order->items()->sole();
    $item->update(['material_status' => 'approved', 'status' => 'scheduled']);
    $item->publications()->sole()->update([
        'status' => 'scheduled', 'scheduled_at' => $slotTime->utc(), 'assigned_to' => $admin->id,
    ]);
    $order->update(['status' => 'scheduled']);
}

PaymentAttempt::create([
    'order_id' => $order->id,
    'reference' => (string) Str::uuid(),
    'provider' => 'midtrans',
    'status' => 'paid',
    'channel' => 'QRIS',
    'mode' => 'test',
    'amount' => 50000,
]);

// Show channel-dependent totals in the isolated checkout fixture.
\App\Models\Setting::updateOrCreate(['key' => 'payment'], ['value' => [
    'methods' => ['BCA_VA' => ['fixed' => 2500, 'payer' => 'participant'], 'BRI_VA' => ['enabled' => false]],
]]);

// Capture single-use links only in the isolated browser fixture, without sending mail.
\Illuminate\Support\Facades\Queue::fake();
$links = [];
foreach (['desktop', 'android-emulated', 'ios-webkit-emulated'] as $project) {
    foreach (['customer', 'order'] as $purpose) {
        app(\App\Services\OrderAccess::class)->issue($order, $purpose);
        $url = \Illuminate\Support\Facades\Queue::pushed(\App\Jobs\DeliverNotice::class)->last()->url;
        $links[$project][$purpose] = parse_url($url, PHP_URL_PATH);
    }
}
file_put_contents(dirname(config('database.connections.sqlite.database')).'/access-links.json', json_encode($links, JSON_THROW_ON_ERROR));
