# Monitoring

- Jalankan `bash scripts/healthcheck.sh` untuk HTTP Laravel, koneksi migrasi, status Horizon dan scheduler.
- Gunakan dashboard `/horizon` dengan akun berizin log dan sistem. Pantau queue menumpuk, failed jobs, SMTP dan webhook gagal.
- Pantau waktu respons, disk, saturasi MySQL/Redis, kapasitas backup dan masa berlaku TLS. Periksa keterlambatan posting serta insight di dashboard operasional.
- Lacak kasus payment attempt tidak pasti di Transaksi. Cocokkan referensi ke dashboard Xendit melalui rute rekonsiliasi.

Job notifikasi yang kehabisan percobaan ulang tercatat sebagai gagal dan memunculkan peringatan di Dashboard untuk akun berizin audit. Hubungkan monitoring log ke pesan `ilb.notification.delivery_failed` bila perlu meneruskan alarm ke layanan eksternal. Pantau ketersediaan worker dan scheduler secara terpisah karena job yang belum pernah berjalan belum dapat melaporkan kegagalan.
