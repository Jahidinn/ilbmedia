<?php

namespace Tests\Feature;

use App\Models\DiscountUsage;
use App\Models\Order;
use App\Models\Package;
use App\Models\Promotion;
use App\Models\Voucher;
use App\Services\Checkout;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MySqlDiscountConcurrencyTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        if (config('database.default') !== 'mysql' || ! function_exists('pcntl_fork')) {
            $this->markTestSkipped('Membutuhkan database MySQL terisolasi dan ekstensi pcntl.');
        }
        $this->seed();
        Queue::fake();
    }

    public function test_one_remaining_voucher_slot_is_reserved_by_only_one_checkout(): void
    {
        Voucher::create(['name' => 'Kuota satu', 'code' => 'LIMIT', 'type' => 'fixed', 'value' => 1000, 'usage_limit' => 1, 'is_active' => true]);
        $outcomes = $this->race('LIMIT');
        sort($outcomes);
        $this->assertSame([0, 2], $outcomes);
        $this->assertDatabaseCount('orders', 1);
        $this->assertSame('reserved', DiscountUsage::sole()->status);
    }

    public function test_one_remaining_promo_slot_is_awarded_once_under_concurrent_orders(): void
    {
        Promotion::create(['name' => 'Kuota satu', 'type' => 'fixed', 'value' => 1000, 'usage_limit' => 1, 'is_active' => true]);
        $this->assertSame([0, 0], $this->race(null));
        $this->assertDatabaseCount('orders', 2);
        $this->assertDatabaseCount('discount_usages', 1);
        $this->assertSame([0, 1000], Order::get()->pluck('totals.promo')->sort()->values()->all());
    }

    private function race(?string $voucher): array
    {
        Package::whereIn('slug', ['basic', 'standard'])->update(['is_active' => true]);
        $ids = Package::whereIn('slug', ['basic', 'standard'])->orderBy('id')->pluck('id')->all();
        DB::purge();
        $pids = [];
        $startAt = microtime(true) + 0.35;
        foreach ($ids as $index => $id) {
            $pid = pcntl_fork();
            if ($pid === -1) {
                $this->fail('Tidak dapat membuat proses checkout.');
            }
            if ($pid === 0) {
                try {
                    $wait = max(0, (int) (($startAt - microtime(true)) * 1000000));
                    usleep($wait);
                    app(Checkout::class)->place([
                        'type' => 'paid', 'checkout_key' => (string) Str::uuid(), 'name' => 'Uji konkurensi',
                        'email' => "concurrency-$index@example.test", 'whatsapp' => "08123456789$index",
                        'cart' => [['package_id' => $id, 'quantity' => 1, 'event_name' => 'Konkurensi']],
                        'voucher' => $voucher,
                    ]);
                    DB::disconnect();
                    exit(0);
                } catch (ValidationException $error) {
                    exit(array_key_exists('voucher', $error->errors()) ? 2 : 3);
                } catch (\Throwable $error) {
                    fwrite(STDERR, $error::class.': '.$error->getMessage().PHP_EOL);
                    exit(3);
                }
            }
            $pids[] = $pid;
        }
        $outcomes = [];
        foreach ($pids as $pid) {
            pcntl_waitpid($pid, $status);
            $this->assertTrue(pcntl_wifexited($status));
            $outcomes[] = pcntl_wexitstatus($status);
        }

        return $outcomes;
    }
}
