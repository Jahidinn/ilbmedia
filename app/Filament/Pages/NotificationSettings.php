<?php

namespace App\Filament\Pages;

use App\Filament\Support\Access;
use App\Filament\Support\Fields;
use App\Models\Setting;
use App\Services\Audit;
use App\Services\Settings;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\Rule;

class NotificationSettings extends Page
{
    use Access;

    protected const PERMISSION = 'settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBell;

    protected static ?string $title = 'Notifikasi email';

    protected static ?string $slug = 'notifikasi';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected string $view = 'filament.settings';

    public ?array $data = [];

    private const EVENTS = [
        'item.cancelled' => 'Item dibatalkan',
        'access' => 'Tautan akses pelanggan', 'order.new_admin' => 'Pesanan baru (admin)', 'material.new_admin' => 'Materi baru (admin)',
        'payment.paid' => 'Pembayaran diterima', 'invoice.resend' => 'Kirim tautan invoice',
        'verification.approved' => 'Pengajuan disetujui', 'verification.rejected' => 'Pengajuan ditolak',
        'material.submitted' => 'Materi masuk', 'material.approved' => 'Materi disetujui', 'material.revision' => 'Materi perlu revisi',
        'schedule.confirmed' => 'Jadwal dikonfirmasi', 'schedule.changed' => 'Jadwal diubah', 'publication.published' => 'Posting terbit',
        'insight.released' => 'Insight terbit', 'order.completed' => 'Pesanan selesai', 'posting.reminder' => 'Reminder posting',
        'posting.overdue' => 'Posting terlambat', 'insight.reminder' => 'Reminder insight', 'insight.overdue' => 'Insight terlambat',
    ];

    public function mount(): void
    {
        $this->fillEvent('access');
    }

    private function fillEvent(string $event): void
    {
        $this->form->fill(['event' => $event] + Settings::get('notification_'.$event) + ['active' => true]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Select::make('event')->label('Jenis pemberitahuan')->options(self::EVENTS)->required()->live()
                ->rule(Rule::in(array_keys(self::EVENTS)))->afterStateUpdated(fn ($state) => isset(self::EVENTS[$state]) ? $this->fillEvent($state) : null),
            Toggle::make('active')->label('Kirim notifikasi')->default(true)->disabled(fn ($get) => $get('event') === 'access'),
            Fields::text('title', 'Subjek (kosong = bawaan)', 140),
            Textarea::make('body')->label('Isi email (kosong = bawaan)')->rows(5)->maxLength(2800),
        ]);
    }

    public function save(): void
    {
        self::authorise();
        $data = $this->form->getState();
        $event = $data['event'];
        $value = array_filter(['title' => $data['title'] ?? null, 'body' => $data['body'] ?? null], fn ($v) => filled($v));
        $value['active'] = $event === 'access' || ($data['active'] ?? true);
        Setting::updateOrCreate(['key' => 'notification_'.$event], ['value' => $value]);
        Audit::record('notification.template_updated', context: ['event' => $event]);
        Notification::make()->title('Template disimpan')->success()->send();
    }
}
