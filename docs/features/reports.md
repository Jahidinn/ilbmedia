# Laporan

Memberi rincian pesanan, publikasi dan nilai transaksi.

| Alur | Langkah dan hak akses |
|---|---|
| Pelanggan | Pelanggan melihat progres per item dari portal. |
| Staf | Pilih periode, paket, tipe dan PIC. Finance bisa filter kanal, voucher, promo dan status. Unduh CSV. Izin yang digunakan adalah operations atau finance. |

## Data, konfigurasi, dan aturan

- Penyimpanan menggunakan `order_items, publications, orders, discount_usages`.
- CSV berdasarkan snapshot. Penerimaan terverifikasi terpisah dari tagihan. Refund per pembayaran terlihat di Transaksi. CSV Finance mengalokasikan refund pembayaran utama menurut kontribusi harga item. Filter tidak mengubah alokasi yang sudah dihitung untuk pesanan.
- Periode berdasarkan waktu pembuatan item dalam WIB.

## Pengujian dan masalah umum

PublicationTest memeriksa hak unduh. Jika kosong, cek tanggal dan filter terpasang.

Finance dapat mengunduh **CSV settlement** dengan filter laporan yang sama. Baris mengikuti setiap pembayaran Xendit dengan Payment ID terverifikasi, termasuk pembayaran ganda yang perlu direkonsiliasi. Biaya dan neto tampil setelah Finance menyinkronkan data dari Transaksi. Kolom neto Xendit tidak ditambahkan ke pendapatan. CSV item tetap menggunakan alokasi refund untuk pembayaran utama.
