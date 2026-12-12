# Portal pelanggan

Memberi akses detail pesanan tanpa akun.

| Alur | Langkah dan hak akses |
|---|---|
| Pelanggan | Cek pesanan, konfirmasi link email, lalu lihat item, invoice, jadwal, dan hasil. |
| Staf | Admin operasional dapat mencabut akses lama. Pelanggan bisa meminta tautan baru. Izin yang digunakan adalah sesi pemilik. |

## Data, konfigurasi, dan aturan

- Penyimpanan menggunakan `orders, order_access_tokens dan histori`.
- Token 30 menit sekali pakai, hash SHA-256. Tidak ada informasi pesanan hanya berdasarkan kode. Sesi dibatasi waktu dan versi akses.
- Tentukan SMTP dan URL aplikasi.

## Pengujian dan masalah umum

CommerceTest mencakup kedaluwarsa serta pencabutan. Respons track sama untuk email cocok/tidak cocok.
