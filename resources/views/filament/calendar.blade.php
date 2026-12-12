<x-filament-panels::page>
    <div class="flex flex-wrap items-end gap-3">
        <label class="grid gap-1 text-sm font-semibold">Tampilan
            <select class="min-h-11 rounded border admin-field px-2" wire:model.live="mode">
                <option value="agenda">Agenda</option><option value="week">Mingguan</option><option value="month">Bulanan</option>
            </select>
        </label>
        @if($mode !== 'agenda')
            <label class="grid gap-1 text-sm font-semibold">Tanggal acuan WIB
                <input class="min-h-11 rounded border admin-field px-2" type="date" wire:model.live="day">
            </label>
        @endif
    </div>
    @if($mode === 'agenda')
        {{ $this->table }}
    @else
        @php($calendar = $this->calendar())
        <x-filament::section :heading="$calendar['label']">
            <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-4 2xl:grid-cols-7">
                @foreach($calendar['days'] as $day)
                    <article class="min-w-0 rounded-md border admin-surface p-2">
                        <p class="text-sm font-bold admin-link">{{ $day['date']->locale('id')->translatedFormat('D, d') }}</p>
                        @foreach($day['slots'] as $slot)
                            <a class="mt-1 flex min-h-11 flex-col justify-center break-words rounded border admin-divider p-1 text-xs admin-link underline" href="{{ \App\Filament\Pages\PostingCenter::getUrl(['tableSearch'=>$slot->item->event_name]) }}">
                                <span>{{ $slot->scheduled_at->copy()->timezone(config('ilb.timezone'))->format('H:i') }} WIB</span>
                                <strong>{{ $slot->item->event_name }}</strong>
                            </a>
                        @endforeach
                    </article>
                @endforeach
            </div>
        </x-filament::section>
    @endif
</x-filament-panels::page>
