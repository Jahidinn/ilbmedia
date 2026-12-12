# Invoice

Menyediakan bukti tagihan PDF.

| Alur | Langkah dan hak akses |
|---|---|
| Pelanggan | Unduh invoice dari detail pesanan berbayar. |
| Staf | Preview, unduh, atau kirim ulang tautan akses dari Invoice. Izin yang digunakan adalah sesi pemilik, finance. |

## Data, konfigurasi, dan aturan

- Penyimpanan menggunakan `invoices, sequences dan snapshot order_items`.
- Nomor unik mengikuti prefix, tahun, bulan dan sequence. Dompdf membaca snapshot penerbit. Diskon promo dan voucher terpisah.
- Nama legal, kontak, logo, warna, NPWP, judul, prefix, catatan, footer.

## Pengujian dan masalah umum

CommerceTest memeriksa PDF multi-item. Jika nilai berbeda, bandingkan snapshot dan status upaya.
