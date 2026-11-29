# SIMKO v0.1.0-alpha

Sistem Informasi Manajemen Kinerja Organisasi untuk implementasi awal Fakultas Teknik Universitas Pancasila. Aplikasi independen; tidak memakai source, database, atau konfigurasi GJM.

Laravel 13 · PHP 8.4 · MySQL · Blade · Livewire 4 (menyertakan Alpine) · Tailwind 4 · Chart.js.

## Menjalankan aplikasi

1. `composer install` (PHP 8.4 beserta pdo_mysql, mbstring, curl, dom, xml, fileinfo, zip).
2. Salin `.env.example` ke `.env`, isi kredensial khusus database **simko**. Jangan memakai database aplikasi lain.
3. `php artisan key:generate`
4. `php artisan migrate --seed`
5. `npm ci && npm run build`
6. `php artisan simko:admin email@institusi.ac.id` — password dimasukkan tersembunyi, minimal 14 karakter. Alternatif provisioning: environment sementara `SIMKO_ADMIN_PASSWORD`; jangan tulis password pada command line atau commit environment.
7. `php artisan serve --host=127.0.0.1 --port=8000`
8. Worker terpisah: `php artisan queue:work --tries=1 --timeout=600`. Scheduler: `php artisan schedule:run` setiap menit pada lingkungan yang telah disetujui.

URL lokal: http://localhost:8000. Timezone aplikasi Asia/Jakarta, antarmuka Indonesia. Role dan penugasan unit diberikan melalui menu Administrasi. Mengakses unit induk mencakup turunannya; izin tetap diperiksa di server pada setiap operasi.

## Lingkungan lokal sesi implementasi

PHP 8.4.28 portable tersedia di `C:\Users\agung\Documents\Codex\2026-11-29\ke\work\php84\php.exe`, tanpa mengubah PHP global. MySQL 8.0 terisolasi di 127.0.0.1:3307; datadir berada pada `C:\Users\agung\Documents\Codex\2026-11-29\ke\work\mysql\data`. Database aplikasi `simko`, database pengujian `simko_testing`; kredensial acak hanya di .env dan file konfigurasi privat lokal. Instance MySQL lama port 3306 tidak diubah.

Akun awal lokal: `admin@simko.local`. Password acak disimpan di `storage/app/private/initial-admin-credentials.txt`, diabaikan Git. Buka file itu secara lokal, login, lalu ganti password melalui Profil. Kredensial ini tidak digunakan untuk produksi.

Sandbox Windows membuat is_readable/is_writable PHP salah melaporkan izin meskipun fopen berhasil. Cache provider lokal dibangun tanpa mengubah framework. Pengujian dijalankan melalui wrapper lokal yang memuat autoloader sebelum PHPUnit; seluruh tes tetap dijalankan oleh PHPUnit. Di terminal normal/Linux gunakan perintah standar di bawah. Jangan commit cache bootstrap atau kredensial.

## Integrasi SIMANTUKU

`php artisan simko:sync-simantuku --dry-run`

`php artisan simko:sync-simantuku --prodi=55201`

Tanpa --prodi, sinkronisasi mencakup seluruh identitas yang dipetakan. URL detail selalu ditemukan dari tautan publik, bukan ditebak. Rate limit serial 1,5 detik, connect timeout 10 detik, request timeout 30 detik, tanpa retry otomatis. Data hanya tersimpan setelah seluruh request pada run berhasil; kegagalan mempertahankan snapshot lama. Raw payload adalah JSON hasil ekstraksi agregat FTUP sebelum pemetaan, bukan arsip HTML lengkap berisi rekaman personal.

Status ekstraksi awal: 83 rekaman dari 7 Prodi. Enam kode belum ditemukan pada daftar publik: 22104, 23906, 21401, 20401, 21101, 21002. Data berstatus pending; jadwal otomatis nonaktif hingga izin pengelola dan hasil ekstraksi disahkan. Lihat docs/SIMANTUKU_DISCOVERY.md untuk definisi serta keterbatasannya.

## Pengujian

`php artisan test` atau `php vendor/phpunit/phpunit/phpunit`

Default menggunakan SQLite in-memory. Jangan arahkan RefreshDatabase ke database aplikasi/produksi. Validasi MySQL sesi ini memakai database khusus simko_testing dan PHP 8.4.28. Fixture tidak mengakses internet. Build: `npm run build`. Format: `vendor/bin/pint`.

Lihat docs/PROGRESS.md, docs/ARCHITECTURE.md, docs/DEPLOYMENT.md. Server produksi hanya diperiksa read-only; deployment belum dilakukan sesuai batas sesi.
