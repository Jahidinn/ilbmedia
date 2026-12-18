<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\MediaFile;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Publication;
use App\Services\InstagramPublication;
use App\Services\Media;
use App\Services\Midtrans;
use App\Services\OrderAccess;
use App\Services\PaymentGateway;
use App\Services\PaymentLifecycle;
use App\Services\Settings;
use App\Services\Workflow;
use App\Services\Xendit;
use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Writer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;
use ZipArchive;

class OrderController extends Controller
{
    public function __construct(private OrderAccess $access, private Workflow $workflow, private Media $media, private PaymentGateway $payments) {}

    public function show(Request $request, Order $order)
    {
        $this->access->authorize($request, $order);
        if ($request->session()->get('checkout_key') === $order->checkout_key) {
            $request->session()->forget('checkout_key');
        }
        $data = $this->portalData($order);

        return $request->expectsJson()
            ? response()->json(['html' => view('orders.portal', $data)->render()])
            : view('orders.show', $data);
    }

    public function pay(Request $request, Order $order)
    {
        $this->access->authorize($request, $order);
        $data = $request->validate(['channel' => ['required', 'string', 'max:25'], 'payment_fee' => ['nullable', 'integer', 'min:0']]);
        $active = $order->attempts()->latest('id')->first();
        $driver = $active && in_array($active->status, PaymentLifecycle::ACTIVE, true) ? $active : null;
        $gateway = $this->payments->driver($driver);
        if ($gateway instanceof Midtrans) {
            $gateway->start($order, $data['channel'], $data['payment_fee'] ?? null);
        } else {
            $gateway->start($order, $data['channel']);
        }
        if ($request->expectsJson()) {
            return $this->show($request, $order->refresh());
        }

        return redirect()->route('orders.show', $order);
    }

    public function status(Request $request, Order $order)
    {
        $this->access->authorize($request, $order);
        $attempt = $order->attempts()->latest('id')->first();

        // Webhooks are primary. Limit fallback checks across tabs and devices.
        if ($order->payment_status === 'pending' && $attempt?->provider === 'midtrans'
            && $attempt->status === 'pending' && $attempt->created_at->lte(now()->subSeconds(10))
            && Cache::add('midtrans:status:'.$attempt->reference, true, 10)) {
            try {
                $this->payments->driver($attempt)->reconcile($attempt);
            } catch (HttpException $exception) {
                if (! in_array($exception->getStatusCode(), [502, 503], true)) {
                    throw $exception;
                }
            }
            $order->refresh();
            $attempt->refresh();
        }

        return [
            'channels' => $this->payments->driver()->channels(),
            'payment_status' => $order->payment_status,
            'order_status' => $order->status,
            'attempt_status' => $attempt?->status,
            'expires_at' => $attempt?->status === 'pending' ? ($attempt->settlement_details['expires_at'] ?? null) : null,
            'payment_ready' => $attempt?->status === 'pending' && ! empty($attempt->actions),
        ];
    }

    public function qr(Request $request, Order $order)
    {
        $this->access->authorize($request, $order);
        $attempt = $order->attempts()->latest('id')->firstOrFail();
        abort_unless($order->payment_status === 'pending' && $attempt->status === 'pending' && $attempt->actions, 404);

        abort_if(($attempt->settlement_details['expires_at'] ?? PHP_INT_MAX) <= now()->timestamp, 410);

        $png = $attempt->provider === 'midtrans'
            ? app(Midtrans::class)->qr($attempt)
            : (new Writer(new GDLibRenderer(320)))->writeString($attempt->actions[0]['value']);

        return response($png, 200, ['Content-Type' => 'image/png']);
    }

    public function draft(Request $request, Order $order, OrderItem $item)
    {
        $this->customerItem($request, $order, $item);
        $data = $request->validate(['caption' => ['nullable', 'string', 'max:2200'], 'customer_notes' => ['nullable', 'string', 'max:2500'], 'event_name' => ['sometimes', 'required', 'string', 'max:160'], 'event_date' => ['nullable', 'date_format:Y-m-d']]);
        $this->workflow->draft($item, $data);

        return $this->feedback($request, 'Draf tersimpan.');
    }

    public function submit(Request $request, Order $order, OrderItem $item)
    {
        $this->customerItem($request, $order, $item);
        $this->workflow->submit($item, $request->boolean('agree_invite'));

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Materi dikirim untuk diperiksa.',
                'html' => view('orders.portal', $this->portalData($order->refresh()))->render(),
            ]);
        }

        return $this->feedback($request, 'Materi dikirim untuk diperiksa.');
    }

    public function upload(Request $request, Order $order, OrderItem $item)
    {
        $this->customerItem($request, $order, $item);
        $data = $request->validate(['files' => ['required', 'array', 'min:1', 'max:20'], 'files.*' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:'.config('ilb.max_file_kb')]]);
        $publication = $request->has('publication') ? $request->integer('publication') : null;
        if ($request->has('replace')) {
            abort_unless(count($data['files']) === 1, 422);
            $this->media->replace($item, $request->integer('replace'), $data['files'][0], $publication);
        } else {
            $this->media->posters($item, $data['files'], $publication);
        }

        return $request->expectsJson() ? $this->files($order, $item, $publication) : back()->with('notice', 'Poster ditambahkan.');
    }

    public function delete(Request $request, Order $order, OrderItem $item, MediaFile $file)
    {
        $this->customerItem($request, $order, $item);
        $publication = $request->has('publication') ? $request->integer('publication') : null;
        $this->media->remove($item, $file, $publication);

        return $this->files($order, $item, $publication);
    }

    public function sort(Request $request, Order $order, OrderItem $item)
    {
        $this->customerItem($request, $order, $item);
        $data = $request->validate(['ids' => ['required', 'array', 'max:20'], 'ids.*' => ['integer', 'distinct']]);
        $publication = $request->has('publication') ? $request->integer('publication') : null;
        $this->media->sort($item, $data['ids'], $publication);

        return $this->files($order, $item, $publication);
    }

    public function duplicate(Request $request, Order $order, OrderItem $item)
    {
        $this->customerItem($request, $order, $item);
        $data = $request->validate(['source' => ['required', 'integer']]);
        $this->media->duplicate($item, $order->items()->findOrFail($data['source']));

        $item->refresh();
        $owner = $item->sharedGallery();

        return $this->files($order, $item) + [
            'caption' => $item->caption, 'notes' => $item->customer_notes,
            'slides' => $owner->slide_captions, 'multiple' => $owner->multiple_captions,
        ];
    }

    public function contentMode(Request $request, Order $order, OrderItem $item)
    {
        $this->customerItem($request, $order, $item);
        $data = $request->validate(['mode' => ['required', 'in:shared,separate']]);
        $this->workflow->contentMode($item, $data['mode']);

        return $request->expectsJson()
            ? response()->json(['html' => view('orders.portal', $this->portalData($order->refresh()))->render()])
            : back()->with('notice', 'Pilihan materi tersimpan.');
    }

    public function instagram(Request $request, Order $order, OrderItem $item, Publication $publication, InstagramPublication $instagram)
    {
        $this->customerItem($request, $order, $item);
        abort_unless($publication->order_item_id === $item->id, 404);
        if ($request->routeIs('orders.slot.method')) {
            $data = $request->validate(['mode' => ['required', 'in:ilb,invite'], 'all' => ['sometimes', 'boolean'], 'resubmit' => ['sometimes', 'boolean']]);
            $instagram->method($item, $publication, $data['mode'], $request->boolean('all'), $request->boolean('resubmit'));
        } elseif ($request->routeIs('orders.slot.sent')) {
            $data = $request->validate(['instagram_url' => ['nullable', 'string', 'max:255']]);
            $instagram->invitation($publication, true, $data['instagram_url'] ?? null);
        } elseif ($request->routeIs('orders.slot.sender')) {
            $instagram->sender($item, $publication, $request->validate(['sender_handle' => ['present', 'nullable', 'string', 'max:31']]));

            return $this->feedback($request, 'Akun pengirim tersimpan.');
        } else {
            $instagram->slides($item, $publication, $request->validate([
                'caption_mode' => ['required', 'in:single,multiple'],
                'slides' => ['sometimes', 'array', 'max:20'], 'slides.*' => ['nullable', 'string', 'max:2200'],
            ]));

            return $this->feedback($request, 'Caption tersimpan.');
        }

        return $request->expectsJson()
            ? response()->json(['html' => view('orders.portal', $this->portalData($order->refresh()))->render(), 'message' => 'Pilihan tersimpan.'])
            : back();
    }

    public function publicationMaterials(Request $request, Order $order, OrderItem $item, Publication $publication)
    {
        $this->customerItem($request, $order, $item);
        abort_unless($publication->order_item_id === $item->id, 404);
        $data = $request->validate([
            'caption_override' => ['nullable', 'string', 'max:2200'],
            'participant_handle' => ['nullable', 'string', 'max:700'],
            'collaborators' => ['nullable', 'string', 'max:700'],
            'poster_mode' => ['required', 'in:all,select,gallery'],
            'poster_ids' => ['exclude_unless:poster_mode,select', 'required', 'array', 'max:20'],
            'poster_ids.*' => ['integer', 'distinct'],
        ]);
        $this->workflow->publicationMaterials($item, $publication, $data);

        return $this->feedback($request, 'Materi posting tersimpan.');
    }

    public function schedule(Request $request, Order $order, OrderItem $item, Publication $publication)
    {
        $this->customerItem($request, $order, $item);
        abort_unless($publication->order_item_id === $item->id, 404);
        $data = $request->validate(['date' => ['required', 'date_format:Y-m-d'], 'time' => ['required', 'date_format:H:i'], 'notes' => ['nullable', 'string', 'max:500']]);
        if ($request->routeIs('orders.slot.check')) {
            $this->workflow->available($publication, $data);

            return $this->feedback($request, 'Slot tersedia saat ini.');
        }
        $this->workflow->schedule($publication, $data, false);

        return $this->feedback($request, 'Permintaan jadwal tersimpan.');
    }

    public function customerFile(Request $request, Order $order, MediaFile $file)
    {
        $this->customerItem($request, $order, $file->item);
        abort_if($file->publication_insight_id && ! $file->insight?->released_at, 404);

        return $this->serveFile($request, $file);
    }

    public function adminFile(Request $request, MediaFile $file)
    {
        $request->user()->canDo('operations') || abort(403);

        return $this->serveFile($request, $file);
    }

    private function serveFile(Request $request, MediaFile $file): StreamedResponse
    {
        $preview = $request->boolean('preview');
        if ($preview && $file->preview_path) {
            return $this->media->disk()->response($file->preview_path, 'preview.webp', ['Content-Type' => 'image/webp', 'X-Content-Type-Options' => 'nosniff'], 'inline');
        }
        if ($request->boolean('inline')) {
            $mime = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'][pathinfo($file->path, PATHINFO_EXTENSION)] ?? 'application/octet-stream';

            return $this->media->disk()->response($file->path, $file->name, ['Content-Type' => $mime, 'X-Content-Type-Options' => 'nosniff'], 'inline');
        }

        return $this->media->disk()->download($file->path, $file->name, ['X-Content-Type-Options' => 'nosniff']);
    }

    public function customerZip(Request $request, Order $order, OrderItem $item)
    {
        $this->customerItem($request, $order, $item);

        $publication = $request->filled('publication') ? $item->publications()->findOrFail($request->integer('publication')) : null;

        return $this->zip($item, $publication);
    }

    public function adminZip(Request $request, OrderItem $item)
    {
        $request->user()->canDo('operations') || abort(403);

        $publication = $request->filled('publication') ? $item->publications()->findOrFail($request->integer('publication')) : null;
        if ($publication) {
            $publication->setRelation('item', $item);
        }

        return $this->zip($item, $publication);
    }

    private function zip(OrderItem $item, ?Publication $publication = null)
    {
        $files = $publication ? $publication->postersForPosting() : $item->activeFiles();
        abort_if($files->isEmpty(), 404);

        return response()->streamDownload(function () use ($files) {
            $path = tempnam(sys_get_temp_dir(), 'ilb-');
            try {
                $zip = new ZipArchive;
                if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
                    throw new \RuntimeException('ZIP tidak dapat dibuat.');
                }
                foreach ($files as $file) {
                    $zip->addFromString($file->name, $this->media->disk()->get($file->path));
                }
                $zip->close();
                readfile($path);
            } finally {
                @unlink($path);
            }
        }, 'poster-'.$item->id.'.zip', ['Content-Type' => 'application/zip']);
    }

    public function invoice(Request $request, Order $order)
    {
        if ($request->routeIs('admin.invoice')) {
            abort_unless($request->user()->canDo('finance'), 403);
        } else {
            $this->access->authorize($request, $order);
            abort_unless($order->canDownloadCustomerDocument(), 404);
        }
        $invoice = $order->invoice ?? abort(404);
        $order->load('items');
        $attempt = $order->attempts()->where('status', 'paid')->first();
        $refunded = $attempt?->refunds()->where('status', 'succeeded')->sum('amount') ?? 0;
        $pdf = $this->invoiceDocument(compact('order', 'invoice', 'attempt', 'refunded'));

        return $request->boolean('preview') ? $pdf->stream() : $pdf->download(Str::slug($invoice->number).'.pdf');
    }

    public function invoiceTemplate(Request $request)
    {
        abort_unless($request->user()->canDo('finance') || $request->user()->canDo('settings'), 403);
        $order = new Order([
            'type' => 'paid', 'code' => 'PRATINJAU', 'customer_snapshot' => ['name' => 'Contoh pemesan', 'email' => '', 'whatsapp' => ''],
            'totals' => ['unit' => 25000, 'promo' => 0, 'voucher' => 0, 'tax' => 0, 'tax_base' => 25000, 'total' => 25000],
        ]);
        $order->setRelation('items', collect([new OrderItem([
            'event_name' => 'Contoh kegiatan', 'package_snapshot' => ['name' => 'Contoh paket'],
            'pricing' => ['unit' => 25000],
        ])]));
        $issuer = Settings::get('invoice');
        $dateFormat = ($issuer['number_period'] ?? 'monthly') === 'yearly' ? 'Y' : 'Y/m';
        $invoice = new Invoice([
            'number' => 'INV/'.($issuer['prefix'] ?? 'ILB').'/'.now(config('ilb.timezone'))->format($dateFormat).'/000001',
            'status' => 'unpaid', 'created_at' => now(), 'issuer' => $issuer,
        ]);

        return $this->invoiceDocument([
            'order' => $order, 'invoice' => $invoice, 'attempt' => null, 'refunded' => 0, 'previewOnly' => true,
        ])->stream('pratinjau-invoice.pdf');
    }

    private function invoiceDocument(array $data)
    {
        $pdf = Pdf::loadView('orders.invoice', $data)->setPaper('a4');
        $pdf->render();
        $pdf->getDomPDF()->getCanvas()->page_text(480, 810, 'Halaman {PAGE_NUM} / {PAGE_COUNT}', null, 8, [0.35, 0.35, 0.35]);

        return $pdf;
    }

    public function webhook(Request $request, string $mode, Xendit $xendit)
    {
        $xendit->webhook($mode, (string) $request->header('x-callback-token'), $request->json()->all());

        return response()->json(['received' => true]);
    }

    public function midtransWebhook(Request $request, string $mode, Midtrans $midtrans)
    {
        $midtrans->webhook($mode, $request->json()->all());

        return response()->json(['received' => true]);
    }

    private function portalData(Order $order): array
    {
        $order->load([
            'invoice',
            'history' => fn ($query) => $query->limit(20),
            'items.files',
            'items.publications.insightDeadlines',
            'items.publications.insights' => fn ($query) => $query->whereNotNull('released_at')->with(['files', 'deadline']),
        ]);

        return [
            'order' => $order,
            'channels' => $this->payments->driver()->channels(),
            'attempt' => $order->attempts()->latest('id')->first(),
        ];
    }

    private function customerItem(Request $request, Order $order, OrderItem $item): void
    {
        $this->access->authorize($request, $order);
        abort_unless($order->id === $item->order_id, 404);
    }

    private function files(Order $order, OrderItem $item, ?int $publication = null): array
    {
        $item->refresh();
        $files = $publication ? $item->publications()->findOrFail($publication)->postersForPosting()
            : ($item->content_mode === 'shared' ? $item->activeFiles() : $item->files()->get());

        return ['files' => $files->map(fn ($file) => [
            'id' => $file->id, 'preview' => route('orders.file', [$order, $file, 'preview' => 1]),
            'original' => route('orders.file', [$order, $file, 'inline' => 1]), 'download' => route('orders.file', [$order, $file]),
        ])->all()];
    }

    private function feedback(Request $request, string $message)
    {
        return $request->expectsJson() ? response()->json(['message' => $message]) : back()->with('notice', $message);
    }
}
