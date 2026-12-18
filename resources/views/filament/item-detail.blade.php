@php
    $caption = isset($publication) ? $publication->captionForPosting() : ($item->separateContent() ? null : $item->caption);
    $posters = isset($publication) ? $publication->postersForPosting() : ($item->separateContent() ? collect() : $item->activeFiles());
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
    @if($caption)
        <div x-data="{ copied:false }" class="space-y-2"><label class="font-semibold">Caption<textarea x-ref="caption" readonly class="block min-h-32 w-full rounded-md border admin-field p-3 text-base">{{ $caption }}</textarea></label>
            <button class="min-h-11 font-semibold admin-link underline" type="button"
                x-on:click="try { await navigator.clipboard.writeText($refs.caption.value); copied = true } catch (error) { $refs.caption.select(); copied = document.execCommand('copy') }">
                <span x-text="copied ? 'Caption disalin' : 'Salin caption'"></span>
            </button>
        </div>
    @endif
    @if($posters->isNotEmpty())
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
            @foreach($posters as $file)<div class="rounded-md border admin-divider p-2"><a href="{{ route('admin.file',[$file,'inline'=>1]) }}" target="_blank" rel="noopener"><img class="h-28 w-full object-contain" src="{{ route('admin.file',[$file,'preview'=>1]) }}" alt="Buka poster asli" loading="lazy"></a><a class="inline-flex min-h-11 items-center admin-link underline" href="{{ route('admin.file',$file) }}">Unduh asli</a></div>@endforeach
        </div>
        <a class="inline-flex min-h-11 items-center font-semibold admin-link underline" href="{{ route('admin.zip', isset($publication) ? [$item, 'publication' => $publication->id] : $item) }}">Unduh semua poster ZIP</a>
    @endif
    @unless(isset($publication))
        @foreach($item->publications as $slot)
            @if($item->separateContent() || $slot->participant_handle || ($item->publications->count() === 1 && $slot->caption_override))
                @php($slot->setRelation('item', $item))
                <details class="rounded-md border admin-divider p-3">
                    <summary class="cursor-pointer font-semibold">Materi posting ke-{{ $slot->sequence }}</summary>
                    @if($slot->participant_handle)<p>Tag Instagram {{ '@'.$slot->participant_handle }}</p>@endif
                    <p class="whitespace-pre-wrap">{{ $slot->captionForPosting() }}</p>
                    <a class="font-semibold underline" href="{{ route('admin.zip', [$item, 'publication' => $slot->id]) }}">Unduh ZIP konten {{ $slot->sequence }}</a>
                    <ul>
                        @foreach($slot->postersForPosting() as $file)
                            <li><a class="inline-flex min-h-11 items-center underline" href="{{ route('admin.file', [$file, 'inline' => 1]) }}" target="_blank" rel="noopener">Lihat poster {{ $loop->iteration }}</a></li>
                        @endforeach
                    </ul>
                </details>
            @endif
        @endforeach
    @endunless
    @if(isset($publication))
        @if($publication->participant_handle)
            <p>Tag Instagram <a class="font-semibold underline" href="https://www.instagram.com/{{ $publication->participant_handle }}/" target="_blank" rel="noopener">{{ '@'.$publication->participant_handle }}</a>
            · {{ $publication->participant_tagged ? 'Sudah ditag' : 'Menunggu konfirmasi' }}</p>
        @endif
        <div><p>Permintaan · {{ \App\Services\Labels::date($publication->requested_at) }}</p><p>Jadwal final · {{ \App\Services\Labels::date($publication->scheduled_at) }}</p>
        @if($publication->admin_notes)<p>{{ $publication->admin_notes }}</p>@endif
        <a class="inline-flex min-h-11 items-center admin-link underline" href="{{ $publication->instagram_url ?? 'https://www.instagram.com/info.lomba.beasiswa/' }}" target="_blank" rel="noopener">Buka Instagram</a></div>
    @endif
</div>
