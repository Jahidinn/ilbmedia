# Perhitungan harga

Pricing menerima baris paket aktif dan kuantitas. Harga dan pajak berasal dari database. Satu baris output untuk setiap unit menampung harga normal, potongan promo, alokasi voucher, dasar pajak, pajak, dan total.

1. Pilih promo yang memenuhi periode, kuota, pelanggan, paket dan bundle. Urutkan berdasarkan manfaat unit, prioritas, lalu ID. Promo dapat bertumpuk hanya jika masing-masing mengizinkan.
2. Terapkan satu voucher pada sisa harga eligible setelah promo. Pakai alokasi proporsional deterministik melalui pembagian kumulatif integer. Jumlah alokasi sama dengan diskon transaksi.
3. Untuk pajak eksklusif hitung `net × bps / 10000`. Untuk pajak inklusif pisahkan `net × bps / (10000 + bps)`. Bulatkan half-up per unit.
4. Jumlahkan harga per unit dan simpan snapshot pada checkout. Invoice dan pembayaran membaca angka hasil snapshot.
5. Preview tidak menahan kuota. Checkout mengunci aturan dan menahan kuota ketika terbentuk order yang akan dibayar. Konfirmasi saat lunas atau Rp0. Lepas setelah terminal dari provider, atau checkout lama yang belum membuat permintaan yang masih aktif.

Jika pakai personal voucher, isi identitas valid pada checkout sebelum menerapkan. Gunakan Pratinjau harga untuk uji aturan dan contoh pembulatan.
