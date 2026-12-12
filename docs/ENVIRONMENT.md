# Environment

| Konfigurasi | Penggunaan |
|---|---|
| `APP_KEY` | Enkripsi sesi, 2FA, instruksi pembayaran, dan payload job. Simpan salinan terproteksi bersama rencana pemulihan. |
| `APP_URL`, `APP_DOMAIN` | URL absolut artikel, email, webhook dan domain Caddy. |
| `APP_TIMEZONE` | Zona tampilan aplikasi, default Asia/Jakarta. Penyimpanan waktu menggunakan UTC. |
| `APP_MAINTENANCE_DRIVER`, `APP_MAINTENANCE_STORE` | Maintenance state yang dibagi oleh container produksi. |
| `ILB_TRUST_PROXY` | Aktif jika origin hanya dapat diakses dari proxy tepercaya. Konfigurasi Compose produksi tidak mengekspos port app. |
| `DB_*`, `MYSQL_ROOT_PASSWORD` | Database, autentikasi app, dan kredensial khusus pemulihan server. |
| `SESSION_*`, `CACHE_STORE`, `QUEUE_CONNECTION`, `REDIS_*` | Penyimpanan dan locking. Gunakan Redis non-cluster untuk Horizon dan cache lock. |
| `ILB_MAX_FILE_KB` | Maksimum per berkas. Sesuaikan batas PHP dan reverse proxy juga. |
| `ILB_PRIVATE_DISK` | Default `local`, root `storage/app/private`. Aset publik selalu di disk `public`. |
| `ILB_OPERATIONS_EMAIL` | Tujuan email antrean dan reminder bila tidak ada PIC aktif. |
| `MAIL_*` | SMTP pengirim email. `MAIL_MAILER=log` cocok untuk localhost terisolasi. |
| `ILB_PAYMENT_PROVIDER`, `MIDTRANS_*` | Lihat [panduan Midtrans Core API](MIDTRANS_CORE_API.md). |
| `XENDIT_*` | Kredensial untuk transaksi yang tercatat di Xendit. Lihat [Xendit V3](XENDIT_V3.md). |

Gunakan `.env.example` untuk localhost, `.env.docker.example` untuk Compose dev, dan `.env.production.example` untuk Compose produksi. Jangan mengubah `APP_KEY` pada instalasi yang memiliki transaksi tanpa rencana migrasi enkripsi.
