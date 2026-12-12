<a data-preview href="{{ route('orders.file',[$order,$file,'inline'=>1]) }}" data-download="{{ route('orders.file',[$order,$file]) }}">
    <img src="{{ route('orders.file',[$order,$file,'preview'=>1]) }}" alt="Lihat gambar ukuran asli" loading="lazy">
</a>
<a class="download-link text-link" href="{{ route('orders.file',[$order,$file]) }}">Unduh asli</a>
