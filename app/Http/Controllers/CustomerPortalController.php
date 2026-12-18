<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Services\OrderAccess;
use Illuminate\Http\Request;

class CustomerPortalController extends Controller
{
    public function show(Request $request, OrderAccess $access)
    {
        $customer = $access->customer($request);

        return view('site.account', [
            'customer' => $customer,
            'orders' => $customer?->orders()->latest('id')->paginate(12),
        ]);
    }

    public function send(Request $request, OrderAccess $access)
    {
        $data = $request->validate(['email' => ['required', 'email:rfc', 'max:190']]);
        $order = Customer::where('email', strtolower($data['email']))->first()?->orders()->latest('id')->first();
        if ($order) {
            $access->issue($order, 'customer');
        }

        return back()->with('notice', 'Jika ada pesanan untuk email tersebut, kami akan mengirim tautan masuk. Periksa juga folder spam.');
    }

    public function login(Request $request, string $token, OrderAccess $access)
    {
        if ($request->isMethod('get')) {
            return view('site.access', ['token' => $token, 'account' => true]);
        }

        $order = $access->redeem($token, 'customer');
        $request->session()->regenerate(true);
        $request->session()->forget(['orders', 'order_links']);
        $request->session()->put('customer_portal', [
            'id' => $order->customer_id,
            'versions' => $order->customer->orders()->pluck('access_version', 'id')->all(),
            'email' => $order->customer_snapshot['email'],
            'expires' => now()->addHours(12)->timestamp,
        ]);

        return redirect()->route('customer.account');
    }

    public function logout(Request $request)
    {
        $request->session()->forget(['customer_portal', 'orders', 'order_links', 'checkout_key']);
        $request->session()->regenerate(true);

        return redirect()->route('customer.account')->with('notice', 'Kamu sudah keluar dari portal pelanggan.');
    }
}
