# Docker Compose

`compose.yaml` mendefinisikan app, Horizon, task scheduler, MySQL 8.4, dan Redis. Overlay `compose.dev.yaml` membuka port app dan Mailpit ke localhost. Overlay `compose.prod.yaml` hanya membuka Caddy pada 80/443. App, MySQL, dan Redis tetap di jaringan Compose. Semua proses Laravel memakai image PHP yang sama dan berjalan sebagai `www-data`.

`bash scripts/setup.sh` membuat secret jika masih kosong dan melakukan migrasi sebelum mulai melayani trafik. Image final membawa vendor dan aset Vite, tanpa runtime Node. Server Side Up FPM-NGINX dipin ke digest manifest yang dikonfirmasi tersedia di registry pada 30 November 2026. Status build dan startup tercatat di [laporan pengujian](../TEST_REPORT.md).

Referensi resmi yang diperiksa 30 November 2026.

- [FPM-NGINX](https://serversideup.net/open-source/docker-php/docs/image-variations/fpm-nginx)
- [Installing PHP extensions](https://serversideup.net/open-source/docker-php/docs/customizing-the-image/installing-additional-php-extensions)
- [Running workers](https://serversideup.net/open-source/docker-php/docs/framework-guides/laravel/workers)
- [Horizon](https://serversideup.net/open-source/docker-php/docs/framework-guides/laravel/horizon)
- [Laravel health checks](https://serversideup.net/open-source/docker-php/docs/framework-guides/laravel/health-checks)
