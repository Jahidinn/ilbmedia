# Aturan bisnis

- Unit paket diproses independen. Pembayaran tidak membuka item yang masih membutuhkan verifikasi. Free dan Kolaborasi selalu mengikuti verifikasi manual.
- Semua jumlah disimpan dalam rupiah integer. Service Pricing menghitung promo, voucher, lalu pajak. Preview tidak menahan kuota.
- Satu order memiliki satu invoice paket berbayar dan beberapa upaya pembayaran jika kondisi sebelumnya terminal. Upaya yang ambigu ditahan untuk rekonsiliasi.
- Jadwal disimpan UTC, dibandingkan menurut tanggal WIB, dan baru menahan kapasitas setelah konfirmasi admin.
- Materi dikirim setelah minimal satu poster dan caption valid. Versi submission tersedia di konteks activity log.
- Insight dilepas ke pelanggan setelah report diterbitkan. Semua slot aktif yang wajib diposting dan memiliki insight yang diperlukan menentukan penyelesaian item.
- Tautan akses memiliki masa berlaku 30 menit dan sekali pakai. Sesi portal berlaku maksimal 12 jam dengan batas sesi Laravel yang mungkin lebih pendek.
