<x-filament-panels::page>
    @foreach(\App\Models\ContentEntry::where('kind','admin_guide')->where('published',true)->orderBy('sort_order')->get() as $guide)
        <x-filament::section :heading="$guide->title"><p class="whitespace-pre-wrap">{{ $guide->body }}</p></x-filament::section>
    @endforeach
</x-filament-panels::page>
