# Pindah dari situs statis

1. Arsipkan file situs, aset, DNS, konfigurasi hosting, serta URL lama. Buat daftar redirect yang mempertahankan URL publik.
2. Pilih staging dengan domain dan database terpisah. Sebagai titik awal, sediakan 2 CPU, 4 GB RAM dan 20 GB SSD untuk sistem dan data awal. Hitung tambahan dari jumlah serta ukuran poster, volume log, antrean dan ukuran backup. Ukur kebutuhan berdasarkan penggunaan nyata.
3. Konfigurasikan Docker, MySQL, Redis, DNS, HTTPS dan SMTP. Jalankan `scripts/setup.sh` untuk migrasi, seed dan Super Admin.
4. Unggah logo dan poster asli. Isi tarif paket, kuota, jadwal, data usaha, kebijakan dan kontak. Aktifkan paket yang sudah disetujui.
5. Jalankan tes mobile, checkout sandbox, email, materi, admin, refund dan pemulihan backup. Catat hasil pada staging.
6. Jika URL lama berubah, pasang redirect 301 yang sesuai di Caddy atau reverse proxy. Uji redirect dan sitemap sebelum pemindahan DNS.
7. Ambil backup terbaru dan simpan image versi sebelumnya. Deploy dengan `bash scripts/deploy.sh`, lalu pindahkan trafik setelah verifikasi.
8. Awasi kesehatan, transaksi, antrean dan error. Pada insiden, hentikan checkout baru, pertahankan catatan transaksi yang masuk, dan ikuti [rollback](ROLLBACK.md).
