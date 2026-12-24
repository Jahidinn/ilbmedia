# ILB Media Partner

Aplikasi pemesanan publikasi Instagram untuk lomba, beasiswa, dan event. Pelanggan memesan sebagai tamu atau mengajukan paket Free dan Kolaborasi. Tim bekerja di ILB Media Admin, panel Filament di `/admin`.

## Instalasi Docker

1. Ekstrak sumber dan buka terminal di folder `ilbmedia`.
2. Jalankan `bash scripts/setup.sh`. Wizard membuat konfigurasi pengembangan dan secret jika belum ada, menunggu MySQL serta Redis, menjalankan migrasi dan seed, lalu meminta akun Super Admin.
3. Buka `http://127.0.0.1:8080` dan `/admin`. Email pengembangan dapat dibaca di Mailpit pada `http://127.0.0.1:8025`.

Untuk staging atau production, salin `.env.production.example` ke `.env`, sesuaikan domain dan SMTP, lalu jalankan wizard. Baca [panduan Docker](docs/deployment/DOCKER.md) dan [panduan pemindahan domain](docs/deployment/DEPLOYMENT.md).

## Instalasi localhost

Gunakan PHP 8.4, Composer 2, Node.js 24 dan MySQL 8.4. Buat database kosong `ilbmedia` dan akun MySQL yang memiliki akses ke database itu.

```sh
cp .env.example .env
# Isi DB_HOST, DB_USERNAME dan DB_PASSWORD pada .env.
composer install
npm ci
npm run build
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan ilb:admin:create
php artisan serve
```

Buka `http://127.0.0.1:8000`. Untuk mode localhost, email default ditulis ke `storage/logs/laravel.log`. Gunakan SMTP atau Mailpit jika menerima email melalui browser. Jalankan `php artisan schedule:work` pada terminal lain. Mulai worker sesuai konfigurasi antrean. `QUEUE_CONNECTION=sync` tidak membutuhkan worker.

## Setelah instalasi

- Keenam paket awal nonaktif. Harga dan kuota seed adalah contoh. Masuk ke Manajemen Paket untuk mengisi konfigurasi bisnis dan mengaktifkan paket.
- Lengkapi logo, poster nyata, kontak, identitas penerbit, dan kebijakan dari panel. Pengajuan Free dan Evenverse diperiksa manual. Posting Instagram dan pengambilan insight juga dilakukan manual.
- Penyedia bawaan adalah [Midtrans Core API](docs/MIDTRANS_CORE_API.md). Jika memakai [Xendit](docs/XENDIT_V3.md), atur `ILB_PAYMENT_PROVIDER=xendit`. Mulai dalam test mode.
- Untuk data paket yang aktif di instalasi pengembangan terisolasi, jalankan `php artisan db:seed --class=DemoSeeder`. Seeder ini tidak membuat transaksi atau akun default.

## Verifikasi dan dokumentasi

- [Instalasi lengkap](docs/INSTALLATION.md)
- [Panduan admin](docs/admin/GUIDE.md) dan [panduan pelanggan](docs/user/GUIDE.md)
- [Hasil pengujian aktual](docs/TEST_REPORT.md) dan [cakupan spesifikasi](docs/REQUIREMENT_COVERAGE.md)
- [Backup dan pemulihan](docs/deployment/BACKUP_RESTORE.md)
# ilbmedia
