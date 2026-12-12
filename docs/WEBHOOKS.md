# Webhook

Untuk pembayaran Midtrans, lihat [konfigurasi dan verifikasi webhook](MIDTRANS_CORE_API.md).

## Transaksi Xendit

| Event | Dampak setelah validasi |
|---|---|
| `payment.capture` | Settle pembayaran, konfirmasi potongan, ubah invoice, buka materi jika persyaratan item terpenuhi. |
| `payment.failure` | Catat kegagalan upaya. Tunggu konfirmasi akhir Payment Request sebelum melepas diskon. |
| `payment_request.expiry` | Tutup permintaan yang cocok dan lepas reservasi bila tidak ada upaya aktif atau pembayaran tercatat. |
| `refund.succeeded` | Simpan refund. Refund penuh terhadap pembayaran utama membatalkan slot yang belum terbit. |
| `refund.failed` | Catat kegagalan dan pertahankan status pembayaran terkait. |

Gunakan header `x-callback-token` sesuai mode endpoint. Endpoint sengaja bebas CSRF karena dipanggil provider. Log menyimpan sidik event dan referensi, bukan body penuh. Event yang sudah diproses diakui lagi dengan HTTP 200. Referensi tak dikenal menghasilkan 404 dan pasangan data yang tidak cocok menghasilkan 422. Periksa dashboard Xendit dan log referensi bila event tak terpakai atau datang di luar urutan. Customer polling membaca database dan tidak menetapkan status. Lihat [referensi resmi](XENDIT_V3.md).
