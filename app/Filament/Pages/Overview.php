<?php

namespace App\Filament\Pages;

use App\Models\Invoice;
use App\Models\NotificationLog;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Package;
use App\Models\PaymentAttempt;
use App\Models\Publication;
use App\Models\PublicationInsightDeadline;
use App\Services\Labels;
use App\Services\PaymentGateway;
use App\Services\Settings;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;

class Overview extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?string $slug = '/';

    protected static ?string $title = 'Dashboard';

    protected static ?int $navigationSort = -10;

    protected string $view = 'filament.overview';

    public function overview(): array
    {
        $start = now(config('ilb.timezone'))->startOfDay()->utc();
        $tomorrow = $start->copy()->addDay();
        $config = Settings::get('schedule');
        $pending = Publication::query()->where('status', 'scheduled');
        $data = [];
        if (auth()->user()->canDo('operations')) {
            $data['Posting hari ini'] = (clone $pending)->where('scheduled_at', '>=', $start)->where('scheduled_at', '<', $tomorrow)->count();
            $data['Posting besok'] = (clone $pending)->where('scheduled_at', '>=', $tomorrow)->where('scheduled_at', '<', $tomorrow->copy()->addDay())->count();
            $data['Posting terlambat'] = (clone $pending)->where('scheduled_at', '<', now()->subMinutes($config['grace_minutes'] ?? 15))->count();
            $data['Antrean jadwal'] = Publication::where('status', 'pending_schedule')->whereHas('item', fn ($q) => $q->where('material_status', 'approved'))->count();
            $data['Menunggu verifikasi'] = OrderItem::where('verification_status', 'pending')->count();
            $data['Review materi'] = OrderItem::where('material_status', 'under_review')->count();
            $data['Perlu revisi'] = OrderItem::where('material_status', 'revision_required')->count();
            $data['Insight belum tersedia'] = Publication::where('status', 'published')->whereIn('insight_status', ['pending', 'overdue'])->count();
            $data['Insight terlambat'] = Publication::where('status', 'published')->whereIn('insight_status', ['pending', 'overdue'])->where('insight_due_at', '<', now())->count();
            $additional = PublicationInsightDeadline::query()->whereNull('released_at')
                ->whereHas('publication.item.order', fn ($orders) => $orders->whereNot('payment_status', 'refunded'));
            $data['Insight tambahan belum tersedia'] = (clone $additional)->count();
            $data['Insight tambahan terlambat'] = $additional->where('due_at', '<', now())->count();
            $data['Pesanan baru hari ini'] = Order::where('created_at', '>=', $start)->count();
        }
        if (auth()->user()->canDo('finance')) {
            $data['Invoice lunas'] = Invoice::where('status', 'paid')->count();
            $data['Pembayaran diterima hari ini'] = Labels::rupiah((int) PaymentAttempt::query()
                ->where('status', 'paid')->whereHas('order', fn ($q) => $q->where('paid_at', '>=', $start))->sum('amount'));
        }

        return $data;
    }

    public function failedNotices(): int
    {
        return auth()->user()->canDo('audit') ? NotificationLog::where('status', 'failed')->count() : 0;
    }

    public function agenda(): Collection
    {
        if (! auth()->user()->canDo('operations')) {
            return new Collection;
        }

        $today = now(config('ilb.timezone'))->startOfDay();

        return Publication::query()->where('status', 'scheduled')
            ->where('scheduled_at', '>=', $today->copy()->utc())
            ->where('scheduled_at', '<', $today->copy()->addDays(2)->utc())
            ->with(['item:id,event_name', 'assignee:id,name'])
            ->orderBy('scheduled_at')->orderBy('id')->limit(6)->get();
    }

    public function setup(): array
    {
        if (! auth()->user()->canDo('settings')) {
            return [];
        }
        $brand = Settings::get('brand');
        $contact = Settings::get('contact');
        $invoice = Settings::get('invoice');
        $landing = Settings::get('landing');

        return [
            'Logo diunggah' => filled($brand['logo'] ?? null),
            'Branding diisi' => filled($brand['name'] ?? null) && filled($brand['footer'] ?? null),
            'Paket dan kuota tersedia' => Package::where('max_posters', '>', 0)->where('publication_count', '>', 0)->count() >= 6,
            'Harga dan benefit sudah diisi' => Package::where('type', 'paid')->where('price', '>', 0)->whereNotNull('benefits')->count() >= 4,
            'Minimal satu paket aktif' => Package::where('is_active', true)->exists(),
            'Pembayaran telah dikonfigurasi' => app(PaymentGateway::class)->driver()->channels() !== [],
            'SMTP telah dikonfigurasi' => config('mail.default') === 'smtp' && filled(config('mail.mailers.smtp.host')),
            'Nomor kontak WhatsApp diisi' => filled($contact['whatsapp'] ?? null),
            'Identitas penerbit invoice diisi' => filled($invoice['legal_name'] ?? null) && filled($invoice['address'] ?? null),
            'Mode pajak dipilih' => isset(Settings::get('tax')['mode']),
            'Jam dan kapasitas posting diisi' => filled(Settings::get('schedule')['opens'] ?? null) && (Settings::get('schedule')['capacity'] ?? 0) > 0,
            'Konten landing page diisi' => filled($landing['headline'] ?? null) && filled($landing['hero_image'] ?? null),
            'Pembayaran terverifikasi tercatat' => PaymentAttempt::where('status', 'paid')->exists(),
        ];
    }
}
