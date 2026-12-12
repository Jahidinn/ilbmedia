# Materi publikasi

Mengirim poster, caption, dan revisi.

| Alur | Langkah dan hak akses |
|---|---|
| Pelanggan | Unggah poster, susun urutan, tulis caption, simpan draf atau kirim review. |
| Staf | Buka Detail, preview/unduh poster, salin caption, lalu setujui atau minta perbaikan. Izin yang digunakan adalah sesi pemilik, operations. |

## Data, konfigurasi, dan aturan

- Penyimpanan menggunakan `order_items, media_files, activity_logs`.
- JPG/PNG/WebP, cap ukuran/piksel, batas snapshot, caption 2200. Salin hanya antaritem satu order ke target tanpa poster.
- Batas ukuran ILB_MAX_FILE_KB serta PHP dan proxy. Asli dan thumbnail berada di disk privat.

## Pengujian dan masalah umum

PublicationTest memeriksa izin, batas file, revisi. Cek body limit bila unggah terlalu besar.
