# MASTER PROMPT — ILB MEDIA PARTNER MANAGEMENT SYSTEM

## 1. Peran dan tujuan project

Bertindaklah sebagai Senior Full Stack Laravel Developer, Software Architect, UI/UX Designer, Database Engineer, DevOps Engineer, dan QA Engineer.

Buat aplikasi web lengkap untuk pengelolaan layanan Instagram Media Partner milik ILB Media.

Aplikasi harus benar-benar berfungsi, bukan sekadar prototype, mockup, proof of concept, atau kumpulan halaman statis.

Hasil akhir harus berupa satu ZIP full source code yang dapat saya download, extract, konfigurasi `.env`, instalasi, migration, seeder, dan jalankan melalui Docker maupun localhost biasa.

Jangan mengurangi spesifikasi untuk mempercepat pengerjaan. Jangan membuat tombol yang tidak berfungsi, halaman placeholder, data simulasi sebagai pengganti backend, atau mengklaim fitur selesai apabila belum diimplementasikan.

Lakukan implementasi, pengujian, dan audit terhadap seluruh requirement sebelum menyerahkan hasil akhir.

## 2. Identitas brand

- Brand: ILB Media
- Nama aplikasi: ILB Media Partner
- Nama admin panel: ILB Media Admin
- Website: https://ilbmedia.web.id
- Instagram: @info.lomba.beasiswa
- Partner kolaborasi: https://evenverse.id
- Bahasa aplikasi: Bahasa Indonesia
- Mata uang: IDR / Rupiah
- Timezone tampilan: Asia/Jakarta (WIB)
- Nama database: `ilbmedia`

Website saat ini merupakan static landing page yang nantinya akan digantikan aplikasi ini.

Logo, identitas legal, alamat usaha, email, WhatsApp, dan aset brand harus dapat dikonfigurasi melalui admin panel. Jangan mengarang identitas legal, statistik bisnis, testimoni, atau data perusahaan.

## 3. Technology stack

Gunakan:

- Laravel 13.
- PHP 8.4.
- MySQL 8.4.
- Blade Template.
- Tailwind CSS 4.
- Alpine.js.
- Vanilla JavaScript.
- Vite.
- Filament versi stabil yang kompatibel dengan Laravel 13.
- Livewire sesuai kebutuhan, terutama pada Filament.
- Redis untuk cache, session, queue, dan locking pada production.
- Laravel Horizon.
- Laravel Scheduler.
- Laravel Mail dengan SMTP.
- PDF generator berbasis Blade yang kompatibel dengan Laravel.
- Lucide Icons.
- Pest atau PHPUnit.
- Browser testing untuk pengujian UI.
- Docker menggunakan Server Side Up PHP.
- Docker Compose.
- GitHub Actions untuk CI/CD apabila menggunakan GitHub.

Gunakan versi dependency stabil dan kompatibel. Periksa dokumentasi resmi masing-masing teknologi sebelum implementasi.

Jangan mengarang nama package, method, endpoint, atau API.

Sertakan `composer.lock` dan `package-lock.json` yang valid.

### Pendekatan frontend

Gunakan pendekatan hybrid untuk menjaga performa.

- Landing page: Blade + Tailwind CSS.
- Navigasi: Alpine.js.
- Keranjang: Vanilla JavaScript atau Alpine.js.
- Checkout: Blade + JavaScript.
- Form jadwal dinamis: JavaScript.
- Upload poster: asynchronous upload dengan progress.
- Datepicker: native HTML date input atau datepicker yang benar-benar kompatibel dengan mobile.
- Timepicker: native time input atau pilihan slot waktu.
- Admin CRUD: Filament + Livewire.
- Posting Center: custom Filament page dengan JavaScript ringan jika diperlukan.
- Insight Center: custom Filament page.
- Help Center: Blade dengan pencarian ringan.

Jangan memaksakan Livewire untuk seluruh interaksi apabila JavaScript biasa lebih cepat dan efisien.

## 4. Design system — LOCKED

Desain harus modern, profesional, editorial, minimalis, dan terlihat seperti website yang dirancang oleh UI/UX designer berpengalaman.

Hindari AI slop.

### Color palette

| Elemen | Warna |
|---|---|
| Primary navy | `#263D63` |
| Primary hover | `#1D3152` |
| Background | `#F3F7FC` |
| Surface | `#FFFFFF` |
| Primary text | `#172A46` |
| Secondary text | `#52627C` |
| Muted text | `#667995` |
| Border | `#DFE8F4` |
| Secondary surface | `#EDF3FB` |
| Accent blue | `#518BD7` |
| Light blue | `#A7C7EE` |
| Success | Hijau yang restrained |
| Warning | Amber yang restrained |
| Error | Merah yang restrained |

Warna status harus memenuhi standar kontras aksesibilitas.

Jangan gunakan warna ungu sebagai primary maupun aksen dekoratif.

### Typography

- Heading: Manrope.
- Body dan interface: Inter.
- Fallback: system sans-serif.
- Invoice: font sans-serif profesional yang dapat di-embed ke PDF.

Ukuran tipografi:

| Elemen | Desktop | Mobile |
|---|---|---|
| Hero heading | 32–44 px | 28–32 px |
| Section heading | 20–26 px | 20–24 px |
| Subheading | 16–18 px | 16–18 px |
| Body | 15–16 px | 14–16 px |
| Label | 12–13 px | 12–13 px |
| Form input | 16 px | Minimal 16 px |

Gunakan hierarchy yang jelas, line-height nyaman, dan font weight yang tidak berlebihan.

### Layout

- Max content width sekitar 1280 px.
- Desktop horizontal padding 32–48 px.
- Mobile horizontal padding 16–20 px.
- Border radius sekitar 4–8 px.
- Thin borders.
- Shadow sangat minimal.
- Whitespace proporsional.
- Grid editorial yang rapi.
- Gunakan ikon Lucide secara konsisten.
- Gunakan poster event asli sebagai visual utama apabila tersedia.

### Larangan desain

- Tidak menggunakan gradient dekoratif.
- Tidak menggunakan warna ungu.
- Tidak menggunakan glassmorphism.
- Tidak menggunakan glow effect.
- Tidak menggunakan blob abstrak.
- Tidak menggunakan ilustrasi AI generik.
- Tidak menggunakan rounded card berlebihan.
- Tidak menggunakan pill untuk seluruh elemen.
- Tidak menggunakan badge dekoratif berlebihan.
- Tidak menggunakan dashboard dengan terlalu banyak kartu tanpa fungsi.
- Tidak menggunakan animasi berat.
- Tidak menggunakan emoji sebagai pengganti ikon interface.
- Tidak menggunakan teks marketing panjang dan generik.
- Tidak menggunakan fake statistics, fake testimonials, atau fake client logos.

Desain harus memiliki karakter brand sendiri.

Dark mode bukan prioritas MVP.

## 5. Prinsip UI/UX

Target pengguna adalah mahasiswa, panitia event, organisasi, komunitas, dan orang awam yang belum terbiasa menggunakan aplikasi media partner.

Prinsip utama:

**Simple to use, complete behind the scenes.**

Gunakan bahasa Indonesia yang singkat, jelas, dan mudah dipahami.

- Minimalkan teks yang tidak diperlukan.
- Satu primary action yang jelas pada setiap konteks.
- Gunakan progressive disclosure.
- Form panjang dibagi menjadi beberapa langkah.
- Gunakan accordion untuk item pesanan yang banyak.
- Gunakan empty state yang informatif.
- Gunakan inline validation.
- Gunakan loading state yang jelas.
- Gunakan skeleton seperlunya.
- Gunakan konfirmasi untuk tindakan destruktif.
- Jangan menggunakan modal atau popup berlebihan.
- Gunakan tooltip yang dapat diakses melalui sentuhan dan keyboard.
- Tampilkan instruksi sesuai konteks.
- Sediakan halaman panduan untuk penjelasan lebih lengkap.
- Pertahankan input pengguna ketika validasi gagal.
- Berikan feedback yang jelas setelah tindakan berhasil atau gagal.

Contoh microcopy:

- “Pilih paket”
- “Lanjut ke pembayaran”
- “Lengkapi materi”
- “Pilih jadwal posting”
- “Kirim materi”
- “Perbaiki materi”
- “Lihat postingan”
- “Lihat hasil posting”
- “Download invoice”
- “Hubungi admin”
- “Cek pesanan”

Hindari istilah teknis seperti payment capture, submission, access token, dan webhook pada halaman pelanggan.

### Mobile-first wajib

Seluruh halaman publik, customer portal, dan admin harus nyaman digunakan melalui HP.

- Mendukung lebar layar mulai 320 px.
- Tidak ada horizontal overflow halaman.
- Touch target minimal 44 px.
- Form single-column pada layar kecil.
- Font input minimal 16 px untuk menghindari auto zoom iOS.
- Datepicker dan timepicker kompatibel dengan Android dan iOS.
- Upload gambar dari galeri maupun file manager.
- Mendukung multiple upload.
- Upload progress.
- Preview gambar.
- Fullscreen image preview dan zoom.
- Download poster original.
- Download ZIP.
- Download PDF.
- Copy caption dengan Clipboard API dan fallback.
- Filter menggunakan drawer atau bottom sheet pada mobile.
- Navigasi mobile menggunakan drawer.
- Tabel admin berubah menjadi list atau card yang fungsional pada mobile.
- Kalender menggunakan agenda view sebagai default mobile.
- Sticky action button apabila diperlukan.
- Tidak mengandalkan hover.
- Mendukung keyboard navigation.
- Mendukung prefers-reduced-motion.

Uji minimal pada Chrome Android, Safari iOS, dan desktop browser. Jangan mengklaim pengujian perangkat fisik jika hanya melakukan emulasi.

## 6. Landing page

Buat landing page modern editorial, bukan template SaaS generik.

### Navbar

- Logo ILB Media.
- Beranda.
- Paket.
- Cara Kerja.
- Panduan.
- Kontak.
- Cek Pesanan.
- CTA Pilih Paket.

### Hero

Gunakan headline yang singkat, misalnya:

“Bikin event kamu lebih terlihat.”

Subheadline:

“Publikasikan lomba, beasiswa, dan event melalui jaringan media ILB Media.”

Primary CTA: Pilih Paket.

Secondary CTA: Cara Kerja.

Hero menggunakan layout editorial asimetris dengan visual poster event asli. Jangan membuat ilustrasi generik yang tidak berkaitan dengan bisnis.

### Section landing page

1. Hero.
2. Social proof berdasarkan data aktual apabila tersedia.
3. Cara kerja dalam tiga atau empat langkah.
4. Empat paket berbayar.
5. Paket Free dan Kolaborasi sebagai section terpisah.
6. Perbandingan paket.
7. Showcase publikasi event asli.
8. FAQ.
9. Contact CTA.
10. Footer.

Footer berisi kontak, Instagram, panduan, kebijakan privasi, syarat dan ketentuan.

### Landing Page CMS

Admin dapat mengubah:

- Logo dan favicon.
- Hero headline.
- Hero description.
- Hero image.
- CTA.
- Section visibility.
- Urutan section.
- Showcase poster.
- Statistik aktual.
- FAQ.
- Testimoni asli.
- Kontak.
- Footer.
- SEO title.
- Meta description.
- Open Graph image.
- Terms and conditions.
- Privacy policy.

Jangan tampilkan section statistik atau testimoni apabila belum ada data.

## 7. Manajemen paket

Terdapat enam paket awal:

- Empat paket berbayar.
- Satu paket Free.
- Satu paket Kolaborasi.

Contoh konfigurasi awal:

| Paket | Harga contoh | Maks. poster | Jumlah posting |
|---|---:|---:|---:|
| Basic | Rp25.000 | 1 | 1 |
| Standard | Rp50.000 | 3 | 1 |
| Advance | Rp100.000 | 5 | 2 |
| Premium | Rp150.000 | 10 | 3 |
| Free | Rp0 | 1 | 1 |
| Kolaborasi | Rp0 | 3 | 1 |

Harga, nama, benefit, dan kuota tersebut hanya contoh. Jangan dianggap harga resmi ILB Media.

Seeder production menyediakan enam paket awal dalam kondisi nonaktif sampai admin melakukan konfigurasi.

Admin dapat:

- Membuat paket.
- Mengubah nama paket.
- Mengubah slug.
- Mengubah harga.
- Mengubah deskripsi.
- Mengubah benefit.
- Mengubah persyaratan.
- Mengubah jumlah maksimal poster.
- Mengubah jumlah publikasi.
- Mengatur request jadwal.
- Mengatur kebutuhan verifikasi.
- Mengatur insight.
- Mengatur deadline insight.
- Mengatur jumlah maksimal screenshot insight.
- Mengatur pajak per paket.
- Mengatur paket unggulan.
- Mengatur urutan.
- Mengaktifkan atau menonaktifkan paket.

Field minimal:

- id
- name
- slug
- type: paid, free, collaboration
- price
- description
- max_posters
- publication_count
- allow_schedule_request
- requires_verification
- includes_insight
- insight_due_hours
- max_insight_files
- is_featured
- is_active
- sort_order
- timestamps

Gunakan relasi untuk benefit dan requirement jika sesuai.

Jangan hardcode jumlah paket, harga, atau kuota dalam frontend maupun business logic.

Paket yang telah memiliki transaksi tidak boleh dihapus permanen tanpa perlindungan histori.

Simpan snapshot paket pada order item agar perubahan harga, kuota, benefit, pajak, atau konfigurasi paket tidak memengaruhi transaksi sebelumnya.

## 8. Guest checkout dan customer identity

Pelanggan dapat memesan tanpa membuat akun.

Data wajib:

- Nama pribadi atau nama organisasi.
- Nomor WhatsApp.
- Email.

Data event:

- Nama event.
- Tanggal event jika relevan.
- Informasi tambahan sesuai kebutuhan paket.

Gunakan input type email dan tel.

Normalisasi nomor WhatsApp ke format internasional yang konsisten.

Validasi email dan nomor WhatsApp.

Akun pelanggan opsional untuk repeat customer. Jangan mewajibkan login atau registrasi sebelum checkout.

Admin memiliki sistem autentikasi terpisah.

## 9. Multi-package checkout

User dapat memilih lebih dari satu paket berbayar dalam satu transaksi.

User juga dapat membeli beberapa unit paket yang sama.

Contoh:

- Basic × 1.
- Advance × 1.
- Premium × 2.

Jumlah total publikasi:

1 + 2 + 6 = 9 posting.

Setiap unit paket memiliki workflow independen, meskipun berada dalam satu order.

Satu transaksi memiliki:

- Satu identitas pelanggan.
- Satu order.
- Beberapa order item.
- Satu total pembayaran.
- Satu invoice.
- Satu akses customer portal.

Setiap order item memiliki:

- Event sendiri.
- Snapshot paket.
- Harga.
- Alokasi voucher.
- Pajak.
- Kuota poster.
- Caption.
- Materi.
- Jadwal publikasi.
- Status review.
- Status publikasi.
- Link posting.
- Insight.

User dapat menggunakan event yang sama atau berbeda untuk setiap item.

Jika user membeli dua Premium, buat dua order item independen, masing-masing dengan tiga slot publikasi.

Jangan menggabungkan seluruh slot menjadi satu workflow yang tidak dapat diproses secara independen.

Keranjang harus mendukung:

- Tambah paket.
- Hapus paket.
- Ubah kuantitas.
- Lihat benefit.
- Lihat total kuota publikasi.
- Voucher.
- Pajak.
- Ringkasan pembayaran.

Checkout dibagi menjadi tiga langkah:

1. Pilih paket.
2. Isi data diri.
3. Bayar.

Paket Free dan Kolaborasi menggunakan alur pengajuan terpisah dari keranjang berbayar agar verifikasi tidak dapat dilewati.

## 10. Pembayaran Xendit Payments API V3

WAJIB menggunakan dokumentasi resmi Xendit.

Referensi utama:

https://docs.xendit.co/

Gunakan Xendit Payments API V3, dengan Payment Request endpoint yang sesuai dokumentasi resmi, termasuk `POST /v3/payment_requests` apabila masih merupakan endpoint yang berlaku.

Jangan menggunakan legacy Invoice API sebagai pengganti tanpa persetujuan.

Jangan mencampur Payments API V3 dan Payment Session API tanpa memahami perbedaannya.

Sebelum implementasi:

- Periksa dokumentasi resmi terbaru.
- Periksa endpoint.
- Periksa API version header.
- Periksa request payload.
- Periksa response payload.
- Periksa channel properties.
- Periksa authentication.
- Periksa webhook event.
- Periksa status lifecycle.
- Periksa expiration.
- Periksa refund.
- Periksa idempotency.
- Periksa metode pembayaran yang tersedia di Indonesia.

Implementasikan metode pembayaran yang benar-benar didukung oleh API V3 dan akun merchant. QRIS, Virtual Account, e-wallet, atau channel lainnya hanya ditampilkan apabila tersedia dan dikonfigurasi.

Jangan mengarang payload atau field.

### Payment flow

1. User membuat order.
2. Backend menghitung total final.
3. Backend membuat payment request.
4. User mendapatkan instruksi pembayaran atau redirect sesuai channel.
5. User menyelesaikan pembayaran.
6. Xendit mengirim webhook.
7. Backend memverifikasi webhook.
8. Backend memperbarui status pembayaran secara idempotent.
9. Invoice diperbarui.
10. User mendapatkan akses upload materi.
11. Email konfirmasi dikirim melalui queue.

### Payment security

- Secret API key hanya di server.
- Verifikasi webhook sesuai dokumentasi resmi.
- Gunakan callback token jika merupakan mekanisme yang didokumentasikan.
- Verifikasi reference ID.
- Verifikasi payment request ID.
- Verifikasi payment ID.
- Verifikasi nominal.
- Verifikasi currency.
- Verifikasi status.
- Gunakan database transaction.
- Gunakan locking.
- Gunakan unique constraints.
- Tangani duplicate webhook.
- Tangani out-of-order webhook.
- Tangani late payment.
- Tangani payment expiry.
- Tangani payment failure.
- Tangani retry payment.
- Tangani refund.
- Simpan webhook logs secara aman.
- Redact data sensitif.
- Sediakan rekonsiliasi pembayaran.

Jangan pernah menganggap pembayaran berhasil hanya berdasarkan success redirect dari browser.

User hanya dapat mengakses upload materi paket berbayar setelah backend memverifikasi pembayaran berhasil.

Jika total pembayaran Rp0 karena voucher yang valid, gunakan status internal `no_payment_required`, tanpa membuat payment request Xendit, dengan audit trail yang jelas.

Sediakan test mode dan live mode yang aman.

Lakukan pengujian sandbox apabila kredensial tersedia. Jika tidak tersedia, gunakan automated tests dengan mock berdasarkan dokumentasi resmi dan laporkan bahwa sandbox end-to-end belum diuji.

## 11. Paket Free

Alur:

1. User memilih paket Free.
2. User mengisi identitas.
3. User memasukkan username dan link profil Instagram.
4. User memenuhi persyaratan follow akun Instagram ILB Media.
5. User mengirim pengajuan.
6. Admin memeriksa persyaratan.
7. Admin menyetujui atau menolak.
8. Jika disetujui, user dapat upload poster dan caption.
9. Admin menentukan jadwal sesuai konfigurasi paket.
10. User dapat memantau status dan link posting.

Tidak ada checkout pembayaran.

Jangan mengklaim verifikasi follow Instagram otomatis jika tidak menggunakan API resmi yang mendukungnya.

Default verifikasi dilakukan secara manual oleh admin.

Admin dapat mengatur persyaratan Free secara dinamis.

## 12. Paket Kolaborasi Evenverse

Alur:

1. User memilih paket Kolaborasi.
2. User mengisi identitas.
3. User memasukkan link event yang telah dipublikasikan di evenverse.id.
4. Sistem memvalidasi format URL dan domain yang diizinkan.
5. Admin memverifikasi event.
6. Admin menyetujui atau menolak.
7. User dapat upload poster dan caption setelah disetujui.
8. Admin memproses publikasi.

Tidak ada checkout pembayaran.

Default verifikasi dilakukan secara manual.

Integrasi otomatis hanya boleh dibuat jika tersedia dokumentasi API resmi Evenverse dan akses yang diperlukan.

Jangan mengarang API Evenverse.

## 13. Voucher Management

Admin dapat membuat voucher tanpa mengubah source code.

Jenis voucher:

- Persentase.
- Nominal tetap.
- Persentase dengan maksimal potongan.
- Voucher 100%.
- Voucher paket tertentu.
- Voucher seluruh paket berbayar.
- Voucher personal berdasarkan email atau WhatsApp.
- Voucher campaign.

Field minimal:

- name
- code
- type
- value
- max_discount
- minimum_purchase
- starts_at
- expires_at
- usage_limit
- usage_limit_per_customer
- eligible_packages
- eligible_customer
- is_public
- is_active

Business rules:

- Default satu voucher per transaksi.
- Voucher hanya berlaku pada item yang memenuhi syarat.
- Diskon tidak boleh melebihi harga yang eligible.
- Total transaksi tidak boleh negatif.
- Validasi voucher dilakukan di backend.
- Alokasikan diskon ke order item secara deterministik.
- Simpan snapshot voucher.
- Tangani pembulatan rupiah secara konsisten.
- Reserve kuota voucher ketika payment request dibuat.
- Confirm penggunaan voucher ketika pembayaran berhasil.
- Release reservation hanya setelah status pembayaran dipastikan expired atau cancelled.
- Gunakan database locking untuk mencegah overselling kuota.
- Tangani late payment secara aman.
- Voucher lama tidak berubah jika master voucher diedit.
- Admin dapat menonaktifkan voucher.
- Voucher tidak dapat digunakan untuk melewati verifikasi paket Free dan Kolaborasi.

Admin dapat melihat:

- Total penggunaan.
- Kuota tersisa.
- Total diskon.
- Pendapatan dari voucher.
- Riwayat pelanggan.
- Periode penggunaan.
- Export laporan.

## 14. Tax Management

Pajak dapat dikonfigurasi melalui admin.

Default pajak nonaktif.

Mode:

- Nonaktif.
- Tax exclusive.
- Tax inclusive.

Admin dapat mengatur:

- Nama pajak.
- Tarif pajak.
- Tanggal efektif.
- Penerapan seluruh paket atau paket tertentu.
- Identitas legal penerbit.
- NPWP opsional.
- Tampilan pajak pada checkout.
- Tampilan pajak pada invoice.
- Riwayat perubahan.

Perhitungan dilakukan per order item.

Default business rule perhitungan komersial adalah voucher mengurangi harga sebelum penghitungan pajak, tetapi penerapan perpajakan harus dapat disesuaikan dengan kewajiban usaha ILB Media.

Contoh tax exclusive:

- Subtotal: Rp175.000.
- Voucher 10%: Rp17.500.
- Dasar perhitungan: Rp157.500.
- Pajak contoh 11%: Rp17.325.
- Total: Rp174.825.

Tarif 11% hanya ilustrasi, bukan tarif resmi yang ditetapkan untuk ILB Media.

Tax inclusive:

- Harga sudah termasuk pajak.
- Hitung komponen pajak dari harga setelah diskon sesuai konfigurasi.
- Jangan menambahkan pajak dua kali.

Simpan nilai uang dalam integer rupiah atau tipe decimal yang sesuai, bukan floating point.

Simpan snapshot tarif, mode, dasar perhitungan, dan nominal pajak pada transaksi.

Perubahan tarif tidak mengubah invoice lama.

Refund harus memiliki penyesuaian diskon dan pajak yang tercatat.

Invoice komersial bukan otomatis Faktur Pajak resmi.

## 15. Upload materi publikasi

Setelah pembayaran berhasil atau verifikasi disetujui, user dapat melengkapi materi.

Setiap order item memiliki:

- Nama event.
- Poster.
- Caption.
- Request jadwal.
- Catatan tambahan.

Jumlah maksimal poster mengikuti snapshot paket.

Contoh:

- Basic maksimal satu poster.
- Premium maksimal sepuluh poster.

Default batas ukuran gambar dapat dikonfigurasi, misalnya 10 MB per file.

Dukung format JPG, JPEG, PNG, dan WebP.

Validasi:

- MIME type.
- File signature jika diperlukan.
- File size.
- Jumlah file.
- Kepemilikan order.
- Status pembayaran atau verifikasi.
- Caption length sesuai kebutuhan platform.
- Kuota paket.

Fitur:

- Multiple upload.
- Upload progress.
- Preview poster.
- Hapus poster.
- Urutkan poster carousel.
- Simpan draft.
- Caption character counter.
- Copy materi dari item sebelumnya.
- Duplikat poster dan caption antaritem dalam order yang sama.
- Revisi materi.
- Riwayat revisi.
- Catatan admin.

Simpan file original secara private.

Buat thumbnail teroptimasi untuk preview.

Default MVP menggunakan satu set poster dan caption per order item yang digunakan untuk seluruh slot posting pada item tersebut.

Struktur database harus memungkinkan pengembangan materi berbeda per publikasi di masa depan.

Admin dapat memproses order item yang sudah siap tanpa menunggu seluruh item dalam satu order.

## 16. Request jadwal posting dinamis

Jumlah form request jadwal harus mengikuti kuota publikasi setiap unit paket yang dibeli.

Contoh:

- Advance × 1 = 2 request jadwal.
- Premium × 2 = 6 request jadwal.
- Total = 8 request jadwal.

Tampilkan form dalam accordion per order item.

Setiap slot memiliki:

- Posting ke-1, ke-2, dan seterusnya.
- Tanggal request.
- Jam request.
- Timezone WIB.
- Catatan opsional.

Jangan hanya membuat satu datepicker untuk satu transaksi.

Validasi:

- Jumlah slot sesuai snapshot paket.
- Tidak dapat memilih waktu lampau.
- Lead time sesuai pengaturan.
- Jam operasional.
- Hari libur.
- Kapasitas posting.
- Konflik jadwal.
- Ownership.
- Status order item.

Admin dapat mengonfirmasi jadwal atau menjadwalkan ulang.

Simpan requested_at dan scheduled_at secara terpisah.

User dapat melihat jadwal request dan jadwal final.

Kirim notifikasi apabila jadwal diubah.

Gunakan penyimpanan timestamp yang konsisten, idealnya UTC, dan tampilkan Asia/Jakarta.

### Pengaturan jadwal

Admin dapat mengatur:

- Jam operasional.
- Hari operasional.
- Hari libur.
- Minimum lead time.
- Interval slot.
- Maksimum posting per hari.
- Reminder sebelum posting.
- Grace period keterlambatan.
- Kebijakan konflik jadwal.
- Apakah user dapat request jadwal per paket.

Contoh default yang dapat diubah:

- Jam operasional 08.00–22.00 WIB.
- Interval 30 menit.
- Lead time H+1.
- Kapasitas 15 posting per hari.
- Reminder 30 menit sebelum posting.
- Grace period 15 menit.

Semua angka merupakan konfigurasi contoh.

## 17. Customer Portal tanpa login

Pelanggan mendapatkan link akses pesanan melalui email.

Gunakan secure magic link.

- Token acak yang kuat.
- Token disimpan dalam bentuk hash.
- Memiliki expiration.
- Dapat dicabut.
- Rate limiting.
- Tidak mengekspos data pelanggan melalui URL publik.
- Akses hanya untuk order yang dimiliki.
- Gunakan session yang aman setelah token diverifikasi.

Halaman Cek Pesanan:

- Input kode pesanan.
- Input email.
- Kirim link akses ke email yang sesuai.
- Berikan respons generik untuk mencegah enumerasi pelanggan.

Jangan membuka detail order hanya berdasarkan kode pesanan.

### Tampilan portal

Tampilkan:

- Kode pesanan.
- Ringkasan paket.
- Status pembayaran.
- Total item.
- Progress keseluruhan.
- Progress masing-masing item.
- Tindakan yang harus dilakukan berikutnya.
- Invoice.
- Materi.
- Jadwal.
- Link posting.
- Insight.
- Riwayat status.
- Hubungi admin.
- Panduan.

Primary action berubah sesuai kondisi:

- Belum bayar: Bayar sekarang.
- Menunggu verifikasi: Lihat status.
- Belum upload: Lengkapi materi.
- Perlu revisi: Perbaiki materi.
- Materi disetujui: Lihat jadwal.
- Sudah diposting: Lihat postingan.
- Insight tersedia: Lihat hasil posting.
- Selesai: Pesan lagi.

Untuk multi-package, tampilkan tindakan sesuai status setiap order item.

## 18. Status dan workflow

Pisahkan status order, payment, verification, submission, publication, dan insight.

Jangan menggunakan satu field status untuk seluruh proses.

Contoh status workflow:

- pending_payment
- pending_verification
- verification_rejected
- awaiting_material
- under_review
- revision_required
- approved
- scheduled
- published
- completed
- cancelled

Payment status internal harus dipetakan dari lifecycle Xendit yang sebenarnya.

Publication status minimal:

- pending_schedule
- scheduled
- published
- cancelled

Overdue dapat dihitung dari scheduled_at, status, dan grace period.

Insight status minimal:

- pending
- available
- overdue
- not_required

Setiap publikasi diproses independen.

Order item selesai apabila seluruh publikasi yang diwajibkan telah selesai dan insight yang diwajibkan tersedia.

Order keseluruhan selesai apabila seluruh item aktif memenuhi aturan penyelesaian.

Tangani pembatalan dan refund secara eksplisit.

Simpan status history, actor, timestamp, dan alasan perubahan.

## 19. Admin Panel

Gunakan Filament versi kompatibel dengan custom theme navy ILB Media.

Jangan hanya menggunakan tampilan default tanpa penyesuaian UX.

Admin harus mobile-friendly dan mudah digunakan untuk operasional posting Instagram melalui HP.

### Navigasi admin

Kelompokkan menu agar tidak terlalu panjang.

Overview:
- Dashboard.

Operasional:
- Posting Center.
- Kalender Publikasi.
- Insight Center.
- Semua Pesanan.
- Paket Berbayar.
- Paket Free.
- Paket Kolaborasi.
- Antrean Verifikasi.
- Review Materi.

Bisnis:
- Manajemen Paket.
- Manajemen Voucher.
- Transaksi.
- Invoice.
- Pelanggan.
- Laporan.

Website:
- Landing Page.
- Showcase.
- FAQ.
- Help Center.
- Kontak.

Pengaturan:
- Jadwal.
- Invoice.
- Pajak.
- Notifikasi.
- Branding.
- Admin & Role.
- Activity Log.
- Sistem.

Bantuan:
- Panduan Admin.

### Dashboard

Tampilkan data aktual:

- Posting hari ini.
- Posting besok.
- Posting terlambat.
- Belum diposting.
- Menunggu verifikasi.
- Menunggu review materi.
- Materi perlu revisi.
- Insight belum tersedia.
- Insight terlambat.
- Pesanan baru.
- Pembayaran berhasil.
- Pendapatan.
- Ringkasan per paket.

Gunakan statistik yang benar-benar berasal dari database.

Dashboard harus mengutamakan pekerjaan yang perlu dilakukan, bukan dekorasi.

## 20. Posting Center

Posting Center merupakan fitur operasional utama.

Admin dapat melihat daftar seluruh slot publikasi yang perlu diposting.

Tampilkan:

- Nama event.
- Paket.
- Kode pesanan.
- Posting keberapa.
- Jumlah total posting.
- Tanggal request.
- Jadwal final.
- Status.
- Preview poster.
- Caption.
- PIC.
- Kontak pelanggan.
- Catatan admin.

### Quick actions

- Copy caption.
- Download poster satu per satu.
- Download semua poster dalam ZIP.
- Preview poster.
- Buka Instagram.
- Hubungi pelanggan via WhatsApp.
- Konfirmasi jadwal.
- Reschedule.
- Tandai sudah diposting.
- Input link posting Instagram.
- Tambah catatan.

Admin harus dapat menyalin caption dengan satu klik.

Download harus menggunakan file original, bukan thumbnail.

Jika browser mendukung Web Share API, sediakan sebagai enhancement opsional.

Jangan mengandalkan Web Share API sebagai satu-satunya cara download.

### Filter

- Hari ini.
- Besok.
- Minggu ini.
- Rentang tanggal.
- Paket.
- Jenis paket.
- Status publikasi.
- Belum diposting.
- Terlambat.
- Sudah diposting.
- Status pembayaran.
- Status materi.
- PIC admin.
- Nama event.
- Nama organisasi.
- Nomor WhatsApp.
- Email.
- Kode pesanan.

Simpan filter pada URL query string jika memungkinkan.

Gunakan server-side pagination dan database index.

### View

- List.
- Agenda.
- Kalender mingguan.
- Kalender bulanan.
- Kanban workflow apabila membantu operasional.

Mobile default menggunakan list atau agenda.

### Publikasi

Posting Instagram dilakukan manual oleh admin pada MVP.

Setelah posting:

- Admin memasukkan permalink Instagram.
- Sistem mencatat published_at.
- Sistem mencatat published_by.
- User dapat membuka link.
- Sistem membuat atau mengaktifkan kewajiban insight.
- Notifikasi dikirim.

Jangan mengklaim auto-posting Instagram jika belum mengintegrasikan API resmi.

## 21. Insight Center

User dapat melihat insight setiap jadwal yang telah diposting.

Setiap publication memiliki insight independen.

Admin dapat:

- Upload screenshot insight.
- Upload beberapa screenshot.
- Preview screenshot.
- Menghapus atau mengganti screenshot dengan audit history.
- Menambahkan catatan.
- Mengatur tanggal pengambilan insight.
- Mengisi metrik secara opsional.
- Mempublikasikan hasil kepada user.

Metrik opsional:

- Views.
- Reach.
- Likes.
- Comments.
- Shares.
- Saves.

Screenshot saja sudah cukup apabila admin tidak ingin mengisi angka.

Satu publication dapat memiliki beberapa insight report, misalnya H+1, H+3, atau H+7.

Setiap report dapat memiliki beberapa screenshot.

Admin dapat mengatur per paket:

- Apakah insight termasuk benefit.
- Deadline insight.
- Maksimum screenshot.
- Reminder.
- Apakah metrik angka diperlukan.
- Jadwal laporan tambahan jika diperlukan.

Contoh default deadline 48 jam setelah posting aktual dan maksimal lima screenshot. Semua dapat diubah.

### Insight Center admin

Tampilkan:

- Insight belum diupload.
- Insight tersedia.
- Insight mendekati deadline.
- Insight terlambat.
- Nama event.
- Paket.
- Tanggal publikasi.
- Link Instagram.
- PIC.

Filter berdasarkan paket, tanggal publikasi, status insight, deadline, event, dan PIC.

### Insight customer portal

User dapat:

- Melihat screenshot.
- Zoom gambar.
- Download screenshot original.
- Melihat tanggal pengambilan.
- Melihat metrik jika tersedia.
- Membuka posting Instagram terkait.

Insight diinput manual oleh admin. Jangan menggunakan OCR atau Graph API sebagai persyaratan MVP.

## 22. Invoice otomatis

Setiap order berbayar memiliki invoice otomatis.

Invoice dapat dibuat sebagai unpaid ketika order dibuat dan diperbarui menjadi paid setelah pembayaran terverifikasi.

Invoice harus dapat didownload oleh user dan admin.

Sediakan:

- PDF download.
- Preview.
- Resend melalui email.
- Riwayat invoice.
- Snapshot invoice.
- Nomor unik.
- Multi-page invoice apabila item banyak.

Contoh format nomor:

`INV/ILB/YYYY/MM/NNNNNN`

Contoh kode order:

`ILB-YYYY-NNNNNN`

Gunakan mekanisme sequence yang aman terhadap concurrency.

### Desain invoice — LOCKED

Invoice harus terlihat seperti dokumen bisnis profesional, bukan dashboard atau kartu UI.

- Kertas A4.
- Background putih.
- Aksen navy tipis.
- Tipografi compact.
- Tabel layanan rapi.
- Tidak ada gradient.
- Tidak ada card dekoratif.
- Tidak ada badge besar.
- Tidak ada watermark besar.
- Tidak ada judul invoice berukuran berlebihan.
- Teks dapat diseleksi.
- Nyaman dicetak.
- Nyaman dibagikan melalui WhatsApp.
- Page number apabila multi-page.

Ukuran font:

| Elemen | Ukuran |
|---|---|
| Judul INVOICE | 16–18 pt |
| Nama brand | 14–16 pt |
| Nama penerima | Sekitar 11 pt |
| Body | 10 pt |
| Tabel | 9–10 pt |
| Total | 12–13 pt |
| Informasi tambahan | 9 pt |
| Catatan sistem | 7–8 pt |

Catatan kecil di footer:

“Dokumen ini diterbitkan secara elektronik oleh sistem ILB Media.”

Jangan menjadikan catatan sistem sebagai elemen dominan.

### Isi invoice

- Logo.
- Identitas penerbit.
- Website.
- Instagram.
- Kontak.
- Nomor invoice.
- Nomor pesanan.
- Tanggal terbit.
- Tanggal pembayaran.
- Identitas penerima.
- Deskripsi layanan.
- Quantity.
- Harga satuan.
- Jumlah.
- Subtotal.
- Diskon voucher.
- Dasar perhitungan pajak.
- Pajak.
- Total.
- Jumlah dibayar.
- Sisa tagihan.
- Metode pembayaran.
- Referensi pembayaran jika relevan.
- Status.
- Catatan.
- Tanda tangan atau stempel opsional.

Sembunyikan baris voucher, pajak, atau biaya tambahan apabila tidak berlaku.

### Invoice Settings

Admin dapat mengatur:

- Logo.
- Nama penerbit.
- Nama legal usaha.
- Alamat.
- Email.
- WhatsApp.
- Website.
- Instagram.
- NPWP opsional.
- Prefix.
- Format nomor.
- Warna aksen.
- Judul.
- Tanda tangan.
- Stempel.
- Catatan.
- Footer.
- Informasi pembayaran.
- Preview template.

Simpan snapshot identitas penerbit dan rincian transaksi agar invoice lama tidak berubah ketika pengaturan diperbarui.

Untuk Free dan Kolaborasi, dapat disediakan bukti pengajuan atau invoice Rp0 apabila diaktifkan.

## 23. Contact dan customer support

Sediakan kontak admin pada:

- Landing page.
- Footer.
- Checkout.
- Halaman pembayaran.
- Cek Pesanan.
- Customer Portal.
- Halaman panduan.

Admin dapat mengatur:

- Nama kontak.
- WhatsApp.
- Email.
- Instagram.
- Jam operasional.
- Template pesan.
- Status aktif.
- PIC per paket jika diperlukan.

Gunakan WhatsApp click-to-chat.

Contoh template:

“Halo Admin ILB Media, saya ingin menanyakan pesanan {order_code} untuk event {event_name}.”

Gunakan URL encoding yang benar.

Jangan mengirim pesan WhatsApp otomatis tanpa API resmi dan konfigurasi yang diperlukan.

## 24. Notifications

Gunakan Laravel Mail dan queue.

Notifikasi pelanggan:

- Pesanan dibuat.
- Instruksi pembayaran.
- Pembayaran berhasil.
- Invoice tersedia.
- Magic link.
- Pengajuan Free diterima.
- Pengajuan Kolaborasi diterima.
- Verifikasi disetujui.
- Verifikasi ditolak.
- Materi diterima.
- Materi perlu revisi.
- Materi disetujui.
- Jadwal dikonfirmasi.
- Jadwal diubah.
- Posting berhasil.
- Insight tersedia.
- Pesanan selesai.

Notifikasi admin:

- Pesanan baru.
- Pembayaran berhasil.
- Verifikasi baru.
- Materi baru.
- Reminder posting.
- Posting terlambat.
- Reminder insight.
- Insight terlambat.
- Queue failure yang relevan.

Sediakan template email branded ILB Media.

Admin dapat mengatur template dan aktivasi notifikasi.

Simpan notification logs dan status pengiriman.

Gunakan retry yang aman dan hindari notifikasi duplikat.

Untuk development gunakan Mailpit atau mail log.

## 25. Help Center dan panduan pengguna

Sediakan halaman publik:

`/panduan`

Halaman dapat diakses tanpa login.

Desain sederhana dengan:

- Judul “Ada yang bisa dibantu?”
- Search.
- Kategori.
- Artikel singkat.
- Langkah bernomor.
- Screenshot aplikasi.
- Artikel terkait.
- Hubungi admin.

Panduan minimal:

1. Cara memilih paket.
2. Cara memesan tanpa akun.
3. Cara membeli beberapa paket.
4. Cara melakukan pembayaran.
5. Cara menggunakan voucher.
6. Cara cek pesanan.
7. Cara mendapatkan link akses.
8. Cara upload poster.
9. Cara menulis caption.
10. Cara request jadwal.
11. Cara memperbaiki materi.
12. Cara mengajukan paket Free.
13. Cara mengajukan Kolaborasi Evenverse.
14. Cara download invoice.
15. Cara melihat link posting.
16. Cara melihat insight.
17. Cara menghubungi admin.
18. Solusi masalah umum.

Admin dapat mengelola:

- Judul.
- Slug.
- Kategori.
- Isi artikel.
- Screenshot.
- Video opsional.
- Urutan.
- Artikel terkait.
- Draft.
- Published status.

Gunakan screenshot dari aplikasi yang benar-benar dibuat, bukan mockup yang berbeda dari implementasi.

Sediakan bantuan kontekstual pada halaman checkout, upload materi, dan jadwal.

## 26. Panduan Admin

Sediakan menu Panduan Admin di dashboard.

Panduan mencakup:

- Mengelola pesanan.
- Memverifikasi Free.
- Memverifikasi Kolaborasi.
- Review materi.
- Meminta revisi.
- Mengatur jadwal.
- Menggunakan Posting Center.
- Copy caption.
- Download poster.
- Input link Instagram.
- Mengelola insight.
- Membuat paket.
- Membuat voucher.
- Mengatur pajak.
- Mengatur invoice.
- Melihat laporan.
- Mengelola kontak.
- Mengelola landing page.
- Menambah admin.
- Mengelola role.
- Backup dan pemeliharaan dasar.

Panduan admin harus mudah dipahami staf nonteknis.

## 27. Laporan

Sediakan laporan operasional dan keuangan.

### Operasional

- Jumlah order.
- Jumlah order item.
- Jumlah publikasi.
- Publikasi selesai.
- Publikasi tertunda.
- Publikasi terlambat.
- Insight selesai.
- Insight terlambat.
- Distribusi paket.
- Performa operasional berdasarkan PIC.

### Keuangan

- Penjualan bruto.
- Diskon voucher.
- Pendapatan sebelum pajak.
- Pajak dipungut.
- Total pembayaran.
- Refund.
- Biaya payment gateway berdasarkan data aktual.
- Dana settlement jika tersedia.
- Pendapatan setelah diskon, pajak, dan biaya gateway.

Jangan menganggap dana settlement sama dengan pendapatan.

Jangan menyebut pendapatan setelah gateway sebagai laba bersih apabila biaya operasional belum diperhitungkan.

Filter:

- Periode.
- Paket.
- Voucher.
- Metode pembayaran.
- Status transaksi.
- Jenis paket.
- PIC jika relevan.

Sediakan export Excel atau CSV.

## 28. Admin authentication dan role

Tidak ada akun admin bawaan dengan password tetap.

Super Admin pertama dibuat melalui installation wizard atau command:

`php artisan ilb:admin:create`

Input:

- Nama.
- Email.
- Password.
- Konfirmasi password.

Password harus disembunyikan saat input terminal.

Login admin melalui:

`/admin/login`

Admin dapat:

- Login.
- Logout.
- Reset password.
- Mengubah profil.
- Mengubah password.
- Mengaktifkan 2FA.
- Melihat session aktif.
- Logout dari seluruh perangkat.
- Mengelola admin lain sesuai permission.

Role awal:

### Super Admin

Akses seluruh modul.

### Operasional

- Pesanan.
- Verifikasi.
- Review materi.
- Posting Center.
- Kalender.
- Insight Center.
- Kontak pelanggan.

### Finance

- Transaksi.
- Voucher.
- Invoice.
- Pajak.
- Laporan keuangan.

Role dapat dikonfigurasi secara granular.

Gunakan package permission yang stabil dan kompatibel atau implementasi Laravel yang aman.

Gunakan Policies dan authorization backend, bukan hanya menyembunyikan menu.

Sediakan:

- Rate limiting login.
- Password hashing.
- 2FA.
- Reset password via email.
- Command reset password melalui terminal jika SMTP bermasalah.
- Disable admin account.
- Audit log.
- Perlindungan Super Admin terakhir.

Tidak ada registrasi admin secara publik.

## 29. Database architecture

Database menggunakan MySQL dengan nama `ilbmedia`.

Gunakan Laravel Migration dan Seeder.

Tidak perlu import SQL untuk instalasi baru.

Gunakan foreign key, unique constraint, index, transaction, dan locking sesuai kebutuhan.

Struktur tabel minimal:

### Identity

- users
- customers
- roles
- permissions
- role permission pivot tables
- password_reset_tokens
- sessions jika menggunakan database session

### Packages

- packages
- package_benefits
- package_requirements

### Orders

- orders
- order_items
- events
- order_access_tokens
- order_status_histories

### Payments

- payments
- payment_attempts
- refunds
- webhook_logs

### Verification

- verifications
- verification_histories

### Materials

- submissions
- submission_files
- submission_revisions

### Publication

- publications
- publication_status_histories
- publication_insights
- publication_insight_files

### Vouchers

- vouchers
- voucher_packages
- voucher_usages

### Taxes

- tax_settings
- tax_rates
- package_tax_rates
- order_item_taxes
- tax_adjustments

### Invoice

- invoices
- invoice_items
- invoice_settings
- invoice_sequences

### CMS dan settings

- settings
- contact_settings
- landing_sections
- showcases
- faqs
- help_categories
- help_articles
- notification_templates
- notification_logs
- activity_logs

### Infrastructure

- jobs jika diperlukan
- failed_jobs
- job_batches
- cache tables jika diperlukan

Nama dan normalisasi tabel dapat disesuaikan apabila ada pendekatan yang lebih baik, tetapi seluruh requirement dan histori harus tetap terpenuhi. Dokumentasikan keputusan tersebut.

### Relasi utama

- Customer memiliki banyak orders.
- Order memiliki banyak order items.
- Order memiliki payment attempts.
- Order memiliki invoice.
- Order item memiliki snapshot paket.
- Order item memiliki event.
- Order item memiliki submission.
- Submission memiliki banyak submission files.
- Order item memiliki banyak publications.
- Publication memiliki banyak insight reports.
- Insight report memiliki banyak insight files.
- Order item memiliki alokasi voucher dan pajak.

### Order item fields minimal

- id
- order_id
- package_id
- event_id
- package_name_snapshot
- package_type_snapshot
- unit_price
- discount_amount
- taxable_amount
- tax_amount
- total_amount
- max_posters_snapshot
- publication_count_snapshot
- allow_schedule_request_snapshot
- includes_insight_snapshot
- insight_due_hours_snapshot
- benefit_snapshot
- requirement_snapshot
- status
- timestamps

Setiap unit paket dapat direpresentasikan sebagai satu order item independen. Invoice boleh mengelompokkan unit identik untuk tampilan quantity.

### Publication fields minimal

- id
- order_item_id
- sequence
- requested_at
- scheduled_at
- published_at
- status
- instagram_url
- assigned_to
- published_by
- admin_notes
- timestamps

Unique constraint:

`order_item_id + sequence`

Index minimal pada status, scheduled_at, published_at, assigned_to, order_item_id, package reference, dan field yang digunakan filter.

### Data integrity

- Harga dihitung backend.
- Simpan nilai uang secara presisi.
- Gunakan transaction untuk proses kritis.
- Hindari race condition.
- Hindari N+1 queries.
- Gunakan eager loading.
- Gunakan server-side pagination.
- Snapshot data transaksi.
- Jangan menghapus histori pembayaran.
- Gunakan soft delete apabila relevan.
- Lindungi data finansial dari perubahan tanpa audit.

Buat ERD dan dokumentasi field, relasi, index, serta constraint.

## 30. Backend architecture

Gunakan Laravel architecture yang terstruktur dan maintainable.

Gunakan seperlunya:

- Models.
- Controllers.
- Form Requests.
- Policies.
- Services.
- Actions.
- Enums.
- DTO.
- Jobs.
- Events.
- Listeners.
- Notifications.
- Console Commands.
- Middleware.

Pisahkan business logic dari controller, Blade, dan Filament resource.

Buat service khusus untuk:

- Checkout.
- Price calculation.
- Voucher validation.
- Voucher reservation.
- Tax calculation.
- Payment integration.
- Webhook processing.
- Order workflow.
- Material submission.
- Publication scheduling.
- Insight workflow.
- Invoice generation.
- Magic link.
- Notifications.
- Reporting.

Jangan melakukan overengineering tanpa kebutuhan.

Gunakan reusable components dan single source of truth untuk perhitungan harga.

Frontend, invoice, dan Xendit harus menggunakan hasil perhitungan backend yang sama.

## 31. Routes

Rute publik yang direncanakan:

- `/`
- `/packages`
- `/packages/{slug}`
- `/cart`
- `/checkout`
- `/track`
- `/contact`
- `/panduan`
- `/panduan/{slug}`
- `/terms`
- `/privacy`

Customer portal:

- `/orders/{code}`
- `/orders/{code}/materials`
- `/orders/{code}/invoice`
- `/orders/{code}/publications`
- `/orders/{code}/insights`

Seluruh route detail pesanan harus dilindungi mekanisme akses yang aman.

Admin:

- `/admin`
- `/admin/login`
- `/admin/posting-center`
- `/admin/insight-center`
- `/admin/invoices`

Tambahkan route webhook sesuai kebutuhan.

Gunakan named routes dan dokumentasikan route penting.

## 32. File storage

Gunakan private local storage sebagai default dan dukungan S3-compatible storage jika diperlukan.

- Poster original private.
- Screenshot insight private.
- Invoice private.
- Thumbnail teroptimasi.
- Public showcase terpisah.
- Download melalui authorized controller atau temporary signed URL.
- Jangan mengekspos seluruh folder upload melalui public symlink.
- Validasi ownership.
- Validasi MIME.
- Cegah path traversal.
- Gunakan nama file yang aman.
- Bersihkan temporary files.
- Backup file penting.
- Sediakan ZIP download poster.

## 33. Security

Implementasikan:

- CSRF protection.
- XSS protection.
- SQL injection prevention.
- Input validation.
- Authorization policies.
- Rate limiting.
- Secure session.
- Password hashing.
- 2FA admin.
- Secure magic link.
- Webhook verification.
- Private file storage.
- Secure upload.
- Audit logs.
- Secret management.
- HTTPS production.
- Secure cookies.
- Protection terhadap IDOR.
- Protection terhadap mass assignment.
- Protection terhadap open redirect.
- Protection terhadap SSRF jika mengambil data URL eksternal.
- Sanitasi rich text CMS.
- Content Security Policy yang kompatibel jika memungkinkan.
- Security headers.
- Database transaction dan locking untuk operasi kritis.

Jangan menyimpan secret dalam source code.

Jangan commit `.env` asli.

Jangan menampilkan API key, password, atau token sensitif pada log dan admin panel tanpa masking.

Jangan menggunakan data pelanggan asli untuk testing.

## 34. Performance

Gunakan:

- Cache paket aktif.
- Cache pengaturan.
- Cache landing page yang sesuai.
- Redis production.
- Queue email.
- Queue invoice generation jika diperlukan.
- Queue thumbnail.
- Queue reminder.
- Server-side pagination.
- Eager loading.
- Database indexing.
- Lazy loading image.
- Responsive image.
- WebP thumbnail.
- Asset bundling dan minification.
- OPcache.
- JavaScript ringan.
- Font loading yang efisien.

Target Core Web Vitals:

- LCP maksimal 2,5 detik.
- INP maksimal 200 ms.
- CLS maksimal 0,1.

Target Lighthouse Accessibility minimal 95.

Target tersebut harus diukur dan dilaporkan apabila tooling tersedia. Jangan mengarang hasil benchmark.

## 35. Docker Server Side Up

Gunakan Docker berbasis Server Side Up PHP.

Referensi resmi:

https://serversideup.net/open-source/docker-php/docs

Base image yang direncanakan:

`serversideup/php:8.4-fpm-nginx`

Periksa tag image yang benar dan kompatibel. Pin versi atau digest yang telah diuji.

### Services

- app: Laravel + PHP-FPM + NGINX.
- queue: Laravel Horizon atau queue worker yang sesuai.
- scheduler: Laravel Scheduler.
- mysql: MySQL 8.4.
- redis: cache, session, queue, locking.
- proxy: reverse proxy dan HTTPS untuk production jika diperlukan.
- backup: backup terjadwal.
- mailpit: development only.

Queue dan scheduler menggunakan image aplikasi yang sama dengan command atau service configuration yang sesuai dokumentasi resmi Server Side Up.

### Docker requirements

- Multi-stage build.
- Composer install saat build.
- Frontend assets build saat build.
- Tidak membutuhkan Node.js runtime di production.
- Non-root application container.
- OPcache.
- Health checks.
- Persistent volumes.
- Private network.
- MySQL dan Redis tidak diekspos ke internet.
- Environment variables.
- Secret management.
- Graceful shutdown.
- Log rotation.
- Backup.
- Restore.
- Deployment.
- Rollback.
- Controlled migration.
- Development dan production configuration.

Jangan menggunakan Dockerfile atau Compose yang hanya bersifat contoh tetapi tidak dapat dijalankan.

## 36. Instalasi localhost tanpa Docker

Aplikasi harus dapat dijalankan melalui Laragon atau environment PHP biasa.

Dokumentasikan kebutuhan PHP extension.

Contoh instalasi:

1. Extract ZIP.
2. Copy `.env.example` menjadi `.env`.
3. Jalankan `composer install`.
4. Jalankan `npm ci`.
5. Jalankan `npm run build` atau `npm run dev`.
6. Buat database kosong bernama `ilbmedia`.
7. Konfigurasi database.
8. Jalankan `php artisan key:generate`.
9. Jalankan `php artisan optimize:clear`.
10. Jalankan `php artisan migrate --seed`.
11. Jalankan `php artisan ilb:admin:create`.
12. Jalankan `php artisan serve`.
13. Jalankan queue dan scheduler jika konfigurasi membutuhkannya.

Tidak perlu import SQL.

Sediakan konfigurasi development yang dapat berjalan tanpa Redis menggunakan file session, file cache, dan sync atau database queue yang sesuai.

Jangan mengubah production architecture hanya untuk mempermudah development.

## 37. Environment configuration

Sediakan `.env.example` yang mengikuti standar Laravel terbaru dan benar-benar dibaca oleh file config aplikasi.

Sediakan `.env.production.example`.

Contoh konfigurasi localhost:

```dotenv
APP_NAME="ILB Media"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
APP_TIMEZONE=Asia/Jakarta

APP_LOCALE=id
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=id_ID

APP_MAINTENANCE_DRIVER=file
BCRYPT_ROUNDS=12

LOG_CHANNEL=stack
LOG_STACK=single
LOG_LEVEL=debug

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ilbmedia
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=file
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null
SESSION_SECURE_COOKIE=false

BROADCAST_CONNECTION=log
FILESYSTEM_DISK=local
QUEUE_CONNECTION=sync
CACHE_STORE=file

REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

MAIL_MAILER=log
MAIL_SCHEME=null
MAIL_HOST=127.0.0.1
MAIL_PORT=2525
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_FROM_ADDRESS=admin@ilbmedia.web.id
MAIL_FROM_NAME="${APP_NAME}"

AWS_ACCESS_KEY_ID=
AWS_SECRET_ACCESS_KEY=
AWS_DEFAULT_REGION=ap-southeast-1
AWS_BUCKET=
AWS_USE_PATH_STYLE_ENDPOINT=false

VITE_APP_NAME="${APP_NAME}"

XENDIT_KEY=
XENDIT_TOKEN=
```

Nama variabel Xendit dapat diperjelas apabila diperlukan, tetapi harus konsisten antara `.env`, config, dokumentasi, dan source code.

Untuk Docker production:

- APP_ENV=production.
- APP_DEBUG=false.
- APP_URL=https://ilbmedia.web.id.
- DB_HOST=mysql.
- DB_DATABASE=ilbmedia.
- DB_USERNAME=ilb.
- DB_PASSWORD menggunakan secret kuat.
- MYSQL_ROOT_PASSWORD menggunakan secret kuat.
- REDIS_HOST=redis.
- SESSION_DRIVER=redis.
- CACHE_STORE=redis.
- QUEUE_CONNECTION=redis.
- SESSION_SECURE_COOKIE=true.
- SMTP production.

Pastikan `APP_TIMEZONE` benar-benar dihubungkan melalui config apabila digunakan.

Jangan hanya menambahkan environment variable yang tidak pernah dibaca aplikasi.

## 38. Setup script

Sediakan installation wizard:

`bash scripts/setup.sh`

Script melakukan:

1. Memeriksa Docker dan Docker Compose.
2. Memeriksa environment.
3. Membuat `.env` jika belum ada.
4. Membuat secret database jika diperlukan.
5. Membuat application key dengan aman.
6. Build image.
7. Start services.
8. Menunggu database dan Redis siap.
9. Menjalankan migration.
10. Menjalankan production seeder.
11. Menyiapkan storage.
12. Membuat Super Admin secara interaktif.
13. Memeriksa queue.
14. Memeriksa scheduler.
15. Menjalankan health check.
16. Menampilkan URL aplikasi.

Script harus aman dijalankan ulang.

Jangan menghapus database, menimpa konfigurasi, atau mengganti APP_KEY yang sudah digunakan.

Jangan menggunakan `migrate:fresh` di production.

Sediakan script:

- setup.sh
- deploy.sh
- update.sh
- backup.sh
- restore.sh
- rollback.sh
- healthcheck.sh
- reset-dev.sh

Script reset hanya untuk development dan memiliki perlindungan agar tidak dijalankan pada production.

Backup mencakup database dan private storage.

Rollback harus mempertimbangkan kompatibilitas migration dan data, bukan sekadar mengganti image.

## 39. Migration dan Seeder

Production seeder menyediakan:

- Enam paket awal.
- Role.
- Permission.
- Branding ILB Media.
- Konfigurasi warna navy.
- Template invoice.
- Template email.
- Pengaturan jadwal.
- Pengaturan pajak nonaktif.
- Konfigurasi voucher tanpa voucher aktif.
- FAQ.
- Panduan pengguna.
- Panduan admin.
- Konfigurasi landing page.
- Pengaturan kontak yang siap dilengkapi.

Jangan membuat transaksi dummy di production.

Sediakan DemoSeeder terpisah untuk development.

Seeder harus idempotent dan tidak menimpa pengaturan bisnis yang sudah diubah admin.

Jangan membuat akun admin dengan password default.

## 40. Initial setup checklist

Dashboard admin menampilkan onboarding checklist:

- Upload logo.
- Lengkapi branding.
- Atur enam paket.
- Atur harga.
- Atur benefit.
- Atur kuota poster.
- Atur jumlah posting.
- Konfigurasi Xendit.
- Konfigurasi SMTP.
- Atur WhatsApp.
- Lengkapi identitas invoice.
- Atur pajak jika diperlukan.
- Atur jam posting.
- Atur kapasitas posting.
- Sesuaikan landing page.
- Uji pembayaran.
- Aktifkan paket.

Checklist harus berdasarkan kondisi konfigurasi sebenarnya jika memungkinkan.

## 41. Struktur repository

Sediakan minimal:

```text
ilbmedia/
├── app/
├── bootstrap/
├── config/
├── database/
│   ├── factories/
│   ├── migrations/
│   └── seeders/
├── resources/
│   ├── css/
│   ├── js/
│   └── views/
├── routes/
├── public/
├── storage/
├── tests/
├── docker/
├── scripts/
├── docs/
│   ├── architecture/
│   ├── features/
│   ├── deployment/
│   ├── admin/
│   └── user/
├── .github/
│   └── workflows/
├── Dockerfile
├── compose.yaml
├── compose.dev.yaml
├── compose.prod.yaml
├── .dockerignore
├── .env.example
├── .env.production.example
├── .gitignore
├── artisan
├── composer.json
├── composer.lock
├── package.json
├── package-lock.json
├── vite.config.js
├── README.md
├── CHANGELOG.md
└── SECURITY.md
```

Sertakan seluruh file Laravel yang dibutuhkan.

Jangan hanya memberikan file tambahan yang harus ditempelkan secara manual ke project Laravel kosong.

Jangan menyertakan `.env` dengan secret, database pelanggan, atau file yang tidak diperlukan.

## 42. Dokumentasi lengkap

Dokumentasi utama menggunakan Markdown.

### Dokumentasi perancangan

- PRD.md
- DESIGN_SYSTEM.md
- UI_UX_GUIDELINES.md
- ARCHITECTURE.md
- DATABASE_SCHEMA.md
- BUSINESS_RULES.md
- USER_FLOW.md
- IMPLEMENTATION_PLAN.md

### Dokumentasi developer

- INSTALLATION.md
- DEVELOPMENT.md
- ENVIRONMENT.md
- API.md
- XENDIT_V3.md
- WEBHOOKS.md
- TESTING.md
- SECURITY.md
- DEPENDENCIES.md

### Dokumentasi server

- DOCKER.md
- DEPLOYMENT.md
- DOMAIN_SSL.md
- BACKUP_RESTORE.md
- MONITORING.md
- MAINTENANCE.md
- ROLLBACK.md
- TROUBLESHOOTING.md

### Dokumentasi setiap fitur

Sediakan folder `docs/features/` dengan file:

- packages.md
- checkout.md
- payments.md
- vouchers.md
- taxes.md
- verification.md
- materials.md
- scheduling.md
- posting-center.md
- insights.md
- invoices.md
- customer-portal.md
- notifications.md
- reports.md
- landing-page.md
- help-center.md
- contacts.md
- roles-permissions.md
- activity-logs.md

Setiap dokumentasi fitur menjelaskan:

- Tujuan.
- User flow.
- Admin flow.
- Business rules.
- Hak akses.
- Struktur data.
- Validasi.
- Edge cases.
- Konfigurasi.
- Pengujian.
- Troubleshooting.

Dokumentasi harus sesuai implementasi aktual.

Sertakan dokumentasi resmi Xendit dan Server Side Up yang digunakan, termasuk URL referensi dan tanggal pemeriksaan.

## 43. Testing

Sediakan automated tests yang benar-benar menguji business logic.

### Checkout dan finance

- Guest checkout.
- Multi-package.
- Quantity.
- Snapshot paket.
- Voucher persentase.
- Voucher nominal.
- Voucher expired.
- Voucher habis.
- Voucher personal.
- Voucher 100%.
- Voucher concurrency.
- Tax inclusive.
- Tax exclusive.
- Tax per package.
- Discount allocation.
- Rounding.
- Total konsisten.
- Payment retry.
- Payment expiry.
- Refund.
- Invoice multi-item.

### Xendit

- Request payload sesuai dokumentasi.
- Webhook valid.
- Webhook invalid.
- Duplicate webhook.
- Out-of-order webhook.
- Amount mismatch.
- Currency mismatch.
- Reference mismatch.
- Late payment.
- Payment failure.
- Idempotency.
- Reconciliation.

### Publication

- Free verification.
- Collaboration verification.
- Upload sebelum pembayaran ditolak.
- Upload sebelum approval ditolak.
- Validasi jumlah poster.
- Validasi ukuran file.
- Request jadwal sesuai kuota.
- Multi-item schedule.
- Jadwal lampau ditolak.
- Review materi.
- Revisi.
- Reschedule.
- Konfirmasi jadwal.
- Copy caption.
- Authorized poster download.
- Input permalink.
- Insight per publication.
- Penyelesaian order item.
- Penyelesaian order keseluruhan.

### Security

- Admin authorization.
- Role permission.
- Magic link expiration.
- Magic link revocation.
- IDOR prevention.
- Rate limiting.
- Private file access.
- Secure upload.
- Customer isolation.

### Infrastructure

- Composer install.
- Frontend build.
- Migration.
- Seeder.
- Docker build.
- Docker startup.
- Health check.
- Queue.
- Scheduler.
- Backup.
- Restore.

### Browser dan mobile

- Landing page.
- Keranjang.
- Checkout.
- Customer portal.
- Upload.
- Datepicker.
- Timepicker.
- Download PDF.
- Download poster.
- Copy caption.
- Admin filters.
- Kalender.
- Insight upload.
- Help Center.
- Layout 320 px.
- Layout mobile umum.
- Layout tablet.
- Layout desktop.

Jalankan test dan sertakan hasil aktual.

Jangan menandai test passed apabila tidak dijalankan.

## 44. Deployment website existing

Website ilbmedia.web.id saat ini merupakan static landing page.

Sediakan panduan migrasi:

1. Backup website lama.
2. Backup aset.
3. Identifikasi URL lama.
4. Setup staging.
5. Konfigurasi Docker.
6. Konfigurasi database.
7. Konfigurasi domain.
8. Konfigurasi HTTPS.
9. Konfigurasi SMTP.
10. Konfigurasi Xendit test mode.
11. Uji transaksi.
12. Uji mobile.
13. Jalankan migration.
14. Setup Super Admin.
15. Konfigurasi paket.
16. Migrasi aset brand.
17. Redirect URL lama jika diperlukan.
18. Go live.
19. Monitoring.
20. Rollback plan.

Jangan mengasumsikan spesifikasi hosting lama. Dokumentasikan minimum server requirements berdasarkan arsitektur yang dibuat.

## 45. SEO dan aksesibilitas

- Semantic HTML.
- Meta title.
- Meta description.
- Open Graph.
- Canonical URL.
- Sitemap.
- Robots.txt.
- Structured data yang relevan dan benar.
- Alt text.
- Label form.
- Focus state.
- Keyboard navigation.
- Kontras warna.
- Error message yang dapat diakses.
- Noindex untuk admin, customer portal, dan halaman privat.

Jangan memasukkan data order privat ke sitemap atau search engine.

## 46. Definition of Done

Project hanya dianggap lengkap apabila:

- Seluruh fitur telah diimplementasikan.
- Desain sesuai design system.
- Landing page modern dan profesional.
- Tidak ada AI slop.
- Tidak ada halaman placeholder.
- Tidak ada tombol tanpa fungsi.
- Seluruh fitur terhubung ke database.
- Seluruh business rules divalidasi backend.
- Multi-package berjalan benar.
- Jadwal mengikuti kuota setiap item.
- Voucher berjalan benar.
- Pajak berjalan benar.
- Invoice profesional.
- Xendit mengikuti dokumentasi resmi.
- Customer portal aman.
- Admin panel menggunakan Filament.
- Posting Center lengkap.
- Insight Center lengkap.
- Help Center lengkap.
- Seluruh halaman mobile-friendly.
- Composer install berhasil.
- Frontend build berhasil.
- Migration berhasil.
- Seeder berhasil.
- Docker berhasil dibangun dan dijalankan jika environment mendukung.
- Automated tests dijalankan.
- Dokumentasi lengkap.
- Setup script tersedia.
- Backup dan restore tersedia.
- Tidak ada secret yang bocor.

Apabila terdapat requirement yang belum terpenuhi, nyatakan secara eksplisit dan jangan mengklaim production-ready.

## 47. Tahapan implementasi

Kerjakan secara terstruktur:

### Phase 1 — Foundation

- Validasi dependency.
- Architecture.
- Database.
- Laravel foundation.
- Filament.
- Authentication.
- Role dan permission.
- Docker.
- Design system.

### Phase 2 — Commerce

- Packages.
- Cart.
- Guest checkout.
- Multi-package.
- Voucher.
- Tax.
- Xendit.
- Invoice.

### Phase 3 — Publication workflow

- Verification.
- Materials.
- Review.
- Revision.
- Scheduling.
- Posting Center.
- Calendar.
- Insight Center.

### Phase 4 — Customer experience

- Landing page.
- Customer portal.
- Tracking.
- Magic link.
- Notifications.
- Contact.
- Help Center.

### Phase 5 — Business management

- Dashboard.
- Reports.
- CMS.
- Settings.
- Admin guide.
- Audit logs.

### Phase 6 — Quality assurance

- Automated testing.
- Browser testing.
- Mobile testing.
- Security review.
- Performance review.
- Docker verification.
- Backup restore testing.
- Documentation.

### Phase 7 — Final delivery

- Audit seluruh requirement.
- Perbaiki masalah yang ditemukan.
- Buat ZIP.
- Sertakan README.
- Sertakan installation guide.
- Sertakan test report.
- Sertakan known limitations apabila ada.

Jangan berhenti hanya setelah membuat struktur folder atau rancangan. Lanjutkan implementasi nyata sesuai kemampuan environment.

## 48. Final deliverables

Hasil akhir:

`ilbmedia.zip`

Berisi:

- Full source code Laravel.
- Frontend Blade dan Tailwind.
- Filament Admin Panel.
- Database migrations.
- Seeders.
- Factories.
- Xendit integration.
- Invoice generator.
- Docker Server Side Up.
- Docker Compose.
- Setup script.
- Deployment script.
- Backup script.
- Restore script.
- Automated tests.
- Dokumentasi lengkap.
- Panduan pengguna.
- Panduan admin.
- Environment examples.
- Dependency lock files.
- Test report.
- Requirement coverage report.

Sediakan instruksi singkat:

### Docker

`bash scripts/setup.sh`

### Localhost

- Composer install.
- NPM install menggunakan lockfile.
- Frontend build.
- Buat database `ilbmedia`.
- Konfigurasi `.env`.
- Generate key.
- Migration dan seeder.
- Buat Super Admin.
- Jalankan aplikasi.

Target pengalaman instalasi:

Download → Extract → Konfigurasi → Setup → Jalankan.

Tidak perlu import SQL untuk instalasi baru.

## 49. Instruksi penting sebelum menyerahkan hasil

Jangan memberikan ZIP prototype atau implementasi dasar yang jauh dari spesifikasi.

Jangan mengganti Filament dengan admin HTML sederhana.

Jangan mengganti Tailwind dengan CSS seadanya.

Jangan mengurangi fitur hanya agar ZIP cepat selesai.

Jangan mengarang hasil pengujian.

Jangan mengarang integrasi Xendit.

Jangan membuat data dummy terlihat seperti data aktual.

Jangan menggunakan desain generik yang berbeda dari design system.

Jangan meminta saya mengulangi requirement yang sudah tercantum.

Gunakan asumsi yang wajar untuk detail bisnis yang belum tersedia, jadikan konfigurasi admin, dan dokumentasikan asumsi tersebut.

Jika terdapat blocker seperti tidak tersedianya Composer, Docker, Node.js, akses dependency, kredensial Xendit, atau browser testing, laporkan secara transparan.

Jangan menyatakan aplikasi siap production sebelum pengujian yang diperlukan berhasil.

Prioritaskan kualitas implementasi, keamanan, konsistensi desain, kelengkapan fitur, dan kemudahan instalasi.

Mulai implementasi aplikasi ILB Media berdasarkan spesifikasi ini. Hasil yang saya inginkan adalah aplikasi nyata yang lengkap dan dapat didownload, bukan penjelasan rancangan tambahan.


