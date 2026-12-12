# Checkout tamu

Memproses satu pembayaran untuk beberapa unit paket.

| Alur | Langkah dan hak akses |
|---|---|
| Pelanggan | Isi keranjang, identitas, event per unit, dan persetujuan data. |
| Staf | Cari unit melalui Semua item pesanan, cocokkan kode dengan Invoice atau Transaksi. Izin yang digunakan adalah operations dan finance sesuai modul. |

## Data, konfigurasi, dan aturan

- Penyimpanan menggunakan `customers, orders, order_items, sequences, publications`.
- UUID diikat ke sesi. Email dan WhatsApp tervalidasi. Maksimum 24 unit, total berasal dari Pricing. Pengajuan terpisah.
- Nama event per unit, opsi menyalin event, paket aktif dan kanal pembayaran.

## Pengujian dan masalah umum

CommerceTest dan Playwright memeriksa quantity. Jika nominal berubah, muat ringkasan server dan cek promo/voucher.
