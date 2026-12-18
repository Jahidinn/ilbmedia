<?php

namespace App\Filament\Pages;

use App\Filament\Support\Fields;
use App\Models\Setting;
use App\Services\Audit;
use App\Services\Identity;
use App\Services\MidtransMethod;
use App\Services\PaymentFees;
use App\Services\Settings;
use BackedEnum;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;

class BusinessSettings extends Page
{
    public static function canAccess(): bool
    {
        return auth()->user()?->canDo('settings') || auth()->user()?->canDo('finance');
    }

    private function groups(): array
    {
        return auth()->user()->canDo('settings') ? self::GROUPS : ['tax', 'invoice', 'payment'];
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $slug = 'pengaturan';

    protected static ?string $title = 'Pengaturan layanan';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected string $view = 'filament.settings';

    public ?array $data = [];

    private const GROUPS = ['brand', 'landing', 'seo', 'contact', 'schedule', 'tax', 'invoice', 'payment'];

    public function mount(): void
    {
        $data = collect($this->groups())->mapWithKeys(fn ($key) => [$key => Settings::get($key)])->all();
        if (isset($data['landing'])) {
            $data['landing'] += Settings::LANDING_DEFAULTS;
        }
        if (isset($data['contact'])) {
            $data['contact'] += ['multiple_captions' => true];
        }
        $data['payment'] = PaymentFees::settings();
        $this->form->fill($data);
    }

    private function paymentFields(): array
    {
        $amount = fn (string $path) => [
            Fields::integer($path.'.fixed', 'Nominal tetap (Rp)', 1000000)->required(),
            TextInput::make($path.'.percent')->label('Persentase (%)')->numeric()->minValue(0)->maxValue(100)->step(0.01)->rule('decimal:0,2')->required(),
        ];
        $fields = [
            Fields::integer('payment.expiry_minutes', 'Batas waktu pembayaran', 1440, 1)
                ->suffix('menit')->required()
                ->helperText('1–1.440 menit sejak transaksi Midtrans dibuat. Perubahan hanya berlaku untuk transaksi baru.'),
            Section::make('Biaya platform')->description('Ditanggung peserta sekali per pesanan berbayar. Nominal tetap ditambah persentase setelah diskon dan pajak.')->columns(2)->schema($amount('payment.platform')),
        ];
        foreach (MidtransMethod::LABELS as $code => $label) {
            $path = 'payment.methods.'.$code;
            $fields[] = Section::make($label)->columns(2)->collapsible()
                ->description($code === 'QRIS' ? 'Biaya QRIS ditanggung merchant.' : 'Pilih peserta hanya jika diizinkan oleh perjanjian kanal. Persentase dihitung setelah biaya platform.')
                ->schema([
                    Toggle::make($path.'.enabled')->label('Tampilkan saat aktif di Midtrans')->helperText(in_array($code, config('ilb.midtrans.channels'), true) ? null : 'Belum diaktifkan di konfigurasi server.'),
                    Select::make($path.'.payer')->label('Penanggung biaya')->options($code === 'QRIS' ? ['merchant' => 'Merchant'] : ['merchant' => 'Merchant', 'participant' => 'Peserta'])->required(),
                    ...$amount($path),
                ]);
        }

        return $fields;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Tabs::make('Pengaturan')->persistTabInQueryString()->columnSpanFull()->tabs([
                Tabs\Tab::make('Brand')->visible(fn () => auth()->user()->canDo('settings'))->columns(2)->schema([
                    Fields::text('brand.name', 'Nama brand')->required(),
                    Fields::text('brand.footer', 'Teks footer', 250),
                    Fields::image('brand.logo', 'Logo', 'branding'),
                    Fields::image('brand.favicon', 'Favicon', 'branding'),
                ]),
                Tabs\Tab::make('Landing & SEO')->visible(fn () => auth()->user()->canDo('settings'))->columns(2)->schema([
                    Fields::text('landing.headline', 'Judul utama', 95)->required(),
                    Fields::text('landing.cta', 'Tombol utama', 38)->required(),
                    Textarea::make('landing.description')->label('Deskripsi utama')->maxLength(260)->required()->columnSpanFull(),
                    Fields::image('landing.hero_image', 'Poster utama'),
                    Fields::text('landing.hero_alt', 'Teks alternatif poster utama', 170),
                    Fields::text('landing.followers', 'Pengikut Instagram', 20)->required(),
                    Fields::text('landing.visits', 'Kunjungan profil (30 hari)', 20)->required(),
                    Fields::text('landing.viewers', 'Penonton Instagram (30 hari)', 20)->required(),
                    Repeater::make('landing.clients')->label('Logo klien')
                        ->helperText('Urutkan logo dengan menyeret item. Kosongkan daftar untuk menyembunyikan bagian ini.')
                        ->schema([
                            Fields::text('name', 'Nama klien', 120)->required(),
                            Fields::image('logo', 'Logo klien', 'clients')->required(),
                        ])->columns(2)->defaultItems(0)->collapsible()
                        ->itemLabel(fn (array $state): ?string => $state['name'] ?? null)
                        ->addActionLabel('Tambah klien')->columnSpanFull(),
                    Select::make('landing.sections')->label('Bagian landing page dalam urutan tampil')->multiple()->reorderable()->options([
                        'proof' => 'Data aktual', 'steps' => 'Cara kerja', 'packages' => 'Paket berbayar', 'community' => 'Free dan Kolaborasi', 'compare' => 'Perbandingan', 'showcase' => 'Showcase', 'faq' => 'FAQ', 'contact' => 'Kontak',
                    ])->columnSpanFull(),
                    Fields::text('seo.title', 'Judul SEO', 100),
                    Textarea::make('seo.description')->label('Deskripsi SEO')->maxLength(240),
                    Fields::image('seo.image', 'Open Graph'),
                ]),
                Tabs\Tab::make('Kontak')->visible(fn () => auth()->user()->canDo('settings'))->columns(2)->schema([
                    Fields::text('contact.name', 'Nama atau deskripsi kontak'),
                    Fields::text('contact.whatsapp', 'WhatsApp', 35),
                    Fields::text('contact.email', 'Email')->email(),
                    Fields::text('contact.instagram', 'Nama akun Instagram', 31)->regex('/^@?[a-zA-Z0-9._]{1,30}$/D'),
                    Fields::text('contact.hours', 'Jam operasional'),
                    Toggle::make('contact.multiple_captions')->label('Izinkan caption per poster')->default(true),
                    Toggle::make('contact.active')->label('Tampilkan WhatsApp dan email'),
                    Textarea::make('contact.message')->label('Template WhatsApp')->maxLength(900)
                        ->helperText('Variabel yang tersedia {order_code} dan {event_name}')->columnSpanFull(),
                ]),
                Tabs\Tab::make('Jadwal')->visible(fn () => auth()->user()->canDo('settings'))->columns(2)->schema([
                    TimePicker::make('schedule.opens')->label('Buka WIB')->format('H:i')->seconds(false)->required(),
                    TimePicker::make('schedule.closes')->label('Tutup WIB')->format('H:i')->seconds(false)->required()->after('schedule.opens'),
                    Select::make('schedule.days')->label('Hari operasional')->multiple()->options([1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'])->required(),
                    TagsInput::make('schedule.holidays')->label('Hari libur')->extraInputAttributes(['data-holiday' => 'true'])->placeholder('Pilih tanggal')->nestedRecursiveRules(['date_format:Y-m-d']),
                    Fields::integer('schedule.lead_hours', 'Lead time (jam)', 720)->required(),
                    Fields::integer('schedule.interval', 'Interval slot (menit)', 180, 1)->required(),
                    Fields::integer('schedule.capacity', 'Maksimum posting per hari', 300, 1)->required(),
                    Fields::integer('schedule.reminder_minutes', 'Reminder sebelum posting (menit)', 1440)->required(),
                    Fields::integer('schedule.grace_minutes', 'Toleransi keterlambatan (menit)', 1440)->required(),
                    Toggle::make('schedule.allow_conflicts')->label('Izinkan beberapa publikasi di jam yang sama'),
                ]),
                Tabs\Tab::make('Pembayaran')->schema($this->paymentFields()),
                Tabs\Tab::make('Pajak')->columns(2)->schema([
                    Select::make('tax.mode')->label('Mode')->options(['off' => 'Nonaktif', 'inclusive' => 'Inklusif', 'exclusive' => 'Eksklusif'])->required(),
                    Fields::text('tax.name', 'Nama pajak'),
                    Fields::integer('tax.bps', 'Tarif (basis poin, 100 = 1%)', 10000)->required(),
                    DatePicker::make('tax.effective_date')->label('Tanggal efektif'),
                    Toggle::make('tax.show_checkout')->label('Tampilkan rincian pajak di checkout')->default(true),
                    Toggle::make('tax.show_invoice')->label('Tampilkan rincian pajak di invoice')->default(true),
                ]),
                Tabs\Tab::make('Invoice')->columns(2)->schema([
                    Fields::text('invoice.name', 'Nama penerbit')->required(),
                    Fields::text('invoice.legal_name', 'Nama legal'),
                    Fields::text('invoice.address', 'Alamat', 250),
                    Fields::text('invoice.website', 'Website')->rule('url:https'),
                    Fields::text('invoice.instagram', 'Instagram'),
                    Fields::text('invoice.email', 'Email')->email(),
                    Fields::text('invoice.whatsapp', 'WhatsApp', 35),
                    Fields::text('invoice.npwp', 'NPWP', 40),
                    Fields::text('invoice.title', 'Judul invoice', 28)->required(),
                    Fields::text('invoice.prefix', 'Prefix', 15)->alphaDash()->required(),
                    Select::make('invoice.number_period')->label('Periode nomor dokumen')
                        ->options(['monthly' => 'Tahunan dan bulanan', 'yearly' => 'Tahunan'])->default('monthly'),
                    Toggle::make('invoice.application_receipt')->label('Bukti pengajuan Free dan Kolaborasi'),
                    ColorPicker::make('invoice.accent')->label('Aksen'),
                    Fields::image('invoice.logo', 'Logo invoice', 'branding'),
                    Fields::image('invoice.signature', 'Tanda tangan', 'invoice-seals', private: true),
                    Fields::image('invoice.stamp', 'Stempel', 'invoice-seals', private: true),
                    Textarea::make('invoice.payment_information')->label('Informasi pembayaran')->maxLength(500),
                    Textarea::make('invoice.notes')->label('Catatan')->maxLength(2000),
                    Textarea::make('invoice.footer')->label('Footer invoice')->maxLength(500),
                ]),
            ]),
        ]);
    }

    public function save(): void
    {
        abort_unless(self::canAccess(), 403);
        $data = $this->form->getState();
        if (filled($data['contact']['whatsapp'] ?? null)) {
            $data['contact']['whatsapp'] = Identity::phone($data['contact']['whatsapp']);
        }
        DB::transaction(function () use ($data) {
            foreach ($this->groups() as $key) {
                if ($key === 'payment') {
                    Setting::firstOrCreate(['key' => $key], ['value' => []]);
                }
                $setting = Setting::where('key', $key)->lockForUpdate()->firstOrFail();
                $previous = $setting->value;
                if ($previous !== $data[$key]) {
                    $setting->update(['value' => $data[$key]]);
                    Audit::record('settings.'.$key, context: ['previous' => $previous, 'current' => $data[$key]]);
                }
            }
        }, 3);
        Notification::make()->title('Pengaturan disimpan')->success()->send();
    }
}
