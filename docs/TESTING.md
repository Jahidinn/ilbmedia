# Pengujian

```sh
composer install
npm ci
npm run build
bash scripts/test-php.sh
npx playwright install --with-deps chromium webkit
bash scripts/test-browser.sh
```

PHPUnit menggunakan SQLite in-memory secara default. Gunakan database khusus pengujian untuk MySQL karena test migrasi dapat menghapus data. Variabel `DB_CONNECTION=mysql` dan `DB_DATABASE=ilbmedia_test` mengalihkan database ketika dimasukkan ke environment sebelum test. Jangan mengarahkan suite ke database bisnis.

Fixture browser menyiapkan SQLite lokal terisolasi, enam paket aktif, satu voucher uji, dan akun pengujian dengan password acak. Playwright memiliki profil desktop, Pixel 7 emulasi Chromium, dan iPhone 13 emulasi WebKit. Emulasi tidak menggantikan perangkat dan browser fisik. Untuk membayar QRIS dari awal hingga akhir, gunakan akun merchant sandbox sesuai [panduan Midtrans](MIDTRANS_CORE_API.md).

Siapkan GNU coreutils untuk batas waktu kedua runner. Lihat [laporan uji](TEST_REPORT.md) untuk batas dan kondisi lingkungan.


## Uji penerimaan di staging

| Peran | Skenario yang perlu dicoba |
|---|---|
| Pelanggan tamu | Pilih paket dua publikasi, bayar di sandbox, lalu buka pesanan dari email pada browser lain. Unduh invoice dan atur dua jadwal dengan caption serta pilihan poster yang berbeda. |
| Pelanggan masuk | Minta tautan masuk ke riwayat pesanan, buka materi dari pesanan yang sama, cek status dan insight, lalu keluar. Coba buka kembali URL pesanan. |
| Operasional | Periksa materi, minta revisi, lalu setujui dan konfirmasi jadwal. Dari Posting Center salin caption serta unduh poster untuk masing-masing jadwal. Catat permalink, konfirmasi tag peserta, dan rilis insight. |
| Finance | Cocokkan total invoice dengan transaksi sandbox. Periksa QRIS kedaluwarsa, pembayaran yang dikonfirmasi melalui webhook, dan refund yang dikonfirmasi bank. |
