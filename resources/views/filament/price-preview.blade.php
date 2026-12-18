<x-filament-panels::page>
    <form wire:submit="calculate" class="space-y-4">
        {{ $this->form }}
        <x-filament::button type="submit">Hitung harga</x-filament::button>
        @error('voucher')<p class="text-red-800">{{ $message }}</p>@enderror
        @error('cart')<p class="text-red-800">{{ $message }}</p>@enderror
        @error('whatsapp')<p class="text-red-800">{{ $message }}</p>@enderror
    </form>
    @if($result)<x-filament::section heading="Ringkasan harga">
        <dl class="space-y-2">
            @foreach(['unit'=>'Subtotal','promo'=>'Potongan promo','voucher'=>'Potongan voucher','tax_base'=>'Dasar pajak','tax'=>'Pajak','platform_fee'=>'Biaya platform','total'=>'Total'] as $field=>$label)
                <div class="flex justify-between gap-3"><dt>{{ $label }}</dt><dd>{{ \App\Services\Labels::rupiah($result[$field]) }}</dd></div>
            @endforeach
        </dl>
    </x-filament::section>@endif
</x-filament-panels::page>
