# Pemecahan masalah

| Gejala | Pemeriksaan |
|---|---|
| `Vite manifest not found` | Jalankan `npm ci && npm run build`. Hapus `public/hot` jika proses Vite berhenti. |
| Tidak bisa login admin pertama | Jalankan production seeder dan `php artisan ilb:admin:create`. Gunakan terminal reset password jika SMTP belum siap. |
| QRIS tidak tampil | Pastikan kanal QRIS merchant dan konfigurasi key/token untuk mode aktif. Periksa peran Finance dan status upaya. |
| Tautan akses tidak diterima | Cocokkan alamat email, cek Mailpit atau SMTP, queue dan failed jobs, lalu minta tautan baru. |
| Upload 413 atau 422 | Cek batas nginx/Caddy dan PHP, ukuran file, tipe, piksel dan kuota snapshot. |
| Logo publik 404 | Pastikan symlink storage dan file publik ada. |
| Registrasi container gagal | Cek `docker compose … logs` untuk app, database dan Redis. Validasi overlay dan kredensial volume. |
| Salah jam posting | Cocokkan WIB pada form dengan UTC di database. Periksa jam operasional, lead time, interval, kapasitas dan libur. |
