@php
    $slots = isset($publication) ? collect([$publication]) : $item->publications;
    $customer = $item->order->customer_snapshot;
    $whatsapp = 'https://wa.me/'.ltrim($customer['whatsapp'],'+').'?text='.rawurlencode('Halo, kami ingin membahas pesanan '.$item->order->code.' untuk '.$item->event_name.'.');
@endphp
<div class="space-y-4">
    <div><p class="text-lg font-bold">{{ $item->event_name }}</p><p>{{ $item->order->code }} · {{ $item->package_snapshot['name'] }}</p><p>{{ $customer['name'] }} · {{ $customer['email'] }}</p>
    <a class="inline-flex min-h-11 items-center font-semibold admin-link underline" href="{{ $whatsapp }}" target="_blank" rel="noopener">Hubungi pelanggan via WhatsApp</a></div>
    @if($item->verification_data)<div><p class="font-semibold">Data pengajuan</p>
        @foreach($item->verification_data as $key=>$value)
            <p>{{ ['instagram_username'=>'Nama pengguna','instagram_url'=>'Profil Instagram','evenverse_url'=>'Event Evenverse','follow_confirmed'=>'Pernyataan mengikuti akun'][$key] ?? $key }} · {{ $value }}</p>
            @if(in_array($key,['instagram_url','evenverse_url'],true))<a class="inline-flex min-h-11 items-center admin-link underline" href="{{ $value }}" target="_blank" rel="noopener">Periksa tautan</a>@endif
        @endforeach
    </div>@endif
    @foreach([$item->event_notes,$item->customer_notes,$item->review_notes] as $note)@if($note)<p class="whitespace-pre-wrap">{{ $note }}</p>@endif @endforeach
    @foreach($slots as $slot)
        @php($slot->setRelation('item', $item))
        <section class="space-y-2 rounded-md border admin-divider p-3" wire:key="posting-{{ $slot->id }}">
            <h3 class="font-semibold">Posting {{ $slot->sequence }} · {{ $slot->invited() ? 'Undangan pelanggan' : 'Posting ILB' }}</h3>
            <p>Permintaan · {{ \App\Services\Labels::date($slot->requested_at) }} · Jadwal final · {{ \App\Services\Labels::date($slot->scheduled_at) }}</p>
            @if($slot->request_notes)<p>{{ $slot->request_notes }}</p>@endif
            @if($slot->admin_notes)<p>Catatan internal · {{ $slot->admin_notes }}</p>@endif
            @if($slot->invited())
                <p>{{ $slot->inviteLabel() }} · {{ $slot->invite_note }}</p>
                @include('filament.copy-text', ['label' => 'Pengirim', 'text' => '@'.$slot->sender_handle])
                <p>Tujuan {{ '@'.\App\Services\InstagramPublication::account() }}</p>
                @if($slot->invite_url)<a class="admin-link underline" href="{{ $slot->invite_url }}" target="_blank" rel="noopener">Periksa postingan pelanggan</a>@endif
            @else
                @foreach($slot->tags() as $tag)
                    @include('filament.copy-text', ['label' => $slot->participant_tagged ? 'Sudah ditag' : 'Tag Instagram', 'text' => '@'.$tag])
                @endforeach
                @foreach($slot->collaborators ?? [] as $partner)
                    @include('filament.copy-text', ['label' => $slot->collaborators_sent ? 'Sudah diundang' : 'Undang kolaborator', 'text' => '@'.$partner])
                @endforeach
                @if(! $slot->usesSlides() && filled($slot->captionForPosting()))
                    @include('filament.copy-text', ['label' => 'Caption', 'text' => $slot->captionForPosting()])
                @endif
                @php($posters = $slot->postersForPosting())
                @if($posters->isNotEmpty())
                    <div x-data="{ slide: 0 }" class="space-y-2">
                        @foreach($posters as $file)
                            <div x-show="slide === {{ $loop->index }}" class="space-y-2">
                                <a href="{{ route('admin.file',[$file,'inline'=>1]) }}" target="_blank" rel="noopener">
                                    <img class="h-56 w-full object-contain" src="{{ route('admin.file',[$file,'preview'=>1]) }}" alt="Poster {{ $loop->iteration }}" loading="lazy">
                                </a>
                                <a class="admin-link underline" href="{{ route('admin.file',$file) }}">Unduh asli</a>
                                @if($slot->usesSlides())
                                    @include('filament.copy-text', ['label' => 'Caption poster '.$loop->iteration, 'text' => $slot->slideCaptions()[$file->id] ?? ''])
                                @endif
                            </div>
                        @endforeach
                        @if($posters->count() > 1)
                            <div class="flex items-center justify-between">
                                <button type="button" class="min-h-11 admin-link" x-on:click="slide--" x-bind:disabled="slide === 0">← Sebelumnya</button>
                                <span><span x-text="slide + 1"></span> / {{ $posters->count() }}</span>
                                <button type="button" class="min-h-11 admin-link" x-on:click="slide++" x-bind:disabled="slide === {{ $posters->count()-1 }}">Berikutnya →</button>
                            </div>
                        @endif
                    </div>
                    <a class="inline-flex min-h-11 items-center font-semibold admin-link underline" href="{{ route('admin.zip', [$item, 'publication' => $slot->id]) }}">Unduh semua poster ZIP</a>
                @endif
            @endif
            @if($slot->instagram_url)<a class="admin-link underline" href="{{ $slot->instagram_url }}" target="_blank" rel="noopener">Buka Instagram</a>@endif
        </section>
    @endforeach
</div>
