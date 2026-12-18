<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderAccessToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderAccess
{
    public function issue(Order $order, string $purpose = 'order'): void
    {
        $token = Str::random(64);
        OrderAccessToken::create([
            'order_id' => $order->id, 'purpose' => $purpose, 'hash' => hash('sha256', $token),
            'expires_at' => now()->addMinutes(config('ilb.access_minutes')),
        ]);
        if ($purpose === 'customer') {
            Notices::send($order, 'customer.login', 'Masuk ke ILB Media', 'Gunakan tautan ini untuk membuka daftar pesanan Anda.', route('customer.login', $token), substr(hash('sha256', $token), 0, 24));

            return;
        }
        Notices::send($order, 'access', 'Akses pesanan Anda', 'Gunakan tautan ini untuk membuka pesanan Anda.', route('order.access', $token), substr(hash('sha256', $token), 0, 24));
    }

    public function redeem(string $token, string $purpose = 'order'): Order
    {
        return DB::transaction(function () use ($token, $purpose) {
            $where = OrderAccessToken::where('hash', hash('sha256', $token))->where('purpose', $purpose);
            $owner = (clone $where)->value('order_id');
            abort_unless($owner, 410, 'Tautan akses sudah tidak berlaku.');
            $order = Order::query()->lockForUpdate()->findOrFail($owner);
            $access = $where->lockForUpdate()->first();
            abort_if(! $access || $access->used_at || $access->revoked_at || $access->expires_at->isPast(), 410, 'Tautan akses sudah tidak berlaku.');
            $access->update(['used_at' => now()]);

            return $order;
        });
    }

    public function grant(Request $request, Order $order): void
    {
        $request->session()->regenerate(true);
        if ($request->session()->get('checkout_key') !== $order->checkout_key) {
            $request->session()->forget('order_links.'.$order->id);
        }
        $request->session()->put('orders.'.$order->id, [
            'expires' => now()->addHours(12)->timestamp,
            'version' => $order->access_version,
        ]);
    }

    public function authorize(Request $request, Order $order): void
    {
        $customer = $this->customer($request);
        if ($customer && $customer->id === $order->customer_id
            && $request->session()->get('customer_portal.versions.'.$order->id) === $order->access_version
            && hash_equals($order->customer_snapshot['email'], $customer->email)) {
            return;
        }

        $access = $request->session()->get('orders.'.$order->id);
        abort_unless(is_array($access) && $access['expires'] >= now()->timestamp && $access['version'] === $order->access_version, 404);
    }

    public function customer(Request $request): ?Customer
    {
        $session = $request->session()->get('customer_portal');
        if (! is_array($session) || ! isset($session['versions']) || $session['expires'] < now()->timestamp) {
            return null;
        }

        return Customer::whereKey($session['id'])->where('email', $session['email'])->first();
    }

    public function revoke(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $fresh = Order::query()->lockForUpdate()->findOrFail($order->id);
            $fresh->increment('access_version');
            OrderAccessToken::where('order_id', $fresh->id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
            Audit::record('order.access_revoked', $fresh);
        }, 3);
    }
}
