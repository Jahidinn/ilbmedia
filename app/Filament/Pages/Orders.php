<?php

namespace App\Filament\Pages;

use App\Filament\Support\Access;
use App\Filament\Support\Fields;
use App\Models\OrderItem;
use App\Services\OrderAccess;
use App\Services\Workflow;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class Orders extends Page implements HasTable
{
    use Access, InteractsWithTable;

    protected const PERMISSION = 'operations';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static ?string $title = 'Pesanan, verifikasi dan materi';

    protected static ?string $navigationLabel = 'Semua item pesanan';

    protected static string|\UnitEnum|null $navigationGroup = 'Operasional';

    protected string $view = 'filament.table';

    public function table(Table $table): Table
    {
        return $table->query(OrderItem::query()->with(['order.customer', 'package', 'files', 'publications']))
            ->stackedOnMobile()->defaultSort('id', 'desc')->paginated([10, 25, 50])
            ->columns([
                TextColumn::make('event_name')->label('Event')->searchable()->sortable()->wrap(),
                TextColumn::make('order.code')->label('Pesanan')->searchable(),
                TextColumn::make('order.customer.name')->label('Pelanggan')->searchable(),
                TextColumn::make('order.customer.email')->label('Email')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('order.customer.whatsapp')->label('WhatsApp')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('package_snapshot.name')->label('Paket'),
                Fields::status('status', 'Status item'),
            ])->filters([
                Fields::packageFilter('package'),
                SelectFilter::make('status')->label('Antrean')->options([
                    'pending_payment' => 'Menunggu pembayaran', 'pending_verification' => 'Menunggu verifikasi', 'under_review' => 'Review materi',
                    'revision_required' => 'Perlu revisi', 'scheduled' => 'Terjadwal', 'published' => 'Diposting', 'completed' => 'Selesai',
                    'cancelled' => 'Dibatalkan', 'verification_rejected' => 'Verifikasi ditolak',
                ]),
                SelectFilter::make('type')->label('Jenis paket')->options(['paid' => 'Berbayar', 'free' => 'Free', 'collaboration' => 'Kolaborasi'])
                    ->query(fn ($query, $data) => $query->when($data['value'] ?? null, fn ($q, $type) => $q->whereHas('order', fn ($order) => $order->where('type', $type)))),
                Fields::dateFilter('created_at'),
            ], layout: FiltersLayout::Modal)->recordActions([
                Action::make('detail')->label('Detail')->modalSubmitAction(false)->modalWidth('4xl')
                    ->modalContent(fn (OrderItem $record) => view('filament.item-detail', ['item' => $record])),
                Action::make('revoke')->label('Cabut akses pesanan')->color('warning')->requiresConfirmation()
                    ->modalDescription('Tautan dan sesi pelanggan yang masih aktif akan dicabut. Pelanggan tetap dapat meminta tautan baru melalui Cek pesanan.')
                    ->action(function (OrderItem $record) {
                        self::authorise();
                        app(OrderAccess::class)->revoke($record->order);
                        Notification::make()->title('Akses pelanggan dicabut')->success()->send();
                    }),
                Action::make('cancelItem')->label('Batalkan item')->color('danger')->requiresConfirmation()
                    ->visible(fn (OrderItem $record) => app(Workflow::class)->canCancel($record))
                    ->schema([Textarea::make('reason')->label('Alasan untuk pelanggan')->required()->maxLength(1000)])
                    ->action(function (OrderItem $record, array $data) {
                        self::authorise();
                        app(Workflow::class)->cancel($record, $data['reason']);
                        Notification::make()->title('Item pesanan dibatalkan')->success()->send();
                    }),
                $this->decision('verifyApprove', 'Setujui pengajuan', 'pending', true, true),
                $this->decision('verifyReject', 'Tolak pengajuan', 'pending', true, false),
                $this->decision('reviewApprove', 'Setujui materi', 'under_review', false, true),
                $this->decision('reviewReturn', 'Minta perbaikan', 'under_review', false, false),
            ])->emptyStateHeading('Belum ada item pesanan yang sesuai');
    }

    private function decision(string $key, string $label, string $status, bool $verify, bool $approve): Action
    {
        return Action::make($key)->label($label)
            ->visible(fn (OrderItem $record) => $record->status !== 'cancelled' && ($verify ? $record->verification_status : $record->material_status) === $status)
            ->schema([Textarea::make('reason')->label('Catatan untuk pelanggan')->required(! $approve)->maxLength(2000)])
            ->color($approve ? 'primary' : 'warning')
            ->action(function (OrderItem $record, array $data) use ($verify, $approve) {
                self::authorise();
                if ($verify) {
                    app(Workflow::class)->verify($record, $approve, $data['reason'] ?? null);
                } else {
                    app(Workflow::class)->review($record, $approve, $data['reason'] ?? null);
                }
                Notification::make()->title('Keputusan disimpan')->success()->send();
            });
    }
}
