# Domain dan HTTPS

1. Atur A/AAAA ke host Caddy, sesuai kapasitas IPv4/IPv6 server.
2. Izinkan port 80 dan 443. Set `APP_DOMAIN` dan `APP_URL=https://domain` pada `.env`.
3. Gunakan overlay production dan persist volume sertifikat. Caddy mengurus penerbitan dan pembaruan sertifikat jika DNS dan port benar.
4. Aktifkan cookie secure. Saat TLS berakhir di reverse proxy, batasi akses langsung ke aplikasi internal. Periksa URL absolut dalam email dan callback.
5. Uji URL lama, canonical dan sitemap. Cek `/admin` dan `/orders/*` menghasilkan noindex.
