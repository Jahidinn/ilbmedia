# Pengamanan instalasi

- Pisahkan database dan secret production/staging. Periksa seluruh volume backup dan izin pemulihan. Nonaktifkan debug dan pakai HTTPS.
- Simpan nginx app di jaringan internal ketika `ILB_TRUST_PROXY=true`. Jangan percayai forwarded headers dari origin yang dapat diakses langsung.
- Role pelanggan terpisah dari admin. Aksi portal per item memeriksa order di sesi dan kepemilikan item. Unduhan menggunakan controller berotorisasi. Uji penggantian ID dari dua sesi berbeda.
- Amanat data bisnis berasal dari server. Pembayaran hanya dipercaya dari API atau webhook terverifikasi. Mode test/live disimpan per transaksi. Handler menolak nominal, currency atau referensi yang tidak cocok.
- File upload divalidasi MIME, signature, ukuran dan piksel. Thumbnail diproses server. Tautan asset publik hanya untuk aset CMS.
- Rotasi access log secara berkala dan jangan teruskan path yang memuat token ke layanan analitik. Token tidak dikirim ke pihak ketiga melalui header referer.
- Aktifkan 2FA untuk staf yang menangani file private atau pengaturan. Pengelola akun memakai izin modul dan Super Admin terakhir dilindungi.
- Uji keterlambatan provider, persaingan kuota, SMTP recovery, backup restore di staging, serta audit dependensi sebelum menerima transaksi nyata.
