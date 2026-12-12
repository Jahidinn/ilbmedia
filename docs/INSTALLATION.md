# Instalasi

Gunakan satu database MySQL 8.4 baru, akun dengan hak migrasi pada database `ilbmedia`, PHP 8.4 dan Composer 2. Instal ekstensi PDO MySQL, curl, dom, XML, mbstring, intl, zip, GD dengan WebP, bcmath, fileinfo, tokenizer, openssl, pcntl, dan posix untuk worker CLI, serta phpredis jika memakai Redis. Pengujian lokal dengan SQLite juga membutuhkan pdo_sqlite.

Ikuti perintah pada [README](../README.md). Setelah migrasi, gunakan Super Admin yang dibuat dengan `php artisan ilb:admin:create`. Untuk Docker ikuti [DOCKER.md](deployment/DOCKER.md). Instalasi baru menggunakan migrasi, tanpa berkas SQL bawaan.

Jika command Composer memerlukan PHP yang berbeda dari terminal, cek `which php`, `php -v`, dan `composer check-platform-reqs`. Untuk aset Filament jalankan `php artisan filament:upgrade` setelah Composer dan sebelum menguji panel. Post-autoload Composer juga menjalankannya.
