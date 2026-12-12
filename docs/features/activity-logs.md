# Log aktivitas

Menelusuri tindakan staf, perubahan dan tahapan order.

| Alur | Langkah dan hak akses |
|---|---|
| Pelanggan | Lihat status dan riwayat yang relevan pada detail pesanan. |
| Staf | Audit memilih waktu dan membuka konteks log. Izin yang digunakan adalah audit untuk detail internal, pemilik order untuk riwayat terbatas. |

## Data, konfigurasi, dan aturan

- Penyimpanan menggunakan `activity_logs, webhook_logs, notification_logs`.
- Status menyimpan konteks, admin pelaku, waktu, dan catatan. Webhook disimpan sebagai fingerprint dan referensi.
- Batasi akses log dan backup.

## Pengujian dan masalah umum

Filter aktivitas per fitur. Jika email gagal, lihat notification_logs dan queue.
