# Pembayaran

Mengonfirmasi pembayaran secara aman.

| Alur | Langkah dan hak akses |
|---|---|
| Pelanggan | Buka pesanan, buat QRIS dan pindai. Status berubah setelah verifikasi server. |
| Staf | Gunakan Transaksi untuk status, rekonsiliasi atau refund. Izin yang digunakan adalah finance. |

## Data, konfigurasi, dan aturan

- Penyimpanan menggunakan `payment_attempts, refunds, webhook_logs dan orders`.
- Token, mode, currency, referensi, request/payment ID dan nominal dicocokkan. Upaya ambigu ditahan. Late capture dengan kuota dilepas perlu ditangani Finance.
- QRIS tersedia setelah kanal merchant dan Server Key dikonfigurasi. Lihat [Midtrans Core API](../MIDTRANS_CORE_API.md).

## Pengujian dan masalah umum

MidtransTest dan PaymentTest menggunakan simulasi API. Untuk transaksi Midtrans yang belum pasti, lakukan rekonsiliasi berdasarkan referensi transaksi dari menu Transaksi.
