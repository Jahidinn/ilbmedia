# Manajemen promo

Memberi diskon otomatis tanpa kode.

| Alur | Langkah dan hak akses |
|---|---|
| Pelanggan | Gunakan paket yang memenuhi ketentuan, lihat harga coret untuk promo publik yang memenuhi syarat. |
| Staf | Atur persentase, nominal, harga khusus, periode, kuota, bundling, pelanggan baru dan stacking. Izin yang digunakan adalah finance. |

## Data, konfigurasi, dan aturan

- Penyimpanan menggunakan `promotions, discount_usages dan snapshot order_items`.
- Promo terbaik per item menjadi default. Jika stacking diizinkan, kalkulasi mengikuti urutan aturan. Kuota ditahan dan dikonfirmasi bersama pembayaran.
- Gunakan periode untuk flash sale. ID paket bundling tersedia di Manajemen Paket.

## Pengujian dan masalah umum

CommerceTest memeriksa bundle, kuantitas, expiry dan kombinasi voucher/pajak. Jika harga promo tidak muncul, cek periode, visibilitas dan kelayakan.
