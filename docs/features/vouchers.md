# Voucher

Mengurangi harga untuk pembelian yang memenuhi syarat.

| Alur | Langkah dan hak akses |
|---|---|
| Pelanggan | Isi satu kode dan terapkan di ringkasan. Untuk personal isi identitas yang sesuai terlebih dahulu. |
| Staf | Atur periode, kelayakan, nilai, kuota, batas per pelanggan, dan status. Buka Riwayat penggunaan. Izin yang digunakan adalah finance. |

## Data, konfigurasi, dan aturan

- Penyimpanan menggunakan `vouchers, discount_usages dan snapshot pricing tiap item`.
- Backend memvalidasi eligibility, menahan kuota, mengalokasikan potongan tanpa total negatif, dan mengonfirmasi untuk pembayaran berhasil atau Rp0.
- Persen, nominal, batas diskon, paket, email/WhatsApp personal dan campaign periode.

## Pengujian dan masalah umum

CommerceTest dan PaymentTest mencakup masa berlaku, personal, dan kuota. Cek ketentuan stacking jika voucher tidak terpakai.
