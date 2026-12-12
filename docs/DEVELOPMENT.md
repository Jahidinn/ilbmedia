# Pengembangan

Gunakan `npm run dev` pada terminal terpisah untuk HMR dan `php artisan serve` untuk aplikasi. Pindah ke `npm run build` saat menjalankan suite UI tanpa server Vite. Gunakan database terisolasi untuk `DemoSeeder` dan pengujian. Untuk menjalankan server email lokal, gunakan Mailpit atau mailer log. Cek `php artisan schedule:list` untuk tugas terjadwal.

`composer install` dan `npm ci` menggunakan lockfile. Jika dependensi diperbarui, jalankan seluruh pengujian, periksa peringatan keamanan, dan commit kedua lockfile sesuai perubahan yang relevan. Jangan commit data media pelanggan, file SQLite, aset build, atau `.env`.
