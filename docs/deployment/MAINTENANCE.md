# Pemeliharaan

Periksa antrean dan backup harian, lalu uji berkas hasil restore di staging. Evaluasi kompatibilitas dependensi sebelum pembaruan. Pastikan direktori `storage/app/private` tidak dilayani web. Gunakan log rotation pada host. Rotasi kredensial Xendit dan SMTP dengan uji test mode. Arsipkan atau hapus data pelanggan hanya menurut kebijakan yang disetujui operator.

Scheduler menghapus token lama, menandai insight terlambat, memberi reminder, dan menjadwalkan rekonsiliasi. Cek `php artisan schedule:list` dan status worker.
