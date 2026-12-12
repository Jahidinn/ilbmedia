# Pembayaran QRIS Midtrans

ILB Media memanggil Midtrans Core API dari server. Pelanggan membuat dan menyimpan QRIS di portal pesanan, lalu status pembayaran diperbarui di halaman yang sama.

## Konfigurasi

1. Pastikan kanal QRIS aktif untuk merchant Midtrans. Mulai di sandbox dengan `ILB_PAYMENT_PROVIDER=midtrans`, `MIDTRANS_MODE=test`, dan `MIDTRANS_TEST_KEY` berisi Server Key sandbox. Isi `MIDTRANS_TEST_SIGNATURE_KEY` jika akun memakai Signature Secret Key terpisah.
2. Jalankan migrasi aplikasi. Di dashboard sandbox, arahkan notifikasi pembayaran ke `https://<domain-staging>/webhooks/midtrans/test`. Jalankan scheduler dan worker email sesuai konfigurasi deployment.
3. Buat satu pesanan berbayar di staging. Uji QRIS, settlement, invoice lunas, email, akses unggah materi, expiry, dan refund. Konfirmasi bahwa webhook serta rekonsiliasi `php artisan ilb:reconcile <id-attempt>` menghasilkan status yang sama.
4. Setelah hasil uji diterima, isi `MIDTRANS_LIVE_KEY` dan `MIDTRANS_LIVE_SIGNATURE_KEY` bila diperlukan, gunakan `MIDTRANS_MODE=live`, dan set URL notifikasi produksi ke `https://<domain>/webhooks/midtrans/live`. Muat ulang config cache dan worker setelah perubahan.

Server mengecek tanda tangan notifikasi dan membaca status langsung dari Midtrans sebelum memperbarui pesanan. Finance dapat memeriksa transaksi dari halaman Transaksi. Refund dicatat sebagai berhasil setelah Midtrans mengonfirmasi bank atau penyedia pembayaran. Data biaya pencairan Midtrans diperiksa lewat dashboard merchant.

Percobaan yang dibuat sebelum migrasi memiliki provider Xendit. Pertahankan kredensial Xendit dan endpoint webhook lama selama transaksi tersebut masih perlu diselesaikan atau di-refund. Gunakan kolom **Penyedia** di halaman Transaksi untuk membedakannya.

- [Midtrans Core API untuk QRIS](https://docs.midtrans.com/reference/qris)
- [Verifikasi webhook](https://docs.midtrans.com/docs/https-notification-webhooks)
- [Refund Midtrans](https://docs.midtrans.com/reference/refund-transaction)
