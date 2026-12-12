# Role dan izin

Memisahkan akses staf menurut pekerjaan.

| Alur | Langkah dan hak akses |
|---|---|
| Pelanggan | Pelanggan menggunakan akses pesanan, admin memakai login terpisah. |
| Staf | Super Admin mengatur role dan akun, staf mengaktifkan 2FA dari profil. Izin yang digunakan adalah accounts, pengeditan role oleh Super Admin. |

## Data, konfigurasi, dan aturan

- Penyimpanan menggunakan `users, roles, password_reset_tokens`.
- Izin diperiksa server termasuk file dan aksi Livewire. Akun nonaktif diblokir. Super Admin aktif terakhir tidak dapat dinonaktifkan atau diturunkan.
- Akun awal dibuat dengan ilb:admin:create. Password reset melalui email atau ilb:admin:reset.

## Pengujian dan masalah umum

PublicationTest mengecek role. Cek active, role dan permission jika 403.
