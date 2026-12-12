# Backup dan pemulihan

Backup mencakup dump InnoDB konsisten dan arsip media private/public. Tar dan dump diambil terpisah. Untuk titik pemulihan aplikasi yang konsisten, hentikan mutasi web dan work queue selama snapshot. Simpan file dengan akses terbatas, salin terenkripsi ke lokasi terpisah, dan uji restore di staging secara berkala. `.env` dan `APP_KEY` harus diproteksi dan dicadangkan dengan prosedur secret yang terpisah.

```sh
bash scripts/backup.sh
bash scripts/restore.sh /path/backup --confirm-replace
```

Gunakan backup tepercaya. Restore memverifikasi checksum, menghentikan web dan worker, mengganti database serta media tujuan, lalu menyalakan layanan. Verifikasi jumlah order, beberapa poster dan invoice setelah restore. Tunggu queue Redis selesai atau siapkan prosedur replay sebelum mengambil snapshot. Jangan gunakan backup yang tidak dipercaya.

Untuk pekerjaan terjadwal, jalankan `bash /path/ilbmedia/scripts/backup.sh` dari timer systemd atau cron atas akun yang berhak mengelola Docker. Contoh jadwal host setiap hari pukul 03.00 pada zona waktu host.

```cron
0 3 * * * /bin/bash /path/ilbmedia/scripts/backup.sh >> /path/log/ilb-backup.log 2>&1
```

Atur kebijakan rotasi, ruang cadangan, retensi, dan alert kegagalan sesuai volume. Jalankan rekonsiliasi transaksi setelah pemulihan yang melewati waktu operasi.
