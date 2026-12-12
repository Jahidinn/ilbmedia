<?php

namespace App\Filament\Pages;

use App\Models\Publication;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;

class PublicationCalendar extends PostingCenter
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $slug = 'kalender';

    protected static ?string $title = 'Kalender publikasi';

    protected string $view = 'filament.calendar';

    public string $mode = 'agenda';

    public string $day = '';

    public function table(Table $table): Table
    {
        return parent::table($table)->modifyQueryUsing(fn ($query) => $query->whereNotNull('scheduled_at'))->defaultSort('scheduled_at');
    }

    public function calendar(): array
    {
        self::authorise();
        abort_unless(in_array($this->mode, ['week', 'month'], true), 422);
        $this->validate(['day' => 'nullable|date_format:Y-m-d']);
        $selected = $this->day ? Carbon::parse($this->day, config('ilb.timezone')) : now(config('ilb.timezone'));
        $start = $this->mode === 'week' ? $selected->copy()->startOfWeek() : $selected->copy()->startOfMonth()->startOfWeek();
        $end = $this->mode === 'week' ? $selected->copy()->endOfWeek() : $selected->copy()->endOfMonth()->endOfWeek();
        $slots = Publication::with('item')->whereIn('status', ['scheduled', 'published'])
            ->whereBetween('scheduled_at', [$start->copy()->utc(), $end->copy()->utc()])
            ->orderBy('scheduled_at')->get()->groupBy(fn (Publication $slot) => $slot->scheduled_at->copy()->timezone(config('ilb.timezone'))->toDateString());
        $weeks = [];
        for ($day = $start->copy(); $day->lte($end); $day->addDay()) {
            $weeks[] = ['date' => $day->copy(), 'slots' => $slots->get($day->toDateString(), collect())];
        }

        return ['label' => $selected->locale('id')->translatedFormat('F Y'), 'days' => $weeks];
    }
}
