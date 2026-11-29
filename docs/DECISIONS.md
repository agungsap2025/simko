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

29 November 2026 (migrasi lingkungan):

- Runtime SIMKO dipindah ke Laragon permanen: Nginx 1.30.7 (service LaragonNginx), PHP 8.4.28 FastCGI (LaragonPHP84), MySQL 8.0.43 service MySQL-SIMKO port 3307 dengan datadir C:\laragon\data\mysql-simko-8.0.43. MySQL80 port 3306 tidak diubah.
- URL: http://simko.test (document root public). APP_URL lokal diperbarui. Lingkungan lama (workspace Codex, backup dingin, C:\laragon-legacy-backup-20261129) dipertahankan sampai pemilik menyatakan migrasi berhasil.
- Verifikasi: dump logis dipulihkan ke database sementara, 26/26 tabel tanpa selisih checksum; data sebelum dan sesudah migrasi identik kecuali tabel sessions (uji login). 34 tes lulus pada SQLite dan MySQL simko_testing.
- Lisensi Laragon free tier (non-komersial) dipilih pemilik; perlu ditinjau jika dianggap penggunaan komersial.
- Pedoman umum: C:\Project AI\LOCAL-DEVELOPMENT.md dan AGENTS.md.


## Revisi formulir modal (29 November 2026)

Seluruh master data memakai tabel lebar penuh dan tombol Tambah Data di header. Form tambah/ubah memakai komponen dialog bersama, dengan tutup, Batal, Escape, backdrop, fokus native, dan area gulir responsif. Pola yang sama diterapkan pada penugasan role/unit, tambah dokumen, metadata, versi/revisi, dan validasi periode snapshot. Profil, login, pencarian, serta filter dashboard tetap pada konteks halaman masing-masing.

Konteks modal disimpan melalui hidden _modal sehingga kegagalan validasi membuka kembali formulir yang tepat dengan isian sebelumnya; password dan berkas tidak disimpan sebagai old input. RBAC dan endpoint penyimpanan tetap diperiksa backend. Tidak ada perubahan database atau layanan Laragon/produksi untuk revisi tampilan ini.


## PDF SOTK per jenis unit (29 November 2026)

Modal tambah/ubah Jenis Unit mendukung unggahan PDF SOTK opsional, maksimal 20 MB. File disimpan privat dan setiap unggahan menjadi versi baru dengan hash, ukuran, waktu serta pengguna pengunggah. Dokumen terbaru otomatis tersedia bagi seluruh unit dengan jenis tersebut melalui Unit Kerja, struktur organisasi, dan profil/dashboard unit. PDF dapat dibuka di browser atau diunduh; riwayat unggahan tersedia pada profil unit. Ini merupakan dokumen bersama berdasarkan jenis unit, bukan pewarisan dari unit induk.

Unggah mengikuti izin global organization.manage. Pembacaan melalui route berautentikasi dan pemeriksaan scope unit (organization.view, organization.manage, atau dashboard.view); route master jenis unit khusus pengelola global. ID versi dari jenis lain ditolak. File sebelumnya tidak dihapus ketika PDF diganti. Migration lokal ditambahkan tanpa reset database; produksi tidak diubah.


## Perbaikan hapus jenis unit dengan PDF SOTK (29 November 2026)

Kasus SOTK Program Studi: tidak mempunyai unit kerja, tetapi satu PDF SOTK memicu FK restrict pada penghapusan fisik. Jenis unit sekarang dihapus dari daftar aktif memakai soft delete; riwayat, metadata dan berkas PDF tetap tersimpan. Pengelola global tetap dapat membaca PDF arsip melalui route yang terotorisasi. Jenis unit yang masih digunakan unit kerja tetap ditolak, dengan pesan jumlah unit terkait. Jenis yang diarsipkan tidak dapat dipilih atau dikirim lewat manipulasi formulir unit; transaksi mengunci jenis unit untuk mencegah race penghapusan/penempatan. Nama jenis unit tetap unik termasuk arsip. Data milik pengguna tidak dihapus otomatis; tombol Hapus dapat dicoba kembali setelah refresh.


## Jabatan terkait jenis unit dan PDF SOTK (29 November 2026)

Master Jabatan mempunyai Jenis Unit wajib, misalnya Kepala Departemen → Departemen. Hubungan memakai ID internal; nama jabatan boleh sama pada jenis unit berbeda, tetapi unik dalam jenis yang sama (termasuk arsip). Jabatan lama tidak diubah atau ditebak otomatis; pemetaan kosong perlu dilengkapi sebelum penempatan baru. Pada Pejabat, pilihan jabatan difilter berdasarkan jenis unit yang dipilih dan backend memvalidasi relasi secara independen. Perubahan jenis jabatan/unit yang bertentangan dengan penempatan yang sudah ada ditolak.

Upload SOTK jabatan menggunakan layanan PDF yang sama dengan Jenis Unit: privat, PDF maksimum 20 MB, hash dan audit, versi lama dipertahankan. Lihat/unduh tersedia pada Jabatan, Pejabat serta profil unit untuk jabatan yang berlaku. Route unit memeriksa scope pengguna dan kecocokan jenis unit; route master khusus pengelola global. Jabatan yang dipakai penempatan tidak dapat dihapus; yang belum dipakai diarsipkan beserta riwayat PDF. Jenis unit yang masih mempunyai jabatan aktif juga tidak dapat diarsipkan.

Migration lokal diterapkan tanpa reset data. Tidak ada perubahan layanan Laragon atau server produksi.
