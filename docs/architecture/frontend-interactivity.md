# Interaksi browser

Blade merender konten awal. Alpine mengelola menu dan salin caption dalam panel. Cart pelanggan menyimpan jumlah paket pada browser, menampilkan hasil dari backend, dan menyaring paket yang sudah nonaktif ketika membuka checkout. Checkout menunggu respons sebelum navigasi ke detail pesanan. Browser mengelompokkan foto per file dan menampilkan progres dengan XHR. Autosave draf menggunakan debounce dan serialisasi mutasi per item. Pencarian panduan membatalkan request lama.

Admin menggunakan Livewire untuk pencarian, filter, pagination dan aksi. Aksi kritis menjalankan otorisasi ulang di server. Mode UI tersimpan di sesi hanya melalui Laravel. Status pembayaran hanya membaca verifikasi server dan berhenti polling saat tab tidak aktif.

Jika request gagal, UI mempertahankan field aktif dan menampilkan pesan Indonesia. 401/403/404 dibedakan dari konflik 409, sesi 419, validasi 422, rate limit 429, dan error server. Landing, panduan, pengajuan, lacak pesanan, dan tautan akses dapat dibuka tanpa JavaScript. Keranjang berbayar interaktif membutuhkan JavaScript.
