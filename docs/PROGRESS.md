# Progres v0.1.0-alpha

29 November 2026. Implementasi lokal telah berjalan; produksi belum dideploy.

| Milestone | Status |
|---|---|
| 1 Initialization | Laravel 13, PHP 8.4 portable, MySQL terisolasi, frontend, migration, auth, dokumentasi, localhost siap |
| 2 Core | Login/logout, pengguna, role/izin, scope unit, profil, setting, periode, audit, command admin aman |
| 3 Organization | Tree, jenis/unit dinamis, jabatan/pejabat/periode, tupoksi/kewenangan/profil, aktif/nonaktif, audit, mapping; seed 1+2+13 |
| 4 Integration | Master sumber, mapping, connector, raw agregat, snapshot, validasi/pengesahan, CSV, queue/scheduler, sync/error log |
| 5 Scraping | Berjalan parsial: 83 rekaman / 7 Prodi; enam kode tidak ditemukan. Pengesahan definisi/izin belum selesai |
| 6 Dashboard | Pilihan cakupan fakultas/departemen/Prodi, statistik organisasi, akreditasi, grafik, indikator historis dan provenance; gap data diberi keterangan |
| 7 QualityDocument | Kategori, metadata, revisi/versi, upload privat/URL, pencarian, relasi SOP/formulir, unduh dengan scope unit |

## Validasi

- PHP 8.4.28 + MySQL simko_testing: 18 tests, 78 assertions, lulus. SQLite terisolasi: hasil sama. Database aplikasi tidak di-reset untuk pengujian.
- Migration dan seeder bersih lulus. Seeder diulang tanpa duplikasi. Hierarki melingkar dan penghapusan unit berelasi ditolak.
- Auth/authorization termasuk sesi pengguna nonaktif, scope antarunit, unduh/ekspor, operasi master, queue manual diuji.
- Parser fixture memeriksa identitas dan nol; sync dry-run tidak menyimpan, sinkronisasi berulang tidak duplikat, snapshot disahkan immutable, gagal sync mempertahankan data.
- Build frontend sukses. Login HTTP 200 dan tampilan responsif diperiksa visual. Seluruh halaman utama dan master dirender dalam tes.
- Server diperiksa read-only; lihat DEPLOYMENT.md.

## Blocker / keterbatasan

- Enam Prodi belum ditemukan pada sumber publik; tidak mengklaim scraping 13 Prodi selesai.
- Data belum disahkan pengguna institusi; definisi/periode lulusan perlu konfirmasi. Izin pengelola untuk penjadwalan belum dikonfirmasi.
- Indikator lain yang belum dipetakan tampil Data belum tersedia; total fakultas tidak dijumlahkan dari data parsial.
- Server hanya punya PHP 8.5 yang terdeteksi dan Node/npm tidak ditemukan; keputusan runtime terisolasi/deployment berikutnya belum dikerjakan.
- Sandbox filesystem memerlukan penyesuaian tooling lokal (README/DECISIONS). Bukan perubahan framework.

## Berikutnya

Validasi bersama pengelola data, lengkapi discovery enam kode dari sumber resmi, konfirmasi periode dan izin, lalu deployment terpisah sesuai instruksi. Jangan aktifkan auto-sync sebelum gate terpenuhi. Modul lain tetap roadmap.

## Migrasi lingkungan (29 November 2026)

SIMKO berjalan di http://simko.test via Laragon (Nginx + PHP 8.4 + MySQL-SIMKO 3307), autostart sebagai service Windows. Login, dashboard, halaman master, profil, integrasi, dokumen diuji HTTP; 34 tes otomatis lulus. Lingkungan lama dipertahankan. Auto-sync tetap mati.


## Revisi formulir modal (29 November 2026)

Seluruh master data memakai tabel lebar penuh dan tombol Tambah Data di header. Form tambah/ubah memakai komponen dialog bersama, dengan tutup, Batal, Escape, backdrop, fokus native, dan area gulir responsif. Pola yang sama diterapkan pada penugasan role/unit, tambah dokumen, metadata, versi/revisi, dan validasi periode snapshot. Profil, login, pencarian, serta filter dashboard tetap pada konteks halaman masing-masing.

Konteks modal disimpan melalui hidden _modal sehingga kegagalan validasi membuka kembali formulir yang tepat dengan isian sebelumnya; password dan berkas tidak disimpan sebagai old input. RBAC dan endpoint penyimpanan tetap diperiksa backend. Tidak ada perubahan database atau layanan Laragon/produksi untuk revisi tampilan ini.


## PDF SOTK per jenis unit (29 November 2026)

Modal tambah/ubah Jenis Unit mendukung unggahan PDF SOTK opsional, maksimal 20 MB. File disimpan privat dan setiap unggahan menjadi versi baru dengan hash, ukuran, waktu serta pengguna pengunggah. Dokumen terbaru otomatis tersedia bagi seluruh unit dengan jenis tersebut melalui Unit Kerja, struktur organisasi, dan profil/dashboard unit. PDF dapat dibuka di browser atau diunduh; riwayat unggahan tersedia pada profil unit. Ini merupakan dokumen bersama berdasarkan jenis unit, bukan pewarisan dari unit induk.

Unggah mengikuti izin global organization.manage. Pembacaan melalui route berautentikasi dan pemeriksaan scope unit (organization.view, organization.manage, atau dashboard.view); route master jenis unit khusus pengelola global. ID versi dari jenis lain ditolak. File sebelumnya tidak dihapus ketika PDF diganti. Migration lokal ditambahkan tanpa reset database; produksi tidak diubah.

Validasi fitur SOTK: PHP 8.4.28, SQLite dan MySQL simko_testing masing-masing 45 tes / 267 assertion lulus; build frontend berhasil. Pengujian mencakup upload PDF, batas ukuran/MIME, versi lama, pewarisan berdasarkan jenis unit, inline/download, tampering ID versi, guest dan scope antarunit.


## Perbaikan hapus jenis unit dengan PDF SOTK (29 November 2026)

Kasus SOTK Program Studi: tidak mempunyai unit kerja, tetapi satu PDF SOTK memicu FK restrict pada penghapusan fisik. Jenis unit sekarang dihapus dari daftar aktif memakai soft delete; riwayat, metadata dan berkas PDF tetap tersimpan. Pengelola global tetap dapat membaca PDF arsip melalui route yang terotorisasi. Jenis unit yang masih digunakan unit kerja tetap ditolak, dengan pesan jumlah unit terkait. Jenis yang diarsipkan tidak dapat dipilih atau dikirim lewat manipulasi formulir unit; transaksi mengunci jenis unit untuk mencegah race penghapusan/penempatan. Nama jenis unit tetap unik termasuk arsip. Data milik pengguna tidak dihapus otomatis; tombol Hapus dapat dicoba kembali setelah refresh.

Validasi perbaikan hapus: 49 tes / 289 assertion lulus pada SQLite dan MySQL simko_testing menggunakan PHP 8.4.28. Kasus PDF tetap ada, jenis terpakai ditolak, dan assignment ke jenis arsip ditolak telah diuji.


## Jabatan terkait jenis unit dan PDF SOTK (29 November 2026)

Master Jabatan mempunyai Jenis Unit wajib, misalnya Kepala Departemen → Departemen. Hubungan memakai ID internal; nama jabatan boleh sama pada jenis unit berbeda, tetapi unik dalam jenis yang sama (termasuk arsip). Jabatan lama tidak diubah atau ditebak otomatis; pemetaan kosong perlu dilengkapi sebelum penempatan baru. Pada Pejabat, pilihan jabatan difilter berdasarkan jenis unit yang dipilih dan backend memvalidasi relasi secara independen. Perubahan jenis jabatan/unit yang bertentangan dengan penempatan yang sudah ada ditolak.

Upload SOTK jabatan menggunakan layanan PDF yang sama dengan Jenis Unit: privat, PDF maksimum 20 MB, hash dan audit, versi lama dipertahankan. Lihat/unduh tersedia pada Jabatan, Pejabat serta profil unit untuk jabatan yang berlaku. Route unit memeriksa scope pengguna dan kecocokan jenis unit; route master khusus pengelola global. Jabatan yang dipakai penempatan tidak dapat dihapus; yang belum dipakai diarsipkan beserta riwayat PDF. Jenis unit yang masih mempunyai jabatan aktif juga tidak dapat diarsipkan.

Migration lokal diterapkan tanpa reset data. Tidak ada perubahan layanan Laragon atau server produksi.

Validasi Jabatan: PHP 8.4.28, SQLite dan MySQL simko_testing masing-masing 57 tes / 349 assertion lulus. Build frontend berhasil. Cakupan baru: kecocokan penempatan, perubahan jenis unit/jabatan, PDF/versi/arsip, keunikan nama per jenis, izin unit, dan penanganan jabatan lama tanpa pemetaan.
