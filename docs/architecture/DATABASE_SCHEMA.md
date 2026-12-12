# Database schema

```mermaid
erDiagram
    CUSTOMER ||--o{ ORDER : places
    ORDER ||--|{ ORDER_ITEM : contains
    PACKAGE ||--o{ ORDER_ITEM : snapshots
    ORDER ||--o| INVOICE : issues
    ORDER ||--o{ PAYMENT_ATTEMPT : uses
    PAYMENT_ATTEMPT ||--o{ REFUND : refunds
    ORDER_ITEM ||--|{ PUBLICATION : schedules
    PUBLICATION ||--o{ PUBLICATION_INSIGHT : reports
    ORDER_ITEM ||--o{ MEDIA_FILE : owns
    ORDER ||--o{ DISCOUNT_USAGE : reserves
    ORDER ||--o{ ORDER_ACCESS_TOKEN : grants
```

| Kelompok | Penyimpanan dan constraint |
|---|---|
| Identitas | `customers.email` unik, snapshot kontak order, `users.role_id` FK, permission berupa JSON pada roles. |
| Paket dan penawaran | `packages.slug` dan `vouchers.code` unik. Benefit, requirement, pajak, bundle, dan eligibility disimpan sebagai konfigurasi JSON atau kolom master. |
| Pesanan | Checkout UUID unik, snapshot paket/harga per unit, event disimpan pada order item. FK melindungi histori. |
| Slot dan insight | Kombinasi item+sequence publikasi unik. Index status dan jadwal untuk pencarian. `captured_on` dan `released_at` dipisah. |
| Media | File posterior atau insight menunjuk order item. Path yang dihasilkan server unik. Soft delete menyimpan histori. |
| Pembayaran | Referensi internal, request ID, payment ID, dan refund ID unik. Audit dan webhook fingerprint menyimpan riwayat. |
| Diskon dan pajak | Pemakaian diskon unik menurut order, jenis, dan master ID. Rincian diskon dan aturan pajak yang digunakan disnapshot dalam harga item. |
| Invoice | Invoice unik per order, nomor unik dan snapshot penerbit. Rincian item berasal dari snapshot order. |
| CMS | `content_entries` menyatukan help, FAQ, showcase, kebijakan, dan panduan admin. `settings` menyimpan konfigurasi teks, aset, jadwal dan notifikasi. |

Tipe, index, dan aturan referential integrity yang persis merupakan bagian dari migrasi di `database/migrations`.
