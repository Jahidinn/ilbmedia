<?php

namespace App\Filament\Pages;

use App\Filament\Support\Fields;
use App\Models\Publication;
use App\Services\Labels;
use App\Services\Media;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class InsightCenter extends PostingCenter
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?string $slug = 'insight-center';

    protected static ?string $title = 'Insight Center';

    public function table(Table $table): Table
    {
        return parent::table($table)->modifyQueryUsing(fn ($query) => $query->where('status', 'published')->where('insight_status', '!=', 'not_required')->with(['insights.files', 'insights.deadline', 'insightDeadlines.report']))
            ->defaultSort('insight_due_at');
    }

    protected function columns(): array
    {
        return [
            TextColumn::make('item.event_name')->label('Event')->searchable()->wrap(),
            TextColumn::make('item.package_snapshot.name')->label('Paket'),
            TextColumn::make('sequence')->label('Posting ke'),
            TextColumn::make('published_at')->label('Terbit WIB')->dateTime('d/m/Y H:i', config('ilb.timezone'))->sortable(),
            TextColumn::make('insight_due_at')->label('Deadline WIB')->dateTime('d/m/Y H:i', config('ilb.timezone'))->sortable(),
            TextColumn::make('additionalReports')->label('Laporan tambahan')->state(fn (Publication $record) => $record->insightDeadlines->isEmpty()
                ? '—'
                : $record->insightDeadlines->whereNotNull('released_at')->count().' / '.$record->insightDeadlines->count()),
            Fields::status('insight_status', 'Status')->state(fn (Publication $record) => $record->insight_status !== 'available' && $record->insight_due_at?->isPast() ? 'overdue' : $record->insight_status),
            TextColumn::make('assignee.name')->label('PIC'),
        ];
    }

    protected function filters(): array
    {
        return [
            Fields::packageFilter('item.package'),
            Fields::dateFilter('published_at'),
            SelectFilter::make('assigned_to')->label('PIC')->options(fn () => Fields::people()),
            SelectFilter::make('insight')->label('Insight')->options([
                'available' => 'Utama tersedia', 'pending' => 'Utama belum tersedia',
                'due' => 'Utama mendekati tenggat', 'overdue' => 'Utama terlambat',
                'additional_pending' => 'Tambahan belum tersedia', 'additional_overdue' => 'Tambahan terlambat',
            ])
                ->query(fn ($query, $data) => match ($data['value'] ?? '') {
                    'available' => $query->where('insight_status', 'available'),
                    'pending' => $query->whereIn('insight_status', ['pending', 'overdue']),
                    'due' => $query->where('insight_status', 'pending')->whereBetween('insight_due_at', [now(), now()->addHours(12)]),
                    'overdue' => $query->whereIn('insight_status', ['pending', 'overdue'])->where('insight_due_at', '<', now()),
                    'additional_pending' => $query->whereHas('insightDeadlines', fn ($deadlines) => $deadlines->whereNull('released_at')),
                    'additional_overdue' => $query->whereHas('insightDeadlines', fn ($deadlines) => $deadlines->whereNull('released_at')->where('due_at', '<', now())),
                    default => $query,
                }),
        ];
    }

    protected function actions(): array
    {
        return [
            Action::make('reports')->label('Lihat laporan')->modalSubmitAction(false)
                ->modalContent(fn (Publication $record) => view('filament.insight-reports', ['publication' => $record])),
            Action::make('insight')->label('Tambah insight')->schema([
                Select::make('deadline')->label('Tenggat laporan')->placeholder('Laporan utama atau di luar jadwal')
                    ->options(fn (Publication $record) => $record->insightDeadlines->filter(fn ($deadline) => ! $deadline->report)
                        ->mapWithKeys(fn ($deadline) => [$deadline->id => $deadline->label().' · '.Labels::date($deadline->due_at)])->all()),
                DatePicker::make('captured_on')->label('Tanggal pengambilan')->maxDate(fn () => today(config('ilb.timezone')))->default(fn () => today(config('ilb.timezone')))->required(),
                FileUpload::make('files')->label('Screenshot insight')->image()->multiple()->required()->storeFiles(false)
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(config('ilb.max_file_kb'))
                    ->maxFiles(fn (Publication $record) => $record->item->package_snapshot['max_insight_files']),
                Textarea::make('notes')->label('Catatan')->maxLength(2000),
                Toggle::make('release')->label('Tampilkan kepada pelanggan')->default(true),
            ])->action(function (Publication $record, array $data) {
                self::authorise();
                app(Media::class)->insight($record, $data);
                Notification::make()->title('Insight disimpan')->success()->send();
            }),
            Action::make('editScreenshots')->label('Kelola screenshot')
                ->visible(fn (Publication $record) => $record->insights->isNotEmpty())
                ->schema([
                    Select::make('report')->label('Laporan')->options(fn (Publication $record) => $record->insights->mapWithKeys(fn ($report) => [$report->id => $report->captured_on->toDateString().' · #'.$report->id])->all())->required()->live(),
                    Select::make('remove')->label('Screenshot yang akan dihapus')->multiple()
                        ->options(fn (Publication $record, Get $get) => $record->insights->firstWhere('id', $get('report'))?->files->mapWithKeys(fn ($file) => [$file->id => 'Screenshot '.$file->position])->all() ?? []),
                    FileUpload::make('files')->label('Screenshot tambahan atau pengganti')->image()->multiple()->storeFiles(false)
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(config('ilb.max_file_kb'))
                        ->maxFiles(fn (Publication $record) => $record->item->package_snapshot['max_insight_files']),
                ])->action(function (Publication $record, array $data) {
                    self::authorise();
                    app(Media::class)->updateInsight($record->insights()->findOrFail($data['report']), $data);
                    Notification::make()->title('Screenshot diperbarui')->success()->send();
                }),
            Action::make('release')->label('Terbitkan draf')->visible(fn (Publication $record) => $record->insights->contains(fn ($report) => ! $report->released_at))
                ->schema([Select::make('report')->label('Draf laporan')->options(fn (Publication $record) => $record->insights->whereNull('released_at')->mapWithKeys(fn ($report) => [$report->id => $report->captured_on->toDateString().' · #'.$report->id])->all())->required()])
                ->action(function (Publication $record, array $data) {
                    self::authorise();
                    app(Media::class)->release($record->insights()->findOrFail($data['report']));
                    Notification::make()->title('Insight diterbitkan')->success()->send();
                }),
        ];
    }
}
