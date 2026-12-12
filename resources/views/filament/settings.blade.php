<x-filament-panels::page>
    <form wire:submit="save" class="space-y-4">
        {{ $this->form }}
        <x-filament::button type="submit" wire:loading.attr="disabled" wire:target="save">Simpan pengaturan</x-filament::button>
        @if($this instanceof \App\Filament\Pages\BusinessSettings)
            <a class="ml-3 inline-flex min-h-11 items-center admin-link underline" href="{{ route('admin.invoice-template') }}" target="_blank" rel="noopener">Buka pratinjau invoice tersimpan</a>
        @endif
    </form>
</x-filament-panels::page>
