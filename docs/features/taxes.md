# Pajak

Menghitung tarif pada harga setelah potongan.

| Alur | Langkah dan hak akses |
|---|---|
| Pelanggan | Lihat baris pajak ketika berlaku di checkout dan invoice. |
| Staf | Pilih mode, nama, tarif dan tanggal efektif di Pengaturan, atau override per paket. Izin yang digunakan adalah finance dan catalog untuk override paket. |

## Data, konfigurasi, dan aturan

- Penyimpanan menggunakan `settings.tax, packages.tax_* dan snapshot pricing`.
- Rupiah dibulatkan per unit. Tarif di basis poin. Paket bisa mewarisi pengaturan umum. Perubahan tidak mengubah order lama.
- Default nonaktif. Identitas legal dan NPWP disimpan pada pengaturan invoice.

## Pengujian dan masalah umum

CommerceTest mencakup inklusif dan eksklusif. Gunakan Pratinjau harga untuk periksa basis pajak.
