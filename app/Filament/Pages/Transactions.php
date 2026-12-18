<?php

namespace App\Filament\Pages;

use App\Filament\Support\Access;
use App\Filament\Support\Fields;
use App\Models\PaymentAttempt;
use App\Services\Labels;
use App\Services\MidtransMethod;
use App\Services\PaymentGateway;
use App\Services\Xendit;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Symfony\Component\HttpKernel\Exception\HttpException;

class Transactions extends Page implements HasTable
{
    use Access, InteractsWithTable;

    protected const PERMISSION = 'finance';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static ?string $title = 'Transaksi';

    protected static ?string $slug = 'transaksi';

    protected static string|\UnitEnum|null $navigationGroup = 'Bisnis';

    protected string $view = 'filament.table';

    public function table(Table $table): Table
    {
        return $table->query(PaymentAttempt::query()->with('order')->withSum(['refunds as refund_total' => fn ($q) => $q->where('status', 'succeeded')], 'amount'))
            ->stackedOnMobile()->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('order.code')->label('Pesanan')->searchable(),
                TextColumn::make('reference')->label('Referensi')->searchable()->copyable()->wrap(),
                TextColumn::make('provider')->label('Penyedia'),
                TextColumn::make('channel')->label('Metode')->formatStateUsing(fn ($state) => MidtransMethod::LABELS[$state] ?? $state),
                TextColumn::make('mode')->label('Mode'),
                Fields::status('status', 'Status'),
                TextColumn::make('amount')->label('Nominal')->formatStateUsing(fn ($state) => Labels::rupiah((int) $state)),
                TextColumn::make('refund_total')->label('Refund dikonfirmasi')->default(0)->formatStateUsing(fn ($state) => Labels::rupiah((int) $state)),
                TextColumn::make('settlement_details.settlement_status')->label('Settlement Xendit')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('settlement_details.payment_fee')->label('Biaya peserta')->money('IDR')->toggleable(),
                TextColumn::make('settlement_details.merchant_fee')->label('Est. biaya merchant')->money('IDR')->toggleable(),
                TextColumn::make('settlement_details.fee_status')->label('Status biaya')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('settlement_details.fees.xendit_fee')->label('Biaya Xendit (Rp)')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('settlement_details.fees.value_added_tax')->label('PPN biaya (Rp)')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('settlement_details.fees.xendit_withholding_tax')->label('Pajak dipotong Xendit (Rp)')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('settlement_details.fees.third_party_withholding_tax')->label('Pajak dipotong pihak ketiga (Rp)')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('settlement_details.net_amount')->label('Neto versi Xendit (Rp)')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
            ])->filters([
                SelectFilter::make('status')->options(['paid' => 'Lunas', 'pending' => 'Menunggu', 'expired' => 'Kedaluwarsa', 'unknown' => 'Perlu rekonsiliasi', 'late_paid_review' => 'Pembayaran terlambat', 'duplicate_paid' => 'Bayar ganda']),
                SelectFilter::make('provider')->options(['midtrans' => 'Midtrans', 'xendit' => 'Xendit']),
                SelectFilter::make('mode')->options(['test' => 'Test', 'live' => 'Live']),
                Fields::dateFilter('created_at'),
            ])->recordActions([
                Action::make('reconcile')->label('Rekonsiliasi')->visible(fn (PaymentAttempt $record) => $record->provider === 'midtrans' || filled($record->request_id))
                    ->requiresConfirmation()->action(function (PaymentAttempt $record) {
                        self::authorise();
                        app(PaymentGateway::class)->driver($record)->reconcile($record);
                        Notification::make()->title('Rekonsiliasi selesai')->success()->send();
                    }),
                Action::make('syncSettlement')->label('Sinkronkan settlement')
                    ->visible(fn (PaymentAttempt $record) => $record->provider === 'xendit' && $record->payment_id && in_array($record->status, ['paid', 'late_paid_review', 'duplicate_paid'], true))
                    ->requiresConfirmation()->action(function (PaymentAttempt $record) {
                        self::authorise();
                        abort_unless($record->provider === 'xendit', 422);
                        try {
                            app(Xendit::class)->syncSettlement($record);
                            Notification::make()->title('Settlement Xendit diperbarui')->success()->send();
                        } catch (HttpException $exception) {
                            Notification::make()->title($exception->getMessage() ?: 'Sinkronisasi settlement gagal.')->warning()->send();
                        }
                    }),
                Action::make('attach')->label('Cocokkan ID Xendit')->visible(fn (PaymentAttempt $record) => $record->provider === 'xendit' && ! $record->request_id)
                    ->schema([Fields::text('request_id', 'ID payment request')->required()])
                    ->action(function (PaymentAttempt $record, array $data) {
                        self::authorise();
                        abort_unless($record->provider === 'xendit', 422);
                        app(Xendit::class)->attachRequest($record, $data['request_id']);
                        Notification::make()->title('Referensi diverifikasi')->success()->send();
                    }),
                Action::make('refund')->label('Ajukan refund')->color('warning')
                    ->visible(fn (PaymentAttempt $record) => in_array($record->status, ['paid', 'duplicate_paid', 'late_paid_review'], true)
                        && ($record->provider !== 'midtrans' || MidtransMethod::refundable($record->channel)))
                    ->schema([Fields::integer('amount', 'Nominal refund (Rp)', 10000000, 1)->required()])
                    ->action(function (PaymentAttempt $record, array $data) {
                        self::authorise();
                        app(PaymentGateway::class)->driver($record)->refund($record, (int) $data['amount']);
                        Notification::make()->title('Refund diajukan')->success()->send();
                    }),
            ]);
    }
}
