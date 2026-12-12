# Rollback

Sebelum deploy simpan image lama dengan tag berbeda, bersama snapshot database dan media. Nilai kompatibilitas schema terhadap versi lama. Bila cukup, kembalikan image yang kompatibel tanpa memulihkan database. Bila migrasi tidak kompatibel, hentikan trafik, pertahankan catatan transaksi pasca-backup untuk rekonsiliasi, dan pakai backup pra-deploy yang sudah diperiksa.

```sh
bash scripts/rollback.sh TAG_LAMA /path/backup-pra-deploy --confirm-replace
```

Script memakai image lama dan menjalankan prosedur restore. Backup restore tidak dapat mengembalikan transaksi yang tidak ada di snapshot. Periksa laporan Xendit dan lakukan rekonsiliasi setelah rollback.
