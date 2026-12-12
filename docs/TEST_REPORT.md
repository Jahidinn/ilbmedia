# Laporan pengujian ILB Media

Audit diperbarui 1 Desember 2026 (WIB) menggunakan source dan log yang dipulihkan.

| Pemeriksaan | Hasil dan batas |
|---|---|
| Composer | Instalasi, validasi ketat composer.json, dan pemeriksaan persyaratan platform lulus pada pengerjaan awal. Lockfile tetap sama selama pemulihan. |
| npm dan Vite | npm ci lulus pada direktori terpisah. Build frontend diulang setelah perubahan pada pemulihan. |
| Migrasi dan seeder | Migrasi dan production seeder berjalan di SQLite terisolasi. DemoSeeder dipakai untuk fixture browser. |
| PHPUnit | Hasil akhir tercantum di bawah. Dua tes konkurensi membutuhkan MySQL dan pcntl. |
| Chromium desktop dan Android emulasi | Enam skenario dari log awal lulus, mencakup halaman publik, responsivitas, checkout, unggah, jadwal, PDF, dan panel admin. |
| WebKit profil iPhone emulasi | Landing, navigasi seluler, dan pencarian panduan lulus di log awal. Dua skenario yang belum selesai lulus dalam eksekusi ulang terbatas waktu. |
| Redis | Smoke test Redis 8.0.2 lulus untuk cache lock, job email menggunakan transport array, dan tugas maintenance. Horizon di container dan SMTP nyata masih memerlukan staging. |
| Docker | Compose dev dan production lolos validasi dengan Compose 2.40.3. Docker daemon tidak tersedia. Build/startup image, backup/restore container, dan HTTPS belum dijalankan. |
| MySQL | MySQL 8.4.5 berhasil diinisialisasi. Daemon gagal membuka Unix socket karena izin lingkungan. Dua tes konkurensi MySQL dilewati. |
| Xendit | Tes dengan mock V3 mencakup request, capture, expiry, idempotensi, rekonsiliasi, serta refund. Kredensial merchant tidak tersedia sehingga sandbox dan live belum diuji. |
| Perangkat | Android dan iPhone diuji melalui emulasi browser. Uji di perangkat fisik masih terbuka. |

## Uji gagal atau terputus

- Pengerjaan awal memakai Chromium sistem yang gagal dimulai karena binary atau izin socket. Pengujian selanjutnya memakai Chromium headless.
- WebKit memerlukan shared library tambahan di runtime. Tes awal juga menemukan selector yang menghitung panel riwayat sebagai item, fixture PNG tidak valid, dan benturan file trace antar-run. Setelah penyesuaian, skenario yang sebelumnya belum selesai dijalankan ulang dengan timeout.
- Putusnya workspace menghentikan pencatatan hasil dua skenario WebKit. Saat workspace dipulihkan, pemeriksaan proses yang terlihat tidak menemukan runner atau layanan pengujian lama yang aktif.
- Pengujian pencabutan sesi awalnya membuat sesi baru di permintaan kedua. Fixture diperbaiki untuk mempertahankan cookie. Pengujian quote menemukan impor Settings yang belum ditambahkan, lalu source diperbaiki.
- Pemeriksaan scheduler sebelumnya berjalan dengan cache default yang membutuhkan database SQLite yang belum dipilih. Gunakan environment aplikasi yang sudah dikonfigurasi atau CACHE_STORE=array untuk pemeriksaan ini.

## Batas waktu

- PHP runner dibatasi 4 menit dengan tambahan 10 detik untuk terminasi. Batas per tes PHP adalah 20 detik secara default atau hingga 45 dan 90 detik untuk kategori tes yang lebih besar saat pcntl tersedia.
- Playwright dibatasi 9 menit per suite, 55 detik per skenario, 10 detik per aksi, 18 detik per navigasi, dan 12 detik per assertion. Shell runner memiliki batas 10 menit, membatasi tahap setup individual, dan menghentikan PHP server fixture saat selesai.
- CI dibatasi 25 menit untuk aplikasi dan 30 menit untuk container. Suite MySQL hanya diarahkan ke database khusus yang namanya berakhiran _test.

## Verifikasi akhir sesudah perubahan

| Pemeriksaan | Hasil akhir |
|---|---|
| PHPUnit SQLite | 19 lulus, 2 dilewati, 178 assertion. Skenario tambahan menguji pencabutan sesi, pembatasan data perangkat, bukti pengajuan, pembatalan item, alokasi refund, dan pratinjau invoice tanpa transaksi. |
| Playwright desktop Chromium terarah | 2 lulus sesudah perubahan checkout/panel, termasuk akses Sesi saya dan Riwayat notifikasi, unggah, autosave, jadwal dan unduhan PDF. |
| Playwright WebKit lanjutan | 2 lulus untuk checkout/unggah/PDF dan panel admin pada source saat pemulihan sebelum penambahan fitur. Ditambah satu skenario landing yang sudah lulus. |
| Build frontend dan Pint | Build Vite terbaru dan pemeriksaan Pint lulus. |
| Scheduler | Daftar jadwal terdeteksi dengan cache array. Maintenance dijadwalkan tiap 5 menit dan rekonsiliasi tiap 15 menit. |

Run yang sudah berhasil dipertahankan. Tes diulang hanya untuk kasus yang belum memiliki hasil atau bagian yang terkena perubahan source.

## Verifikasi versi 0.1.2 · 1 Desember 2026

| Pemeriksaan | Hasil |
|---|---|
| PHP dan SQLite | 21 lulus, 2 dilewati, 212 assertion. Uji mencakup tenggat insight tambahan, akses fragmen portal, pencocokan settlement, penolakan respons lama atau tidak cocok, akses CSV khusus Finance, serta peringatan notifikasi yang kehabisan retry. |
| Playwright | Sembilan skenario lulus di Chromium desktop, Android emulasi, dan WebKit iPhone emulasi. Navigasi seluler menutup dengan Escape dan mengembalikan fokus. Submit materi mengubah status tanpa reload dan mempertahankan draf unit lain. Panel Transaksi dan Laporan dapat dibuka. Uji admin terarah juga lulus pada ketiga profil untuk membuka drawer filter dan menutupnya dengan Escape. |
| Build dan kode | Build Vite lulus. Pemeriksaan Pint lulus. |
| Migrasi dan seeder | Migrasi awal dan seeder lulus di SQLite terisolasi. Kedua migrasi baru dapat di-rollback dan dipasang ulang. |
| Integrasi yang belum diverifikasi | MySQL masih membutuhkan daemon dan database uji. Docker daemon tidak tersedia. Settlement, pembayaran, webhook, refund, dan SMTP produksi membutuhkan staging dan kredensial merchant. Redis lulus smoke test sebelumnya. |

Dalam percobaan awal 0.1.2, dua uji PHP gagal karena penanda HTML tes tidak cocok dan stub HTTP lama masih dipakai oleh runner. Tes browser checkout melewati batas aksi karena panel unit kedua belum dibuka ketika fixture mengisi draf. Fixture diperbaiki dan skenario terkait lulus. Pada uji drawer, pengecekan visibilitas kontainer dialog tanpa ukuran diganti dengan pengecekan panel yang terlihat oleh pengguna. Uji checkout dan panel dibatasi 145 detik untuk suite dan 170 detik pada proses pembungkus. Uji terarah drawer filter dibatasi 95 detik untuk suite dan 125 detik pada proses pembungkus. Uji admin PHP sempat terhenti karena batas default untuk tes tanpa penanda ukuran ternyata satu detik. Default ditetapkan ke 20 detik dan suite lulus. Uji navigasi yang sudah lulus tidak dijalankan ulang. Tidak ada runner lama atau proses pengujian yang terlihat tertinggal setelah run selesai.

## Verifikasi UI versi 0.1.3 · 1 Desember 2026

- Vite build dan Pint lulus. Dua puluh dua tes PHPUnit lulus dari suite dan uji terarah. Dua tes konkurensi dilewati karena membutuhkan MySQL. Uji terarah memastikan beranda tanpa katalog aktif tetap terbuka, teks khusus CMS dipertahankan, dan hanya poster showcase terbit yang menjadi cadangan.
- Sembilan skenario Playwright lulus di Chromium desktop, Android emulasi, dan WebKit iPhone emulasi. Pengujian meliputi halaman publik, checkout, pengajuan, pencarian, penjadwalan dan unggah materi, invoice PDF, panel admin, dan filter. Lebar 320, 768, dan 1440 px diperiksa pada beranda. Tangkapan layar memakai data uji.
- Dua skenario desktop sempat gagal karena kesalahan template beranda dan variabel katalog yang hilang. Setelah template diperbaiki, kedua skenario lulus pada eksekusi terarah. Suite browser dibatasi 200 detik dan uji terarah 80 detik. Batas integrasi eksternal pada versi sebelumnya tetap berlaku.

## Verifikasi desain versi 0.1.4 · 1 Desember 2026

- Vite build dan Pint lulus. PHPUnit menghasilkan 22 lulus, 2 dilewati karena membutuhkan MySQL, dan 221 assertion.
- Playwright lulus 9 skenario di Chromium desktop, Android emulasi, dan WebKit iPhone emulasi. Pengujian mencakup poster beranda yang berhasil dimuat, layout responsif, halaman publik, checkout, akses formulir materi, tahap aktif dari status pesanan, unduh invoice, serta agenda admin dari data fixture.
- Playwright berjalan 1,6 menit dalam batas suite 200 detik dan batas pembungkus 235 detik dengan tambahan waktu terminasi. Pratinjau dibandingkan dengan versi 0.1.3 pada Chromium desktop, serta diperiksa kembali pada WebKit iPhone emulasi.
- Tidak ada migrasi baru. Cakupan verifikasi MySQL, Docker, SMTP, dan akun merchant masih mengikuti catatan integrasi versi sebelumnya.
