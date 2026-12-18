<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Http\Requests\QuoteRequest;
use App\Models\ContentEntry;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Package;
use App\Models\Promotion;
use App\Services\Checkout;
use App\Services\Identity;
use App\Services\OrderAccess;
use App\Services\Pricing;
use App\Services\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class StorefrontController extends Controller
{
    public function home(Pricing $pricing)
    {
        $packages = $this->packages();

        return view('site.home', [
            'packages' => $packages, 'previews' => $this->promotionPreviews($packages, $pricing),
            'faqs' => $this->content('faq')->get(), 'showcases' => $this->content('showcase')->get(),
            'proof' => $this->content('proof')->get(),
        ]);
    }

    public function catalog(Pricing $pricing)
    {
        $packages = $this->packages();

        return view('site.catalog', ['packages' => $packages, 'previews' => $this->promotionPreviews($packages, $pricing)]);
    }

    private function promotionPreviews(Collection $packages, Pricing $pricing): array
    {
        $previews = [];
        $publicPromotions = Promotion::where('is_active', true)->where('is_public', true)->get()->keyBy('id');
        foreach ($packages->where('type', 'paid') as $package) {
            $row = $pricing->calculate([['package_id' => $package->id, 'quantity' => 1]], null)['rows'][0];
            if ($row['promo'] && collect($row['promotions'])->every(fn ($p) => $publicPromotions->has($p['id']))) {
                $previews[$package->id] = $row + ['promotion' => $publicPromotions[$row['promotions'][0]['id']]];
            }
        }

        return $previews;
    }

    public function package(Package $package)
    {
        abort_unless($package->is_active, 404);

        return view('site.package', ['package' => $package]);
    }

    public function checkout(Request $request)
    {
        $request->session()->put('checkout_key', $request->session()->get('checkout_key') ?? (string) Str::uuid());

        return view('site.checkout', ['packages' => $this->packages()->where('type', 'paid')->values(), 'checkoutKey' => $request->session()->get('checkout_key')]);
    }

    public function application(Request $request, Package $package)
    {
        abort_unless($package->is_active && $package->type !== 'paid', 404);
        $request->session()->put('checkout_key', $request->session()->get('checkout_key') ?? (string) Str::uuid());

        return view('site.application', ['package' => $package, 'checkoutKey' => $request->session()->get('checkout_key')]);
    }

    public function place(CheckoutRequest $request, Checkout $checkout, OrderAccess $access)
    {
        $order = $checkout->place($request->validated());
        $access->grant($request, $order);
        if ($request->expectsJson()) {
            return response()->json(['url' => route('orders.show', $order), 'paid_order' => $order->type === 'paid']);
        }
        $request->session()->forget('checkout_key');

        return redirect()->route('orders.show', $order);
    }

    public function quote(QuoteRequest $request, Pricing $pricing)
    {
        $data = $request->validated();
        $identity = [
            'email' => isset($data['email']) ? strtolower($data['email']) : null,
            'whatsapp' => isset($data['whatsapp']) ? Identity::phone($data['whatsapp']) : null,
        ];
        $identity['id'] = $identity['email'] ? Customer::where('email', $identity['email'])->value('id') : null;
        $quote = $pricing->calculate($data['cart'], $data['voucher'] ?? null, $identity);

        return [
            'totals' => $quote['totals'],
            'show_tax' => Settings::get('tax')['show_checkout'] ?? true,
            'rows' => collect($quote['rows'])->map(fn ($row) => array_intersect_key($row, array_flip(['package_id', 'package', 'unit', 'promo', 'voucher', 'tax', 'total', 'publications', 'promotions'])))->all(),
        ];
    }

    public function track(Request $request, OrderAccess $access)
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:40'], 'email' => ['required', 'email:rfc', 'max:190']]);
        $order = Order::where('code', strtoupper(trim($data['code'])))->first();
        if ($order && hash_equals($order->customer_snapshot['email'], strtolower($data['email']))) {
            $access->issue($order);
        }
        $message = 'Jika ID transaksi dan email sesuai, tautan akses akan dikirim. Periksa juga folder spam.';

        return $request->expectsJson() ? response()->json(['message' => $message]) : back()->with('notice', $message);
    }

    public function access(Request $request, string $token, OrderAccess $access)
    {
        abort_unless(preg_match('/^[A-Za-z0-9]{64}$/D', $token), 410);
        if ($request->isMethod('get')) {
            return view('site.access', ['token' => $token]);
        }
        $order = $access->redeem($token);
        $access->grant($request, $order);

        return redirect()->route('orders.show', $order);
    }

    public function help(Request $request)
    {
        $query = trim((string) ($request->validate(['q' => ['nullable', 'string', 'max:120']])['q'] ?? ''));
        $articles = $this->content('help')
            ->when($query !== '', fn ($builder) => $builder->where(fn ($where) => $where->where('title', 'like', '%'.$query.'%')->orWhere('body', 'like', '%'.$query.'%')))
            ->paginate(24)->withQueryString();

        return $request->expectsJson()
            ? response()->json(['html' => view('site.help-results', compact('articles'))->render()])
            : view('site.help', compact('articles', 'query'));
    }

    public function article(string $slug)
    {
        $article = $this->content('help')->where('slug', $slug)->firstOrFail();
        $related = $this->content('help')->where('category', $article->category)->whereKeyNot($article->id)->limit(3)->get();

        return view('site.article', compact('article', 'related'));
    }

    public function policy(Request $request)
    {
        $kind = $request->routeIs('terms') ? 'terms' : 'privacy';
        $entry = $this->content($kind)->first();
        abort_if(! $entry, 404, 'Informasi ini belum diterbitkan.');

        return view('site.article', ['article' => $entry, 'related' => collect()]);
    }

    public function sitemap()
    {
        $urls = [route('home'), route('packages'), route('help'), route('contact')];
        foreach ($this->packages() as $package) {
            $urls[] = route('packages.show', $package);
        }
        foreach ($this->content('help')->get() as $article) {
            $urls[] = route('help.show', $article->slug);
        }

        $xml = new \DOMDocument('1.0', 'UTF-8');
        $root = $xml->createElementNS('http://www.sitemaps.org/schemas/sitemap/0.9', 'urlset');
        $xml->appendChild($root);
        foreach ($urls as $url) {
            $location = $xml->createElement('loc');
            $location->appendChild($xml->createTextNode($url));
            $root->appendChild($xml->createElement('url'))->appendChild($location);
        }

        return response($xml->saveXML(), 200, ['Content-Type' => 'application/xml']);
    }

    private function packages()
    {
        return Package::query()->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
    }

    private function content(string $kind)
    {
        return ContentEntry::where('kind', $kind)->where('published', true)->orderBy('sort_order')->orderBy('id');
    }
}
