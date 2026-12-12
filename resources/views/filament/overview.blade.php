<x-filament-panels::page>
    @if($failedNotices = $this->failedNotices())
        <div role="alert" class="rounded-md border admin-warning p-4">
            {{ $failedNotices }} notifikasi gagal dikirim.
            <a class="font-semibold underline" href="{{ \App\Filament\Pages\NotificationHistory::getUrl() }}">Lihat riwayat notifikasi</a>
        </div>
    @endif
    @php
        $counts = $this->overview();
        $operations = auth()->user()->canDo('operations');
        $tiles = \Illuminate\Support\Arr::only($counts, ['Posting hari ini', 'Posting terlambat', 'Review materi', 'Pembayaran diterima hari ini', 'Invoice lunas']);
        $remaining = \Illuminate\Support\Arr::except(array_diff_key($counts, $tiles), ['Antrean jadwal', 'Insight belum tersedia']);
        $tileIcons = [
            'Posting hari ini' => 'heroicon-o-calendar-days',
            'Posting terlambat' => 'heroicon-o-clock',
            'Review materi' => 'heroicon-o-clipboard-document-check',
            'Pembayaran diterima hari ini' => 'heroicon-o-banknotes',
            'Invoice lunas' => 'heroicon-o-document-text',
        ];
    @endphp
    @if($counts)
        <div class="editorial-dashboard" wire:poll.90s.visible>
            <dl class="dashboard-tiles">
                @foreach($tiles as $label => $value)
                    <div @class(['dashboard-tile', 'dashboard-tile-lead' => $loop->first])>
                        <dt><span class="dashboard-mark"><x-dynamic-component :component="$tileIcons[$label]" class="size-4" aria-hidden="true"/></span>{{ $label }}</dt><dd>{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
            @if($operations)
                <nav class="dashboard-actions" aria-label="Tugas operasional">
                    <a href="{{ \App\Filament\Pages\Orders::getUrl() }}">
                        <span class="dashboard-mark"><x-heroicon-o-clipboard-document-check class="size-4" aria-hidden="true"/></span>
                        <span>Review materi</span><span class="dashboard-action-count">{{ $counts['Review materi'] }}</span>
                    </a>
                    <a href="{{ \App\Filament\Pages\PostingCenter::getUrl() }}">
                        <span class="dashboard-mark"><x-heroicon-o-calendar-days class="size-4" aria-hidden="true"/></span>
                        <span>Antrean jadwal</span><span class="dashboard-action-count">{{ $counts['Antrean jadwal'] }}</span>
                    </a>
                    <a href="{{ \App\Filament\Pages\InsightCenter::getUrl() }}">
                        <span class="dashboard-mark"><x-heroicon-o-chart-bar class="size-4" aria-hidden="true"/></span>
                        <span>Insight belum tersedia</span><span class="dashboard-action-count">{{ $counts['Insight belum tersedia'] }}</span>
                    </a>
                </nav>
                <div class="dashboard-workbench">
                    <section class="dashboard-panel" aria-labelledby="agenda-dashboard">
                        <div class="dashboard-panel-header">
                            <div><h2 id="agenda-dashboard">Agenda publikasi</h2><p>Hari ini dan besok · WIB</p></div>
                            <a href="{{ \App\Filament\Pages\PublicationCalendar::getUrl() }}">Buka kalender</a>
                        </div>
                        @forelse($this->agenda() as $publication)
                            @if($loop->first)<ul class="dashboard-agenda-list">@endif
                            <li>
                                <time datetime="{{ $publication->scheduled_at->toIso8601String() }}">{{ $publication->scheduled_at->copy()->timezone(config('ilb.timezone'))->locale('id')->translatedFormat('d M, H:i') }}</time>
                                <div>
                                    <a href="{{ \App\Filament\Pages\PostingCenter::getUrl(['tableSearch' => $publication->item->event_name]) }}">{{ $publication->item->event_name }}</a>
                                    <p>{{ $publication->assignee?->name ?? 'Belum ada PIC' }}</p>
                                </div>
                            </li>
                            @if($loop->last)</ul>@endif
                        @empty
                            <p class="dashboard-empty">Belum ada posting terjadwal untuk hari ini atau besok.</p>
                        @endforelse
                    </section>
                    <section class="dashboard-panel" aria-labelledby="queues-dashboard">
                        <div class="dashboard-panel-header"><h2 id="queues-dashboard">Antrean kerja</h2></div>
                        <dl class="dashboard-queues">
                            @foreach($remaining as $label => $value)
                                <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                            @endforeach
                        </dl>
                    </section>
                </div>
            @endif
        </div>
    @endif
    @if($setup = $this->setup())
        <x-filament::section heading="Persiapan awal">
            <ul class="grid gap-3 sm:grid-cols-2">
                @foreach($setup as $task=>$done)<li><span class="{{ $done ? 'text-green-800 dark:text-green-300' : 'text-gray-600 dark:text-gray-300' }}">{{ $done ? 'Selesai' : 'Perlu dilengkapi' }}</span> · {{ $task }}</li>@endforeach
            </ul>
            <a class="mt-3 inline-flex min-h-11 items-center font-semibold admin-link underline" href="{{ \App\Filament\Pages\BusinessSettings::getUrl() }}">Buka pengaturan</a>
        </x-filament::section>
    @endif
</x-filament-panels::page>
