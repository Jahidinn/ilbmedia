# Pusat bantuan

Menjawab pertanyaan penggunaan dengan langkah pendek.

| Alur | Langkah dan hak akses |
|---|---|
| Pelanggan | Cari judul atau isi panduan, baca artikel dan artikel kategori terkait. |
| Staf | Kelola artikel, kategori, slug, gambar, tautan referensi, urutan dan status. Izin yang digunakan adalah publik baca, website kelola. |

## Data, konfigurasi, dan aturan

- Penyimpanan menggunakan `content_entries dengan jenis help`.
- Pencarian divalidasi, hasil dipaginasi. Artikel draf tidak terbuka di rute publik.
- 18 artikel awal. Lampirkan screenshot nyata sesuai alur.

## Pengujian dan masalah umum

Contoh UI dan pencarian tersedia pada Playwright. Periksa status terbit apabila artikel hilang.
