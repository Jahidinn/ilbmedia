# Manajemen paket

Memilih layanan dan kuota publikasi.

| Alur | Langkah dan hak akses |
|---|---|
| Pelanggan | Buka Paket, baca benefit, lalu pilih keranjang atau pengajuan. |
| Staf | Ubah katalog, pajak per paket, benefit, requirement dan kuota dari Manajemen Paket. Izin yang digunakan adalah catalog. |

## Data, konfigurasi, dan aturan

- Penyimpanan menggunakan `packages dan snapshot di order_items`.
- Paket berbayar aktif saja yang diterima keranjang. Setiap unit memiliki kuota sendiri. Foreign key melindungi histori.
- Katalog awal nonaktif dan menggunakan tarif contoh.

## Pengujian dan masalah umum

CommerceTest memeriksa seed dan snapshot. Jika paket hilang, cek status aktif dan jenis.
