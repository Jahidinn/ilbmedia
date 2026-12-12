# Endpoint AJAX

| Endpoint | Input utama | Output, validasi, akses |
|---|---|---|
| POST `/quote` | `cart[{package_id,quantity}]`, voucher dan identitas opsional | Harga tiap unit, total dan kuota. ID paket berbayar aktif, batas 24 unit, populasi voucher valid. CSRF dan throttle. |
| POST `/checkout` | Identitas, checkout UUID dari sesi, tipe, persetujuan data, keranjang berisi event atau bukti pengajuan | URL portal. Harga dihitung ulang saat lock, UUID unik, email/WhatsApp serta URL bukti divalidasi. |
| POST `/track` | Kode pesanan dan email | Pesan generik. Pesanan cocok menerima link. CSRF dan throttle. |
| GET `/panduan?q=` | Pencarian singkat | HTML hasil pagination yang dirender server. |
| GET `/orders/{code}` | Sesi portal dan header `Accept: application/json` | Fragmen HTML detail sesuai akses dan status pembayaran. |
| GET `/orders/{code}/status` | Kode pada sesi portal | Status pembayaran dan pesanan setelah verifikasi server. |
| POST `/orders/{code}/items/{item}/draft` | Caption, catatan, event opsional | Pesan tersimpan. Status pembayaran, verifikasi, dan item diperiksa. |
| POST `…/{item}/poster` | Multipart `files[]` | Daftar file, URL preview, unduh asli. XHR per file, cek MIME dan kuota. |
| DELETE `…/{item}/poster/{file}` | ID file | Daftar file. Hak edit serta kepemilikan wajib cocok. |
| POST `…/{item}/sort` | `ids[]` | Daftar tersusun. ID harus memuat semua file item tepat sekali. |
| POST `…/{item}/duplicate` | `source` | Daftar file, caption dan catatan. Item sumber harus dalam satu order dan target kosong. |
| POST `…/{item}/slots/{publication}/availability` | Tanggal, jam WIB | Indikasi kapasitas saat ini, tanpa reservasi. |
| POST `…/{item}/slots/{publication}` | Tanggal, jam WIB, catatan | Simpan permintaan pada slot yang berasal dari snapshot. |
| POST `…/{item}/submit` | ID item | Simpan riwayat dan status review. JSON berisi pesan dan fragmen HTML. Browser menukar status dan bagian item terkait, lalu mempertahankan form unit lainnya. |

Sesi order, CSRF dan pemeriksaan hubungan order-item berlaku pada endpoint portal. Kegagalan validasi JSON memakai respons Laravel 422. Tombol aksi kritis dinonaktifkan saat request berjalan. Daftar admin, filter, detail, dan aksi modal menggunakan route Livewire Filament.
