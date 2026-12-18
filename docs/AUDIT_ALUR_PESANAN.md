# Audit alur pesanan

Audit 18 Desember 2026 mencakup kode Laravel, tes integrasi MySQL dan alur Chrome desktop. Penyedia pembayaran disimulasikan.

| Tahap | Kontrol dan hasil |
|---|---|
| Checkout | Harga dihitung ulang di server. Jika total yang dikirim berbeda, transaksi dibatalkan. Pengiriman ulang dengan kunci dan data yang sama mengembalikan pesanan awal. Dua checkout bersamaan diuji untuk kuota promo dan voucher terakhir. |
| Pembayaran | Transaksi aktif dipakai kembali. Konfirmasi pembayaran memeriksa identitas transaksi dan nominal. Pembayaran setelah kuota diskon dilepas masuk tinjauan. Penerimaan berikutnya ditandai duplikat agar refund duplikat tidak menutup tinjauan pertama. |
| Kirim konten | Pelanggan memerlukan status pembayaran dan verifikasi yang sesuai. Setiap posting harus memiliki caption dan poster sesuai kuota. Jumlah slot harus sama dengan paket saat checkout. Materi yang sedang diperiksa terkunci hingga admin meminta revisi. |
| Admin | Penolakan verifikasi dan permintaan revisi memerlukan alasan. Jadwal dikonfirmasi setelah materi disetujui. Publikasi memerlukan slot terjadwal dan URL Instagram. Pekerjaan dengan insight menunggu penyelesaian kewajiban insight. |
| Operasional | Setup menggunakan konfigurasi Redis, Horizon, scheduler dan Mailpit untuk pengembangan. Backup saat deploy dilakukan setelah aplikasi berhenti. Berkas pelanggan, backup dan konfigurasi lokal dikecualikan dari konteks build. |

## Risiko tersisa

- API checkout menerima permintaan tanpa `expected_total` untuk kompatibilitas. Antarmuka web mengirim nilai ini. Klien yang menghilangkannya tetap dikenai hasil perhitungan server tanpa peringatan perubahan harga.
- Status pembayaran aktual, pengiriman SMTP, HTTPS, health check S6, dan pemulihan volume perlu diuji pada staging sebelum produksi. Ikuti [panduan deployment](deployment/DEPLOYMENT.md).
- Admin tetap perlu mencocokkan setiap pembayaran terlambat dan duplikat dengan laporan penyedia sebelum melakukan refund.
