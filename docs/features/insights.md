# Insight Center

Mempublikasikan hasil per publikasi.

| Alur | Langkah dan hak akses |
|---|---|
| Pelanggan | Lihat laporan yang telah dirilis, buka ukuran asli dan unduh. |
| Staf | Unggah screenshot per tanggal, tambahkan catatan bila perlu, dan terbitkan laporan. Izin yang digunakan adalah sesi pemilik untuk laporan terbit, operations. |

## Data, konfigurasi, dan aturan

- Penyimpanan menggunakan `publication_insights, media_files dan publications.insight_status`.
- Laporan baru memerlukan minimal satu screenshot dalam format JPG, PNG, atau WebP. Kuota per laporan berasal dari snapshot. Draf dan file dihapus lunak tetap privat.
- Deadline, akses benefit, dan batas file dari paket. Reminder mengikuti scheduler.

## Pengujian dan masalah umum

PublicationTest memeriksa akses draf dan penyelesaian. Jika tidak ada hasil, pastikan laporan telah diterbitkan.

Isi **Tenggat insight tambahan** pada paket dengan jumlah jam sejak posting aktual. Jam harus lebih besar dari tenggat utama dan boleh memuat hingga delapan tenggat berbeda. Perubahan paket berlaku pada pesanan baru karena tenggat bersumber dari snapshot. Di Insight Center, pilih tenggat saat menambah laporan. Laporan draf tetap privat. Rilis laporan untuk tenggat yang terkait akan menyelesaikan tenggat itu. Item tetap berstatus terbit sampai laporan utama dan seluruh laporan tambahan terjadwal dirilis.
