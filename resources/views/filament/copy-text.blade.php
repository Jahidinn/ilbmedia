<div x-data="{ copied:false }" class="space-y-1">
    <label class="font-semibold">{{ $label }}
        <textarea x-ref="value" readonly rows="{{ str_starts_with($label, 'Caption') ? 5 : 1 }}" class="block w-full rounded-md border admin-field p-2 text-base">{{ $text }}</textarea>
    </label>
    <button class="min-h-11 font-semibold admin-link underline" type="button"
        x-on:click="try { await navigator.clipboard.writeText($refs.value.value); copied = true } catch (error) { $refs.value.select(); copied = document.execCommand('copy') }"
        x-text="copied ? 'Disalin' : 'Salin {{ strtolower($label) }}'">Salin</button>
</div>
