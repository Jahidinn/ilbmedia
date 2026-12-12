# Penjadwalan

Mengelola permintaan dan waktu final per slot.

| Alur | Langkah dan hak akses |
|---|---|
| Pelanggan | Isi tanggal dan jam WIB jika paket mendukung, lalu pantau jadwal final. |
| Staf | Atur waktu, PIC, catatan dan kapasitas melalui Posting Center atau Kalender. Izin yang digunakan adalah sesi pemilik, operations. |

## Data, konfigurasi, dan aturan

- Penyimpanan menggunakan `publications.requested_at, scheduled_at, settings.schedule dan sequence tanggal`.
- Permintaan bukan penahanan kapasitas. Konfirmasi mengunci tanggal dan memeriksa lead time, libur, interval, konflik, dan batas harian.
- Jam kerja, interval, lead time, maximum per hari, reminder dan grace period.

## Pengujian dan masalah umum

PublicationTest dan Playwright menguji slot. Bila penuh, coba slot lain sesuai jam kerja.
