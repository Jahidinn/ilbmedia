# Xendit Payments API V3

Referensi resmi diperiksa 30 November 2026.

- [Create a payment request](https://docs.xendit.co/apidocs/create-payment-request)
- [Get a payment request](https://docs.xendit.co/apidocs/get-payment-request)
- [Get a payment](https://docs.xendit.co/apidocs/get-payment)
- [Payments API webhooks](https://docs.xendit.co/docs/payments-api-webhooks)
- [Payment webhook notification](https://docs.xendit.co/apidocs/payment-webhook-notification)
- [QRIS](https://docs.xendit.co/docs/qris)
- [Create a refund](https://docs.xendit.co/apidocs/create-a-refund)
- [Get a refund](https://docs.xendit.co/apidocs/get-a-refund)
- [Refund webhook notification](https://docs.xendit.co/apidocs/refund-webhook-notification)

## Pengaturan merchant

1. Gunakan `XENDIT_MODE=test`, set `XENDIT_TEST_KEY`, `XENDIT_TEST_TOKEN` dan, jika diketahui, `XENDIT_BUSINESS_ID`.
2. Aktifkan QRIS di dashboard merchant dan set `XENDIT_CHANNELS=QRIS`. Kanal lain belum diimplementasikan.
3. Atur alamat webhook HTTPS `/webhooks/xendit/test` untuk event Payments API dan Refund V3. Pastikan server dan dashboard menggunakan token mode yang sama.
4. Uji checkout, lihat QR, selesaikan transaksi sandbox, cek webhook, invoice, akses materi, dan refund sesuai metode akun.
5. Sebelum mode live, masukkan `XENDIT_LIVE_KEY` dan `XENDIT_LIVE_TOKEN`, gunakan `/webhooks/xendit/live`, dan batasi hak API key sesuai fungsi. Transaksi test historis tetap menyimpan mode asal.

Aplikasi memakai Basic Auth dengan API key di server dan header `api-version: 2024-11-11`. Checkout backend membuat Payment Request melalui `POST /v3/payment_requests` dengan jenis PAY, IDR dan QRIS. Aplikasi menyajikan gambar dari aksi QR_STRING. Payment Request berhasil dibuat belum mengubah status menjadi lunas. Lunas memerlukan Payment yang cocok dengan referensi, ID, status, nominal permintaan, nominal capture, currency dan channel.

Untuk refund gunakan `POST /v3/refunds` dengan Payment ID. Finance dapat menjalankan rekonsiliasi pada Transaksi atau memakai `php artisan ilb:reconcile ID_UPAYA`. Jika koneksi putus saat pembentukan request, cari referensi lokal di dashboard merchant dan cocokkan Payment Request ID pada panel. Jangan membuat transaksi baru jika status sebelumnya belum pasti. Pembayaran terlambat setelah kuota diskon dilepas masuk antrean penanganan Finance.

## Biaya dan settlement

Setelah pembayaran terverifikasi, Finance dapat memilih **Sinkronkan settlement** di **Transaksi**. Aplikasi membaca [List Transactions](https://docs.xendit.co/apidocs/list-transactions) dengan API key sesuai mode pembayaran dan izin Transaction Read. Sinkronisasi mencocokkan Payment ID, nominal, mata uang, cashflow, serta Business ID jika dikonfigurasi. Sinkronisasi tidak mengubah status lunas. Salinan yang lebih lama diabaikan.

Finance dapat mengunduh CSV settlement dari Laporan. File memuat satu baris per pembayaran Xendit dan mencantumkan status biaya, biaya, neto dari Xendit, serta status settlement. Kolom yang belum disediakan Xendit kosong. Jika transaksi belum muncul atau izin kurang, periksa mode dan hak API key, lalu coba kembali. Neto dan estimasi dari Xendit tidak digunakan untuk menghitung pendapatan. Belum ada verifikasi dengan akun merchant.
