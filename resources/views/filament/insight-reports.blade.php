@if($publication->insightDeadlines->isNotEmpty())
    <div class="space-y-1 text-sm">
        <p class="font-semibold">Jadwal tambahan</p>
        @foreach($publication->insightDeadlines as $deadline)
            <p>{{ $deadline->label() }} · {{ \App\Services\Labels::date($deadline->due_at) }} · {{ $deadline->released_at ? 'Dirilis' : ($deadline->due_at->isPast() ? 'Terlambat' : 'Menunggu') }}</p>
        @endforeach
    </div>
@endif
<div class="space-y-4">
    <a class="inline-flex min-h-11 items-center admin-link underline" href="{{ $publication->instagram_url }}" target="_blank" rel="noopener">Buka posting Instagram</a>
    @forelse($publication->insights as $report)
        <div class="border-t admin-divider pt-3"><p class="font-semibold">{{ $report->captured_on->format('d/m/Y') }} · {{ $report->released_at ? 'Terbit' : 'Draf' }}</p>
        <p>{{ $report->notes }}</p>
        @foreach($report->metrics ?? [] as $label=>$value)<p>{{ ucfirst($label) }} · {{ $value }}</p>@endforeach
        <div class="grid grid-cols-2 gap-2">@foreach($report->files as $file)<a href="{{ route('admin.file',[$file,'inline'=>1]) }}" target="_blank" rel="noopener"><img class="h-28 w-full object-contain" src="{{ route('admin.file',[$file,'preview'=>1]) }}" alt="Buka screenshot insight"></a>@endforeach</div></div>
    @empty<p>Belum ada laporan insight.</p>@endforelse
</div>
