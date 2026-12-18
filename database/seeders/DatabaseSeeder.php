<?php

namespace Database\Seeders;

use App\Models\ContentEntry;
use App\Models\Package;
use App\Models\Role;
use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'Super Admin' => [], 'Operasional' => ['operations'], 'Finance' => ['finance'],
        ] as $role => $permissions) {
            Role::firstOrCreate(['name' => $role], ['permissions' => $permissions]);
        }
        foreach ([
            ['Basic', 'paid', 25000, 1, 1], ['Standard', 'paid', 50000, 3, 1],
            ['Advance', 'paid', 100000, 5, 2], ['Premium', 'paid', 150000, 10, 3],
            ['Free', 'free', 0, 1, 1], ['Kolaborasi', 'collaboration', 0, 3, 1],
        ] as $index => [$name,$type,$price,$posters,$count]) {
            Package::firstOrCreate(['seed_key' => 'starter:'.Str::slug($name)], [
                'slug' => Str::slug($name),
                'name' => $name, 'type' => $type, 'price' => $price, 'max_posters' => $posters, 'publication_count' => $count,
                'allow_schedule_request' => $type === 'paid',
                'requires_verification' => $type !== 'paid', 'includes_insight' => false, 'is_active' => false, 'sort_order' => $index + 1,
                'requirements' => match ($type) {
                    'free' => ['Ikuti akun Instagram @info.lomba.beasiswa.'],
                    'collaboration' => ['Publikasikan event di evenverse.id terlebih dahulu.'],
                    default => [],
                },
                'benefits' => [],
            ]);
        }
        $settings = [
            'brand' => ['name' => 'ILB Media', 'footer' => 'Media partner Instagram untuk lomba, beasiswa, dan event.'],
            'landing' => ['headline' => 'Promosikan eventmu di Instagram', 'description' => 'Promosi lomba, beasiswa, dan event dengan proses yang mudah dipantau.', 'cta' => 'Lihat paket & harga', 'sections' => ['packages', 'steps', 'showcase', 'compare', 'faq', 'proof', 'community', 'contact']],
            'contact' => ['instagram' => 'info.lomba.beasiswa', 'active' => true, 'message' => 'Halo Admin ILB Media, saya ingin bertanya tentang publikasi {event_name} {order_code}.'],
            'seo' => ['title' => 'ILB Media Partner', 'description' => 'Layanan media partner Instagram untuk lomba, beasiswa, dan event.'],
            'schedule' => ['opens' => '08:00', 'closes' => '22:00', 'days' => [1, 2, 3, 4, 5, 6, 7], 'holidays' => [], 'lead_hours' => 24, 'interval' => 30, 'capacity' => 15, 'allow_conflicts' => false, 'reminder_minutes' => 30, 'grace_minutes' => 15],
            'tax' => ['mode' => 'off', 'name' => 'Pajak', 'bps' => 0],
            'invoice' => ['name' => 'ILB Media', 'title' => 'INVOICE', 'website' => 'https://ilbmedia.web.id', 'instagram' => '@info.lomba.beasiswa', 'prefix' => 'ILB', 'accent' => '#263D63', 'footer' => 'Dokumen ini diterbitkan secara elektronik oleh sistem ILB Media.'],
        ];
        foreach ($settings as $key => $value) {
            Setting::firstOrCreate(['key' => $key], ['value' => $value]);
        }
        $this->content('faq', 'Pemesanan', [
            'Apakah saya perlu membuat akun?' => 'Tidak. Gunakan nama, email, dan WhatsApp saat memesan. Tautan akses dikirim ke email yang digunakan.',
            'Bisakah memesan lebih dari satu paket?' => 'Bisa. Tambahkan beberapa paket berbayar atau beberapa unit paket yang sama. Tiap unit punya materi dan jadwal sendiri.',
            'Kapan saya bisa mengirim poster?' => 'Setelah pembayaran terverifikasi, atau setelah admin menyetujui pengajuan Free atau Kolaborasi. Buka detail pesanan untuk melanjutkan.',
            'Di mana saya bisa melihat tautan posting?' => 'Buka detail pesanan, pilih item event, lalu lihat bagian Jadwal dan hasil posting.',
        ]);
        $this->content('help', 'Pemesanan', [
            'Cara memilih paket' => "1. Buka bagian Paket publikasi.\n2. Bandingkan jumlah poster, posting, dan benefit.\n3. Tambahkan paket berbayar ke keranjang atau buka formulir pengajuan paket Free dan Kolaborasi.",
            'Cara memesan tanpa akun' => "1. Buka keranjang dan lanjut isi data.\n2. Isi nama, email aktif, WhatsApp, dan nama event.\n3. Lanjut ke pembayaran. Simpan ID transaksi dari halaman detail.",
            'Cara membeli beberapa paket' => "1. Tambahkan atau kurangi jumlah setiap paket di keranjang.\n2. Isi data event per unit. Gunakan tombol salin jika event sama.\n3. Selesaikan satu pembayaran untuk pesanan tersebut.",
            'Cara melakukan pembayaran' => "1. Buka detail pesanan dan lihat total yang harus dibayar.\n2. Pilih metode pembayaran yang tersedia lalu ikuti instruksi di halaman pesanan.\n3. Tunggu status terverifikasi sebelum mengirim materi.",
            'Cara menggunakan voucher' => "1. Masukkan kode pada ringkasan pesanan.\n2. Untuk voucher personal, isi email dan WhatsApp yang sesuai.\n3. Pilih Terapkan voucher dan periksa total.",
            'Cara cek pesanan' => "1. Buka Cek pesanan.\n2. Masukkan ID transaksi dan email.\n3. Buka tautan dari email untuk melihat status setiap event.",
            'Cara mendapatkan link akses' => "1. Minta tautan melalui Cek pesanan.\n2. Periksa kotak masuk dan spam.\n3. Buka email terbaru dan pilih Buka pesanan. Minta tautan baru jika tautan lama tidak berlaku.",
        ]);
        $this->content('help', 'Materi dan jadwal', [
            'Cara upload poster' => "1. Buka item pesanan yang mengizinkan materi.\n2. Pilih gambar JPG, PNG, atau WebP.\n3. Pilih Unggah poster dan tunggu progres selesai. Kamu bisa mengatur urutan gambar sebelum mengirim.",
            'Cara menulis caption' => "1. Cantumkan nama event dan informasi yang perlu diketahui pembaca.\n2. Gunakan maksimal 2.200 karakter.\n3. Pilih Simpan draf jika ingin melanjutkan nanti, atau Kirim materi untuk diperiksa.",
            'Cara meminta jadwal posting' => "1. Buka Jadwal dan hasil posting pada setiap item.\n2. Jika paket menerima permintaan, isi tanggal dan jam WIB untuk tiap posting.\n3. Simpan setiap permintaan. Lihat Jadwal final setelah admin mengonfirmasi.",
            'Cara memperbaiki materi' => "1. Buka item dengan status Perlu perbaikan.\n2. Baca catatan admin dan perbarui poster atau caption yang diminta.\n3. Kirim lagi untuk diperiksa.",
        ]);
        $this->content('help', 'Pengajuan', [
            'Cara mengajukan paket Free' => "1. Ikuti akun @info.lomba.beasiswa.\n2. Isi formulir Free dengan nama pengguna dan tautan profil Instagram.\n3. Tunggu admin memeriksa. Kirim materi setelah pengajuan disetujui.",
            'Cara mengajukan Kolaborasi Evenverse' => "1. Publikasikan event di evenverse.id.\n2. Salin tautan halaman event ke formulir Kolaborasi.\n3. Tunggu persetujuan sebelum mengirim materi.",
        ]);
        $this->content('help', 'Dokumen dan hasil', [
            'Cara mengunduh invoice' => "1. Buka detail pesanan berbayar melalui tautan akses.\n2. Pilih Unduh invoice PDF.\n3. Periksa status pembayaran pada invoice.",
            'Cara melihat link posting' => "1. Buka item event dan bagian Jadwal dan hasil posting.\n2. Temukan slot yang sudah diposting.\n3. Pilih Lihat postingan untuk membuka Instagram.",
            'Cara melihat insight' => "1. Buka slot posting pada paket yang menyertakan insight.\n2. Jika hasil sudah terbit, pilih gambar untuk melihat ukuran asli.\n3. Unduh screenshot bila diperlukan.",
        ]);
        $this->content('help', 'Bantuan', [
            'Cara menghubungi admin' => "1. Buka Kontak atau bagian Bantuan pesanan.\n2. Pilih kanal yang tersedia.\n3. Berikan ID transaksi dan nama event agar tim bisa membantu.",
            'Solusi masalah umum' => 'Jika tautan kedaluwarsa, minta yang baru. Jika unggahan gagal, periksa tipe dan ukuran gambar. Jika pembayaran belum berubah, tunggu beberapa saat lalu hubungi admin dengan ID transaksi.',
        ]);
        $this->content('admin_guide', 'Operasional', [
            'Verifikasi dan review materi' => "1. Buka Semua item pesanan dan pilih filter antrean.\n2. Gunakan Detail untuk memeriksa profil Instagram atau tautan Evenverse.\n3. Setujui atau tolak pengajuan dengan alasan.\n4. Untuk Review materi, buka poster serta caption dan pilih Setujui materi atau Minta perbaikan.",
            'Jadwal dan posting Instagram' => "1. Buka Posting Center atau Agenda publikasi.\n2. Konfirmasi atau ubah jadwal dan tetapkan PIC.\n3. Buka Poster & caption, salin caption, lalu unduh poster asli atau ZIP.\n4. Posting secara manual di Instagram. Salin permalink ke Tandai sudah diposting.",
            'Publikasikan insight' => "1. Buka Insight Center dan filter posting sesuai deadline.\n2. Pilih Tambah insight, tentukan tanggal pengambilan, unggah screenshot atau isi metrik.\n3. Terbitkan saat siap atau simpan sebagai draf. Draf dapat diterbitkan dari daftar publikasi.",
            'Paket, promosi, dan invoice' => "1. Di Manajemen Paket isi harga, benefit dan kuota sebelum mengaktifkan.\n2. Atur voucher atau promo di menu Bisnis, termasuk periode dan batas penggunaan.\n3. Isi identitas penerbit, pajak, dan kontak pada Pengaturan layanan.\n4. Gunakan Transaksi untuk rekonsiliasi dan Invoice untuk preview atau unduh.",
            'Konten, staf, dan pemeliharaan' => "1. Gunakan Konten website untuk FAQ, showcase, panduan, dan kebijakan.\n2. Super Admin mengatur role dan akun.\n3. Gunakan Laporan untuk mengekspor data operasional atau pembayaran.\n4. Ikuti panduan backup dan pemulihan di folder docs/deployment bersama pengelola server.",
        ]);
    }

    private function content(string $kind, string $category, array $entries): void
    {
        foreach ($entries as $title => $body) {
            ContentEntry::firstOrCreate(['seed_key' => $kind.':'.Str::slug($title)], [
                'kind' => $kind, 'slug' => Str::slug($title),
                'title' => $title, 'body' => $body, 'category' => $category, 'published' => true,
            ]);
        }
    }
}
