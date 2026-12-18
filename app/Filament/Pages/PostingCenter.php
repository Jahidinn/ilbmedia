<?php

namespace App\Filament\Pages;

use App\Filament\Support\Access;
use App\Filament\Support\Fields;
use App\Models\Publication;
use App\Services\InstagramPublication;
use App\Services\Settings;
use App\Services\Workflow;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TimePicker;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PostingCenter extends Page implements HasTable
{
    use Access, InteractsWithTable;

    protected const PERMISSION = 'operations';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static ?string $slug = 'posting-center';

    protected static ?string $title = 'Posting Center';

    protected static string|\UnitEnum|null $navigationGroup = 'Operasional';

    protected string $view = 'filament.table';

    public function table(Table $table): Table
    {
        $actions = $this->actions();
        $primaryAction = array_shift($actions);

        return $table->query(Publication::query()->whereHas('item', fn ($q) => $q->where('material_status', 'approved'))
            ->with(['item.order.customer', 'item.files', 'item.publications', 'item.package', 'assignee']))
            ->stackedOnMobile()->defaultSort('scheduled_at')->paginated([10, 25, 50])
            ->columns($this->columns())->filters($this->filters(), layout: FiltersLayout::Modal)
            ->recordActions([$primaryAction, ActionGroup::make($actions)->label('Tindakan lain')])
            ->emptyStateHeading('Belum ada publikasi yang sesuai');
    }

    protected function columns(): array
    {
        return [
            TextColumn::make('item.event_name')->label('Event')->searchable()->wrap(),
            TextColumn::make('item.package_snapshot.name')->label('Paket'),
            TextColumn::make('item.order.code')->label('Pesanan')->searchable(),
            TextColumn::make('item.order.customer.name')->label('Pelanggan')->searchable()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('item.order.customer.whatsapp')->label('WhatsApp')->searchable()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('item.order.customer.email')->label('Email')->searchable()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('sequence')->label('Slot')->formatStateUsing(fn ($state, Publication $record) => $state.' / '.$record->item->package_snapshot['publication_count']),
            TextColumn::make('requested_at')->label('Permintaan WIB')->dateTime('d/m/Y H:i', config('ilb.timezone'))->sortable()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('scheduled_at')->label('Jadwal WIB')->dateTime('d/m/Y H:i', config('ilb.timezone'))->sortable(),
            Fields::status('status', 'Status'),
            TextColumn::make('posting_method')->label('Metode')->wrap()
                ->formatStateUsing(fn ($state, Publication $record) => $record->invited()
                    ? 'Dari @'.$record->sender_handle.' · '.$record->inviteLabel()
                    : 'Posting ILB'.($record->collaborators ? ($record->collaborators_sent ? ' · Diundang' : ' · Undang kolaborator') : '')),
            TextColumn::make('participant_handle')->label('Tag peserta')
                ->formatStateUsing(fn ($state, Publication $record) => $record->invited() ? '—' : '@'.implode(', @', $record->tags()).($record->participant_tagged ? ' · Ditag' : ' · Menunggu'))
                ->searchable()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('assignee.name')->label('PIC'),
        ];
    }

    protected function filters(): array
    {
        return [
            SelectFilter::make('window')->label('Agenda WIB')->options(['today' => 'Hari ini', 'tomorrow' => 'Besok', 'week' => 'Minggu ini', 'overdue' => 'Terlambat'])
                ->query(function ($query, $data) {
                    $local = now(config('ilb.timezone'));

                    return match ($data['value'] ?? '') {
                        'today' => $query->whereBetween('scheduled_at', [$local->copy()->startOfDay()->utc(), $local->copy()->endOfDay()->utc()]),
                        'tomorrow' => $query->whereBetween('scheduled_at', [$local->copy()->addDay()->startOfDay()->utc(), $local->copy()->addDay()->endOfDay()->utc()]),
                        'week' => $query->whereBetween('scheduled_at', [$local->copy()->startOfWeek()->utc(), $local->copy()->endOfWeek()->utc()]),
                        'overdue' => $query->where('status', 'scheduled')->where('scheduled_at', '<', now()->subMinutes(Settings::get('schedule')['grace_minutes'] ?? 15)),
                        default => $query,
                    };
                }),
            Fields::dateFilter('scheduled_at'),
            Fields::packageFilter('item.package'),
            SelectFilter::make('assigned_to')->label('PIC')->options(fn () => Fields::people()),
            SelectFilter::make('posting_method')->label('Metode')->options(['ilb' => 'Posting ILB', 'invite' => 'Undangan pelanggan']),
            SelectFilter::make('invite_status')->label('Undangan')->options(['sent' => 'Perlu verifikasi', 'missing' => 'Belum masuk', 'accepted' => 'Diterima']),
            SelectFilter::make('status')->label('Status')->options(['pending_schedule' => 'Menunggu jadwal', 'scheduled' => 'Terjadwal', 'published' => 'Diposting', 'cancelled' => 'Dibatalkan']),
            SelectFilter::make('type')->label('Jenis paket')->options(['paid' => 'Berbayar', 'free' => 'Free', 'collaboration' => 'Kolaborasi'])
                ->query(fn ($query, $data) => $query->when($data['value'] ?? null, fn ($q, $type) => $q->whereHas('item.order', fn ($order) => $order->where('type', $type)))),
            SelectFilter::make('payment_status')->label('Pembayaran')->options(['paid' => 'Lunas', 'no_payment_required' => 'Rp0', 'not_applicable' => 'Pengajuan', 'refunded' => 'Refund'])
                ->query(fn ($query, $data) => $query->when($data['value'] ?? null, fn ($q, $status) => $q->whereHas('item.order', fn ($order) => $order->where('payment_status', $status)))),
        ];
    }

    protected function actions(): array
    {
        return [
            Action::make('detail')->label(fn (Publication $record) => $record->invited() ? 'Detail undangan' : 'Poster & caption')->modalSubmitAction(false)->modalWidth('4xl')
                ->modalContent(fn (Publication $record) => view('filament.item-detail', ['item' => $record->item, 'publication' => $record])),
            Action::make('schedule')->label(fn (Publication $record) => $record->scheduled_at ? 'Ubah jadwal' : 'Konfirmasi jadwal')
                ->visible(fn (Publication $record) => in_array($record->status, ['pending_schedule', 'scheduled'], true))
                ->fillForm(function (Publication $record) {
                    $at = ($record->scheduled_at ?? $record->requested_at)?->copy()->timezone(config('ilb.timezone'));

                    return ['date' => $at?->format('Y-m-d'), 'time' => $at?->format('H:i'), 'notes' => $record->admin_notes, 'assigned_to' => $record->assigned_to];
                })->schema([
                    DatePicker::make('date')->label('Tanggal WIB')->required()->format('Y-m-d')->rule('date_format:Y-m-d'),
                    TimePicker::make('time')->label('Jam WIB')->seconds(false)->format('H:i')->required()->rule('date_format:H:i'),
                    Select::make('assigned_to')->label('PIC')->options(fn () => Fields::people())->searchable(),
                    Textarea::make('notes')->label('Catatan internal')->maxLength(1000),
                ])->action(function (Publication $record, array $data) {
                    self::authorise();
                    app(Workflow::class)->schedule($record, $data, true);
                    Notification::make()->title('Jadwal disimpan')->success()->send();
                }),
            Action::make('participantTag')->label(fn (Publication $record) => $record->participant_tagged ? 'Batalkan tanda tag' : 'Konfirmasi peserta ditag')
                ->visible(fn (Publication $record) => ! $record->invited() && $record->status === 'published' && filled($record->participant_handle))
                ->requiresConfirmation()->action(function (Publication $record) {
                    self::authorise();
                    app(Workflow::class)->markParticipantTagged($record, ! $record->participant_tagged);
                    Notification::make()->title('Status tag peserta disimpan')->success()->send();
                }),
            Action::make('outgoing')->label(fn (Publication $record) => $record->collaborators_sent ? 'Batalkan konfirmasi undangan' : 'Konfirmasi kolaborator diundang')
                ->visible(fn (Publication $record) => ! $record->invited() && $record->status === 'published' && filled($record->collaborators))
                ->requiresConfirmation()->action(function (Publication $record) {
                    self::authorise();
                    app(InstagramPublication::class)->confirmOutgoing($record, ! $record->collaborators_sent);
                    Notification::make()->title('Status undangan disimpan')->success()->send();
                }),
            Action::make('missing')->label('Undangan belum masuk / minta perbaikan')
                ->visible(fn (Publication $record) => $record->invited() && $record->status === 'scheduled' && $record->scheduled_at?->isPast())
                ->schema([Textarea::make('notes')->label('Pesan untuk pelanggan')->required()->maxLength(500)])
                ->action(function (Publication $record, array $data) {
                    self::authorise();
                    app(InstagramPublication::class)->invitation($record, false, $data['notes']);
                    Notification::make()->title('Permintaan perbaikan dicatat')->success()->send();
                }),
            Action::make('publish')->label(fn (Publication $record) => $record->invited() ? 'Konfirmasi kolaborasi aktif' : 'Tandai sudah diposting')
                ->visible(fn (Publication $record) => $record->status === 'scheduled' && (! $record->invited() || $record->invite_status === 'sent'))
                ->fillForm(fn (Publication $record) => ['instagram_url' => $record->invite_url])
                ->modalDescription(fn (Publication $record) => $record->invited() ? 'Pastikan undangan sudah diterima di Instagram dan akun ILB Media tercantum sebagai kolaborator.' : null)
                ->schema([
                    Fields::text('instagram_url', 'Permalink Instagram', 255)->rule('url:https')->required(),
                    Textarea::make('notes')->label('Catatan internal')->maxLength(1000),
                ])->action(function (Publication $record, array $data) {
                    self::authorise();
                    app(Workflow::class)->publish($record, $data['instagram_url'], $data['notes'] ?? null);
                    Notification::make()->title('Publikasi dicatat')->success()->send();
                }),
        ];
    }
}
