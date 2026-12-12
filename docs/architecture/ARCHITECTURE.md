# Arsitektur

| Lapisan | Tanggung jawab |
|---|---|
| Blade, Alpine, Vite, JS | Render dokumen dan state UI, request JSON, upload dengan XHR. |
| Form Requests dan controller | Validasi, sesi, otorisasi file dan order, pemetaan respons. |
| Pricing, Checkout, Xendit | Perhitungan rupiah, snapshot, reservasi, transaksi dan status provider. |
| Workflow, Media, OrderAccess | Transisi item, slot, berkas privat, dan akses pelanggan. |
| Filament, Livewire | Halaman operasional, CRUD katalog dan konten, konfigurasi, laporan. |
| MySQL, Redis, storage | State bisnis, sesi/cache/queue, dan berkas. |
| Scheduler dan Horizon | Rekonsiliasi, reminder, pemeliharaan token, dan pengiriman email. |

Order row dilock sebelum item dan slot. Penjadwalan juga mengunci baris sequence tanggal WIB. Checkout mengunci master diskon sebelum mencatat pemakaian. Webhook mengunci order dan upaya. Network call keluar dijalankan setelah pembuatan upaya lokal supaya timeout tidak menahan transaksi SQL.
