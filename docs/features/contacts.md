# Kontak

Menampilkan kanal bantuan yang dikonfigurasi.

| Alur | Langkah dan hak akses |
|---|---|
| Pelanggan | Buka Kontak, atau gunakan bantuan dalam detail pesanan. |
| Staf | Isi nama, WhatsApp, email, Instagram, jam operasional dan template di Pengaturan. Izin yang digunakan adalah publik baca, settings kelola. |

## Data, konfigurasi, dan aturan

- Penyimpanan menggunakan `settings.contact`.
- Normalisasi nomor sebelum menyusun URL. Teks WhatsApp di-encode. Aplikasi membuka chat secara manual.
- Template mendukung {order_code} dan {event_name}.

## Pengujian dan masalah umum

Cek endpoint /contact dan tautan dengan order. Kanal kosong tidak ditampilkan.
