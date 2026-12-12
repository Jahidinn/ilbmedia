# Sistem desain ILB Media

| Elemen | Nilai |
|---|---|
| Primary dan hover | `#263D63` dan `#1D3152` |
| Latar dan permukaan | `#F3F7FC` dan `#FFFFFF` |
| Teks utama dan sekunder | `#172A46` dan `#52627C` |
| Garis dan permukaan sekunder | `#DFE8F4` dan `#EDF3FB` |
| Aksen biru | `#518BD7` dan `#A7C7EE` |
| Heading dan antarmuka | Manrope Variable dan Inter Variable |
| Radius kontrol dan kartu/panel | 8 px dan 12 px |
| Ikon publik | Lucide, 18 px sebagai ukuran baku, stroke 1,5 |
| Invoice | DejaVu Sans, A4, aksen navy |

## Arah desain 0.1.5

- ILB Media membantu panitia memublikasikan lomba, beasiswa, dan event di Instagram.
- Karakternya editorial, terarah, dan ringkas, dengan perpaduan navy, biru, dan latar biru pucat.
- Header publik tetap putih; hero dan footer memakai navy; kartu dan panel memakai permukaan putih dengan garis biru lembut.
- Beranda menampilkan headline singkat, poster promosi dekoratif, pilihan paket, langkah pemesanan, dan showcase Instagram.
- Tipografi dan jarak dipadatkan untuk mobile; artwork hero disembunyikan pada layar kecil.
- Jejak tahap publikasi menjadi penanda yang menghubungkan proses di situs publik dan portal.

## Penyesuaian dari versi 0.1.3

| Aspek | Temuan dan perubahan |
|---|---|
| Jarak | Panel teks beranda dan kartu berulang memberi bobot visual yang sama. Komposisi asimetris, jarak 4 px dan kelipatannya, serta pemisah tipis membedakan bagian dan baris proses. |
| Warna | Navy digunakan untuk tindakan utama dan area penekanan. Biru menjadi aksen, latar biru pucat memberi kontras lembut, dan permukaan kartu tetap putih. |
| Ikon | Ikon publik diselaraskan pada satu ketebalan. Ikon di proses menandai tiap tugas. Ukuran kecil pada rel portal menandai penyelesaian. |
| Teks | Headline menyebut jenis event dan kanal publikasi. Label formulir, bantuan, dan panel menjelaskan tindakan atau data yang tersedia. |
| Tipografi | Manrope untuk judul, Inter untuk antarmuka. Bobot judul diperingan dan angka rupiah, jadwal, dan jumlah memakai angka tabular. |
| Susunan | Beranda memberi ruang pada hero ringkas dan showcase Instagram. Checkout, pengajuan, pencarian, dan pelacakan memakai kolom sesuai fungsi. Portal memisahkan materi dari pembayaran dan kontak. Dashboard memisahkan angka utama, agenda dua hari, dan antrean. |
| Detail | Tahap pesanan memakai status backend. Untuk pesanan campuran, tahap ditampilkan per item. Admin melihat jadwal dan PIC asli dari basis data. |
| Visual | Gambar hero yang dipilih admin tetap diprioritaskan. Tanpa gambar kustom, hero menampilkan kartu poster dekoratif bertema lomba dan beasiswa. Showcase terbit tampil pada section Instagram. |
| Gerak | Interaksi memakai transisi warna singkat. Fokus keyboard, target sentuh, dan preferensi reduced motion tetap tersedia. |

Kartu poster hero adalah elemen dekoratif yang dibuat dengan utilitas Tailwind. Gambar hero kustom dari pengaturan admin tetap ditampilkan bila tersedia.

Referensi pekerjaan mencakup [Unslop karya Damir Sokolovsky](https://github.com/heydamir/unslop/blob/main/skills/unslop/SKILL.md) dan [enam dokumen serta lima contoh visualnya](https://github.com/heydamir/unslop/tree/main/skills/unslop/references) pada revisi `620163e`. Konten aplikasi berbahasa Indonesia dengan arah kiri ke kanan.

Di Posting Center, detail poster dan caption tersedia langsung. Aksi lain berada di menu. Kolom permintaan jadwal tersedia pada pemilih kolom.
