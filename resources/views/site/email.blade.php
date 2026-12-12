<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $notice->title }}</title></head>
<body style="font-family:Arial,sans-serif;color:#172a46;background:#f3f7fc;padding:16px;line-height:1.55">
<div style="max-width:560px;margin:16px auto;padding:24px;border:1px solid #dfe8f4;border-top:3px solid #263d63;border-radius:12px;background:#fff">
<strong style="color:#263D63">ILB Media</strong>
<h1 style="font-size:22px;line-height:1.25;color:#1d3152">{{ $notice->title }}</h1>
<p>{{ $notice->message }}</p>
<p>Nomor pesanan <strong>{{ $notice->orderCode }}</strong></p>
@if($notice->url)<p><a style="display:inline-block;padding:12px 16px;border-radius:8px;background:#263d63;color:#fff;text-decoration:none" href="{{ $notice->url }}">{{ $notice->url === route('track') ? 'Cek status publikasi' : 'Buka pesanan' }}</a></p>@endif
</div></body></html>
