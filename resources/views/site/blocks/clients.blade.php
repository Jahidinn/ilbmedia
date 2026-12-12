@if(!empty($landing['clients']))
    <section class="client-strip wrap" aria-labelledby="clients-title" x-data="clientStrip">
        <header>
            <h2 id="clients-title">Klien kami</h2>
            <div class="client-controls" x-cloak x-show="previous || next">
                <button type="button" class="icon-button" aria-label="Logo sebelumnya" aria-controls="client-logos"
                    :disabled="!previous" @click="move(-1)"><x-ilb-icon name="arrow-right"/></button>
                <button type="button" class="icon-button" aria-label="Logo berikutnya" aria-controls="client-logos"
                    :disabled="!next" @click="move(1)"><x-ilb-icon name="arrow-right"/></button>
            </div>
        </header>
        <ul id="client-logos" x-ref="logos" tabindex="0" aria-labelledby="clients-title"
            @scroll.passive="update()" @resize.window="update()">
            @foreach($landing['clients'] as $client)
                <li>
                    <img src="{{ asset('storage/'.$client['logo']) }}" alt="{{ $client['name'] }}"
                        width="160" height="64" loading="lazy" decoding="async">
                </li>
            @endforeach
        </ul>
    </section>
@endif
