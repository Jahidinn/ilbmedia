# Keamanan dan pemeliharaan

Kirim temuan secara privat kepada operator ILB Media melalui kanal kontak resmi yang dikonfigurasi pada aplikasi. Sertakan versi, kondisi, dan dampak tanpa menyertakan data pelanggan, secret, atau berkas private.

- Gunakan HTTPS dan cookie secure pada staging dan produksi, set `APP_DEBUG=false`, dan lindungi `.env`, `APP_KEY`, backup, dan kredensial SMTP, database, serta Xendit.
- Batasi akses server dan panel ke staf yang berkepentingan, aktifkan 2FA, dan gunakan akun terpisah.
- Magic link sekali pakai, memiliki masa berlaku, dan disimpan sebagai hash. Operasional dapat mencabut tautan dan sesi pesanan.
- Simpan log pada layanan privat. Log mail lokal memuat tautan akses. Gunakan SMTP di produksi.
- Unggah poster dan insight disimpan privat. Aset branding publik dikelola terpisah.
- Lihat [panduan hardening](docs/SECURITY.md) dan [batas verifikasi](docs/TEST_REPORT.md).
