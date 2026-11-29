# Kesiapan deployment

Pemeriksaan SSH read-only 29 November 2026. Server alias `ubuntu-server` berhasil diakses.

| Komponen | Hasil |
|---|---|
| PHP CLI / FPM | 8.5.4 / php8.5-fpm aktif; PHP 8.4 belum ditemukan |
| Composer | 2.11.2 |
| MySQL | 8.4.13 aktif |
| Nginx | 1.28.3 aktif |
| Git | 2.53.0 |
| Cloudflare Tunnel | 2026.10.3 aktif |
| Node / npm | Tidak ditemukan pada PATH SSH |
| /var/www/simko | Belum ada |

Tidak ada perubahan pada server, database produksi, Nginx, tunnel, maupun GJM. Domain `simko.smartstudi.my.id` belum dikonfigurasi oleh sesi ini.

## Tahap deployment berikutnya

Setelah lokal dan MySQL tervalidasi, siapkan release independen di /var/www/simko, database dan user MySQL khusus SIMKO. Gunakan PHP 8.4 terisolasi atau keputusan eksplisit untuk memakai 8.5 yang tersedia, tanpa mengganti layanan aplikasi lain. Lock Composer menargetkan PHP 8.4. Build aset lokal dapat dikirim sehingga Node produksi tidak wajib.

Siapkan .env produksi secara rahasia: APP_ENV=production, APP_DEBUG=false, APP_URL=https://simko.smartstudi.my.id, APP_KEY unik, DB_CONNECTION=mysql, database simko, kredensial khusus, SESSION_SECURE_COOKIE=true. Jalankan composer install --no-dev --optimize-autoloader, php artisan migrate --force, php artisan db:seed --force. Jangan migrate:fresh. Buat administrator memakai php artisan simko:admin email (password dimasukkan tersembunyi).

Nginx harus mengarah ke public/, dengan layanan queue khusus SIMKO (queue:work --tries=1 --timeout=600) dan scheduler schedule:run setiap menit. Aktifkan HTTPS/tunnel khusus setelah perubahan diotorisasi pada tahap deployment. SIMKO_AUTO_SYNC tetap false sampai izin dan hasil ekstraksi tervalidasi. Cadangkan database dan storage privat sebelum update berikutnya. Rollback kode harus menjaga kompatibilitas skema; jangan membatalkan migration berisi data tanpa kajian.
