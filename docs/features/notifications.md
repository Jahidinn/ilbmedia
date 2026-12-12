# Notifikasi

Menyampaikan perkembangan pesanan dan reminder.

| Alur | Langkah dan hak akses |
|---|---|
| Pelanggan | Cek email untuk tautan akses dan perubahan status. |
| Staf | Atur subjek/isi dan aktifkan event di Notifikasi email. Pantau queue melalui Horizon. Izin yang digunakan adalah settings untuk template, audit untuk Horizon. |

## Data, konfigurasi, dan aturan

- Penyimpanan menggunakan `settings.notification_*, notification_logs dan queue`.
- Dedup per order/event/identitas event/penerima. Payload job terenkripsi. Notifikasi tidak mengesahkan status pembayaran.
- SMTP. LOG mail hanya untuk localhost. ILB_OPERATIONS_EMAIL dapat menjadi tujuan antrean.

## Pengujian dan masalah umum

Tes domain menggunakan queue fake. Jika gagal, cek mail transport, worker dan failed jobs.

Dashboard menampilkan jumlah notifikasi gagal kepada pemegang izin audit dan menyediakan tautan ke riwayat. Sistem mencatat satu peristiwa monitoring per perubahan dari antrean menjadi gagal. Retry yang berhasil menghapus status gagal tersebut.
