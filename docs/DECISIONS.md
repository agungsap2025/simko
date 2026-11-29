# Keputusan Teknis

29 November 2026:

- Laravel 13.44.1 dan lock dependency kompatibel PHP 8.4 (Composer platform 8.4.0); pengujian nyata PHP 8.4.28. PHP 8.5 global tidak diganti. Livewire 4 dipilih sebagai versi kompatibel Laravel 13; Alpine berasal dari Livewire.
- Tidak menggunakan package RBAC tambahan: enam role konfigurabel, permission array, memberships per unit, service authorization terpusat. Tidak ada conditional berdasarkan nama jabatan.
- MySQL lama port 3306 tidak dapat diakses tanpa kredensial. Instance MySQL binary yang tersedia dijalankan dengan datadir baru dan port 3307, hanya loopback. Password root dan aplikasi diacak; aplikasi hanya mendapat hak pada simko dan simko_testing. Tidak ada perubahan service global.
- Sandbox Windows melaporkan is_readable/is_writable false meskipun write/read aktual berhasil. Composer --no-scripts, cache provider lokal, PHPUnit wrapper autoload, dan Pint stdin dipakai sebagai penyesuaian tooling lokal; vendor tidak diubah. Tidak melemahkan pemeriksaan TLS. CA publik dari trust store Windows dipakai khusus runtime portable.
- Crawler hanya mempersistenkan agregat FTUP dan identity, tidak HTML lengkap dengan rekaman personal. Data belum disahkan tetap pending. Akreditasi/identitas memakai tanggal observasi; angka tahunan mempertahankan label sumber.
- Angka lulusan tidak disamakan secara otomatis dengan tahun akademik karena tooltip dan label sumber perlu konfirmasi. Snapshot disimpan dengan tahun label grafik dan ditandai pending. Tidak dihitung total mahasiswa dari penerimaan/lulusan.
- Halaman publik /daftar-prodi menjadi otoritas discovery URL; enam kode yang tidak ada tidak ditebak URL-nya. NeoSIAK/NeoSISDAM belum tersambung.
- Sinkronisasi otomatis harus melalui empat gate; izin pengelola belum dikonfirmasi, sehingga tetap mati. Pemeriksaan robots.txt bukan pengganti izin pengelola.
- Server produksi read-only sesuai bagian N instruksi. Tidak ada deployment, provisioning database, perubahan Nginx, atau tunnel pada sesi ini.
