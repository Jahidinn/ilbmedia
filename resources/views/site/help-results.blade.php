<div class="help-grid">
@forelse($articles as $entry)
    <a class="panel help-card" href="{{ route('help.show',$entry->slug) }}"><span class="eyebrow">{{ $entry->category }}</span><strong>{{ $entry->title }}</strong><x-ilb-icon name="arrow-up-right" :size="18"/></a>
@empty<p>Belum ada artikel yang sesuai. <a class="text-link" href="{{ \App\Services\Labels::adminContactUrl() }}" target="_blank" rel="noopener noreferrer">Hubungi admin</a>.</p>
@endforelse
</div>
{{ $articles->links() }}
