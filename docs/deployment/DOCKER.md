# Docker Compose

`compose.yaml` menjalankan satu container aplikasi ServerSideUp untuk web, Horizon, dan task scheduler. Horizon dan scheduler berjalan sebagai service S6 di dalam container aplikasi. MySQL 8.4 dan Redis tetap menjadi service terpisah. Overlay `compose.dev.yaml` membuka port app dan Mailpit ke localhost. Overlay `compose.prod.yaml` menjalankan Caddy pada 80/443. Semua proses Laravel berjalan sebagai `www-data`.

`bash scripts/setup.sh` membuat secret jika masih kosong dan melakukan migrasi sebelum mulai melayani trafik. Image aplikasi menyertakan Node.js 24, npm, npx, dan node_modules agar Vite bisa dijalankan langsung sebagai www-data. Server Side Up FPM-NGINX dipin ke digest manifest yang dikonfirmasi tersedia di registry pada 30 November 2026.

Untuk pengembangan, jalankan setup di checkout tanpa `.env` atau salin `.env.docker.example` terlebih dahulu. Untuk produksi, gunakan `.env.production.example`, isi `APP_DOMAIN` dengan nama host, `APP_URL` dengan URL HTTPS lengkap, lalu lengkapi SMTP dan kredensial pembayaran. Jangan menimpa kunci instalasi lama.

Migrasi dan pengarsipan memakai container sekali jalan dengan entrypoint eksplisit agar Horizon dan scheduler tidak ikut berjalan. Deploy menghentikan aplikasi sebelum backup. Jika migrasi gagal, pertahankan mode pemeliharaan dan periksa skema sebelum melanjutkan atau memulihkan backup.

## ILB Media V2 melalui Cloudflare Tunnel

Untuk instalasi yang sudah berjalan, pertahankan file `.env`, kunci dan kredensial.
Sesuaikan nilai berikut dengan server aplikasi. Gunakan IP LAN yang dapat dijangkau
dari host tunnel dan batasi akses port ke host tunnel di firewall.

```dotenv
APP_ENV=production
APP_DOMAIN=v2.ilbmedia.web.id
APP_URL=https://v2.ilbmedia.web.id
COMPOSE_PROJECT_NAME=ilbmedia-v2
APP_IMAGE_TAG=v2-local
APP_BIND_IP=192.168.0.20
APP_PORT=8082
MYSQL_HOST_PORT=3307
```

Jika `APP_BIND_IP` diisi, semua skrip produksi memakai `compose.tunnel.yaml`.
Ingress cloudflared mengarah ke `http://192.168.0.20:8082`. Untuk tunnel di host
aplikasi, gunakan `127.0.0.1` pada kedua sisi. Instalasi Caddy lama dengan nama
proyek selain `ilbmedia-v2` tetap memakai `compose.prod.yaml` saat `APP_BIND_IP` kosong.

```sh
docker compose -f compose.yaml -f compose.tunnel.yaml config --services
docker compose -f compose.yaml -f compose.tunnel.yaml ps
bash scripts/healthcheck.sh
```

Setelah sinkronisasi awal, perbarui dengan `git pull --ff-only` lalu
`bash scripts/update.sh`. V2 berhenti sementara selama backup dan migrasi.
Pertahankan nama proyek agar volume MySQL, Redis dan media tetap sama.

## DBeaver melalui SSH ke LXC aplikasi

Overlay tunnel memetakan MySQL ke `127.0.0.1:${MYSQL_HOST_PORT:-3307}` pada host
aplikasi. Pertahankan `DB_PORT=3306` untuk koneksi Laravel di jaringan Docker.
Setelah mengubah port host di `.env`, jalankan perintah berikut saat restart
singkat MySQL dapat diterima.

```sh
docker compose -f compose.yaml -f compose.tunnel.yaml up -d --no-deps --wait mysql
docker compose -f compose.yaml -f compose.tunnel.yaml port mysql 3306
```

Di DBeaver, pilih MySQL dengan host `127.0.0.1`, port sesuai `MYSQL_HOST_PORT`,
serta database dan kredensial dari `.env`. Aktifkan SSH Tunnel ke
`app@192.168.0.20` pada port 22. Cloudflared tidak perlu diubah.

## Menjalankan npm di container aplikasi

Setelah perubahan Dockerfile, bangun ulang image dan buat ulang container aplikasi. Jalankan dari direktori proyek.

```sh
docker compose build app
docker compose -f compose.yaml -f compose.dev.yaml up -d --no-deps app
docker compose exec app npm --version
docker compose exec app npm run build
```

Untuk produksi, gunakan prosedur deploy agar overlay produksi tetap berlaku. Gunakan `docker compose exec app npm ci --include=dev` jika perlu memasang ulang dependensi. Perubahan di dalam container hilang saat container dibuat ulang. Perbarui sumber dan lockfile di repositori untuk perubahan permanen.

Referensi resmi

- [FPM-NGINX](https://serversideup.net/open-source/docker-php/docs/image-variations/fpm-nginx)
- [Installing PHP extensions](https://serversideup.net/open-source/docker-php/docs/customizing-the-image/installing-additional-php-extensions)
- [Using S6 Overlay](https://serversideup.net/open-source/docker-php/docs/customizing-the-image/using-s6-overlay)
- [Running workers](https://serversideup.net/open-source/docker-php/docs/framework-guides/laravel/workers)
- [Horizon](https://serversideup.net/open-source/docker-php/docs/framework-guides/laravel/horizon)
- [Laravel health checks](https://serversideup.net/open-source/docker-php/docs/framework-guides/laravel/health-checks)
