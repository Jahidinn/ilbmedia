@if($packages->isNotEmpty())
<section class="landing-section landing-comparison" id="bandingkan">
    <div class="wrap">
        <details @if(request()->routeIs('packages')) open @endif>
            <summary><span><x-ilb-icon name="layers" :size="17"/> Bandingkan paket</span><x-ilb-icon name="chevron-down" :size="18"/></summary>
            <div class="landing-table" tabindex="0" role="region" aria-label="Perbandingan paket publikasi">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Manfaat</th>
                            @foreach($packages as $package)
                                <th scope="col"><a href="{{ route('packages.show', $package) }}">{{ $package->name }}</a></th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        <tr><th scope="row">Jumlah posting</th>@foreach($packages as $package)<td>{{ $package->publication_count }}</td>@endforeach</tr>
                        <tr><th scope="row">Batas poster</th>@foreach($packages as $package)<td>{{ $package->max_posters }}</td>@endforeach</tr>
                        <tr><th scope="row">Screenshot insight</th>@foreach($packages as $package)<td>{{ $package->includes_insight ? 'Termasuk' : '—' }}</td>@endforeach</tr>
                        <tr><th scope="row">Ajukan jadwal</th>@foreach($packages as $package)<td>{{ $package->allow_schedule_request ? 'Bisa' : '—' }}</td>@endforeach</tr>
                    </tbody>
                </table>
            </div>
        </details>
    </div>
</section>
@endif
