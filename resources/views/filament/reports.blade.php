<x-filament-panels::page>
    <form wire:submit="applyFilters" class="space-y-3">
        {{ $this->form }}
        <x-filament::button type="submit">Terapkan filter</x-filament::button>
        <a class="ml-2 inline-flex min-h-11 items-center font-semibold admin-link underline" href="{{ route('admin.reports.csv',array_filter($filters)) }}">Unduh CSV</a>
        @if(auth()->user()->canDo('finance'))
            <a class="ml-2 inline-flex min-h-11 items-center font-semibold admin-link underline" href="{{ route('admin.reports.csv',array_filter($filters) + ['view' => 'settlement']) }}">Unduh CSV settlement</a>
        @endif
    </form>
    @php($report = app(\App\Services\Reporting::class)->items($filters))
    <x-filament::section heading="Ringkasan filter">
        <p>{{ (clone $report)->count() }} item pesanan dalam {{ (clone $report)->distinct()->count('order_id') }} pesanan.</p>
        <p>CSV memuat rincian per item, termasuk jumlah publikasi, keterlambatan, insight, dan PIC. Peran keuangan juga melihat rincian harga.</p>
    </x-filament::section>
</x-filament-panels::page>
