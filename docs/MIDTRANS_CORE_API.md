# Pembayaran Midtrans Core API

ILB Media memanggil Midtrans Core API dari server. Pelanggan memilih metode di portal pesanan. Aplikasi membuat transaksi lewat `POST /v2/charge` menggunakan total pesanan dari server. Nomor pembayaran dan tautan disimpan dalam kolom instruksi terenkripsi. Satu pesanan hanya dapat memiliki satu pembayaran aktif.

## Pilihan metode

Atur `MIDTRANS_CHANNELS` dengan kode yang dipisahkan koma. Aktifkan hanya metode yang telah tersedia pada akun merchant untuk mode yang dipilih. Tanpa Server Key, portal tidak menawarkan pembayaran.

| Kode | Instruksi di portal |
| --- | --- |
| `QRIS` | Pindai atau simpan gambar QRIS |
| `BCA_VA`, `BNI_VA`, `BRI_VA`, `CIMB_VA`, `PERMATA_VA` | Bayar ke nomor Virtual Account bank pilihan |
| `MANDIRI_BILL` | Masukkan kode perusahaan dan kode pembayaran |
| `GOPAY` | Buka aplikasi GoPay atau pindai QRIS |
| `SHOPEEPAY` | Buka aplikasi ShopeePay melalui tautan dari Midtrans |

Kembalinya pelanggan dari aplikasi e-wallet tidak menandai pesanan lunas. Server menggunakan hasil pemeriksaan status Midtrans. Jalankan scheduler agar rekonsiliasi berjalan setiap 15 menit jika notifikasi terlambat. Untuk transfer bank, pengembalian dana ditangani di luar API refund Midtrans.

## Konfigurasi

Gunakan URL publik HTTPS yang sesuai lingkungan untuk aplikasi dan notifikasi. Simpan kunci di konfigurasi server. Jangan mengirim kunci melalui chat atau memasukkannya ke Git.

1. Pastikan kanal yang dipilih aktif untuk merchant Midtrans. Mulai di sandbox dengan `ILB_PAYMENT_PROVIDER=midtrans`, `MIDTRANS_MODE=test`, dan `MIDTRANS_TEST_KEY` berisi Server Key sandbox. Isi `MIDTRANS_TEST_SIGNATURE_KEY` jika akun memakai Signature Secret Key terpisah.
2. Jalankan migrasi aplikasi. Di dashboard sandbox, arahkan notifikasi pembayaran ke `https://<domain-staging>/webhooks/midtrans/test`. Jalankan scheduler dan worker email sesuai konfigurasi deployment.
3. Buat satu pesanan berbayar di staging. Uji setiap metode aktif, settlement, invoice lunas, email, akses unggah materi, expiry, dan refund. Konfirmasi bahwa webhook serta rekonsiliasi `php artisan ilb:reconcile <id-attempt>` menghasilkan status yang sama.
4. Setelah hasil uji diterima, isi `MIDTRANS_LIVE_KEY` dan `MIDTRANS_LIVE_SIGNATURE_KEY` bila diperlukan, gunakan `MIDTRANS_MODE=live`, dan set URL notifikasi produksi ke `https://<domain>/webhooks/midtrans/live`. Muat ulang config cache dan worker setelah perubahan.

Server mengecek tanda tangan notifikasi dan membaca status langsung dari Midtrans sebelum memperbarui pesanan. Finance dapat memeriksa transaksi dari halaman Transaksi. Refund dicatat sebagai berhasil setelah Midtrans mengonfirmasi bank atau penyedia pembayaran. Data biaya pencairan Midtrans diperiksa lewat dashboard merchant.

Percobaan yang dibuat sebelum migrasi memiliki provider Xendit. Pertahankan kredensial Xendit dan endpoint webhook lama selama transaksi tersebut masih perlu diselesaikan atau di-refund. Gunakan kolom **Penyedia** di halaman Transaksi untuk membedakannya.

- [Midtrans Core API untuk QRIS](https://docs.midtrans.com/reference/qris)
- [Verifikasi webhook](https://docs.midtrans.com/docs/https-notification-webhooks)
- [Refund Midtrans](https://docs.midtrans.com/reference/refund-transaction)

- [Transfer bank](https://docs.midtrans.com/docs/coreapi-core-api-bank-transfer-integration)
- [GoPay](https://docs.midtrans.com/reference/gopay-1)
- [ShopeePay](https://docs.midtrans.com/reference/shopeepay-1)

## Metode dan biaya di dashboard

Buka **Pengaturan layanan → Pembayaran** sebagai admin pengaturan atau Finance. Daftar metode peserta mengikuti kanal yang tersedia di konfigurasi server dan diaktifkan di dashboard. Menonaktifkan metode menghentikan transaksi baru. Pembayaran yang sudah aktif tetap dapat diperiksa.

- Biaya platform ditanggung peserta satu kali per pesanan berbayar. Dasarnya adalah total sesudah diskon dan perhitungan pajak paket. Pesanan bernilai nol tetap gratis.
- Biaya metode dihitung dari nilai setelah biaya platform. Pilih peserta hanya jika kanal dan perjanjian merchant mengizinkan. QRIS selalu ditanggung merchant. Nilai merchant pada laporan adalah estimasi sesuai konfigurasi.
- Kedua biaya menggunakan nominal tetap ditambah persentase, dibulatkan ke rupiah terdekat. Isi salah satu dengan nol jika hanya memerlukan satu jenis tarif. Keduanya bernilai nol secara bawaan.
- Peserta melihat nominal akhir sebelum membuat instruksi pembayaran. Server menghitung ulang biaya saat membuat tagihan, memeriksa perubahan tarif, dan menyimpan biaya transaksi. Perubahan tarif baru tidak menaikkan tagihan aktif.
- Biaya pesanan dialokasikan proporsional ke item untuk laporan. Pengaturan biaya tidak mengubah tarif atau aktivasi metode di akun Midtrans.

Rujukan [dokumentasi biaya Midtrans](https://docs.midtrans.com/docs/apakah-saya-dapat-membebankan-biaya-layanan-ke-konsumen-saya) dan [ketentuan MDR QRIS Bank Indonesia](https://www.bi.go.id/id/publikasi/ruang-media/cerita-bi/Pages/mdr-qris.aspx).

## Batas waktu pembayaran

Di **Pengaturan layanan → Pembayaran**, atur batas waktu antara 1 dan 1.440 menit. Nilai awal 15 menit. Setiap permintaan pembayaran baru menyimpan durasinya dan mengirimkannya melalui [custom_expiry](https://docs.midtrans.com/reference/custom-expiry-object). Perubahan pengaturan tidak mengubah transaksi yang sudah berjalan.

Portal menampilkan tenggat dalam WIB sesuai `expiry_time` Midtrans. Jika belum tersedia, portal menghitungnya dari waktu transaksi dan durasi tersimpan. Saat waktu habis, portal menyembunyikan instruksi pembayaran sambil menunggu konfirmasi status dari Midtrans.
