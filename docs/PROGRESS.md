# Progres v0.1.0-alpha

Status terkini 30 November 2026. Aplikasi lokal menggunakan Laragon pada http://simko.test; produksi belum dideploy.

| Milestone | Status |
|---|---|
| 1 Initialization | Laravel 13, PHP 8.4.28 Laragon, MySQL khusus SIMKO port 3307, frontend, migration, auth, dokumentasi, simko.test siap |
| 2 Core | Login/logout, pengguna, role/izin, scope unit, profil, setting, periode, audit, command admin aman |
| 3 Organization | Tree, jenis/unit dinamis, jabatan/pejabat/periode, tupoksi/kewenangan/profil, aktif/nonaktif, audit, mapping; seed 1+2+13 |
| 4 Integration | Master sumber, mapping, connector, raw agregat, snapshot, validasi/pengesahan, CSV, queue/scheduler, sync/error log |
| 5 Scraping | Ekstraksi mencakup 13 Prodi; 301 snapshot Prodi dan 1 AEE fakultas tersimpan. Pengesahan definisi/periode dan izin penjadwalan belum selesai |
| 6 Dashboard | Pilihan cakupan fakultas/departemen/Prodi, statistik organisasi, akreditasi, grafik, indikator historis dan provenance; gap data diberi keterangan |
| 7 QualityDocument | Kategori, metadata, revisi/versi, upload privat/URL, pencarian, relasi SOP/formulir, unduh dengan scope unit |

## Validasi

- PHP 8.4.28: pengujian terakhir impersonasi mencakup 71 tests / 464 assertions lulus masing-masing pada SQLite in-memory dan MySQL simko_testing. Database aplikasi tidak di-reset untuk pengujian.
- Migration dan seeder bersih lulus. Seeder diulang tanpa duplikasi. Hierarki melingkar dan penghapusan unit berelasi ditolak.
- Auth/authorization termasuk sesi pengguna nonaktif, scope antarunit, unduh/ekspor, operasi master, queue manual diuji.
- Parser fixture memeriksa identitas dan nol; sync dry-run tidak menyimpan, sinkronisasi berulang tidak duplikat, snapshot disahkan immutable, gagal sync mempertahankan data.
- Build frontend sukses. Login HTTP 200 dan tampilan responsif diperiksa visual. Seluruh halaman utama dan master dirender dalam tes.
- Server diperiksa read-only; lihat DEPLOYMENT.md.

## Blocker / keterbatasan

- Discovery jenjang S2/S3/D3/Profesi sudah memperbaiki kekurangan awal; identitas seluruh 13 Prodi berhasil diperoleh. Data eksternal tetap pending hingga pengesahan institusi.
- Data belum disahkan pengguna institusi; definisi/periode lulusan perlu konfirmasi. Izin pengelola untuk penjadwalan belum dikonfirmasi.
- Indikator lain yang belum dipetakan tampil Data belum tersedia; total fakultas tidak dijumlahkan dari data parsial.
- Server hanya punya PHP 8.5 yang terdeteksi dan Node/npm tidak ditemukan; keputusan runtime terisolasi/deployment berikutnya belum dikerjakan.
- Sandbox filesystem memerlukan penyesuaian tooling lokal (README/DECISIONS). Bukan perubahan framework.

## Berikutnya

Validasi periode/definisi bersama pengelola data, konfirmasi izin, selesaikan evaluasi pengguna di Laragon, lalu deployment terpisah sesuai instruksi. Jangan aktifkan auto-sync sebelum gate terpenuhi. Modul lain tetap roadmap.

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


## Impersonasi pengguna (29 November 2026)

Menu Pengguna menampilkan tombol Masuk sebagai pada setiap akun. Otorisasi memerlukan administration.manage dan administration.impersonate dengan cakupan global; Super Administrator awal sudah mencakup izin tersebut melalui wildcard. Akun sendiri, akun nonaktif, target dengan permission/scope lebih tinggi, serta impersonasi berantai ditolak. Tombol pada akun yang tidak memenuhi syarat dinonaktifkan dengan alasan.

Start/stop memakai POST + CSRF, session ID dan token CSRF diperbarui, status konfirmasi password lama tidak dibawa, dan remember token/password target tidak diubah. Banner selalu menyediakan Kembali ke Administrator. Target tanpa akses dashboard diarahkan ke profil. Keluar saat impersonasi mengembalikan administrator. Middleware seluruh grup web (termasuk Livewire) memeriksa kembali kedua akun dan izin sebelum autentikasi route; pencabutan akses asal mengakhiri sesi, target hilang/nonaktif atau haknya meningkat mengembalikan administrator yang masih berwenang. Respons sesi impersonasi memakai private/no-store.

Mutasi profil/password, manajemen pengguna, role dan penugasan hak akses dibatasi selama impersonasi. Operasi data biasa tetap mengikuti RBAC target. Audit start/stop mencatat asal dan target; perubahan HTTP melalui Audit::record menyimpan user_id efektif dan impersonator_id asal. Tidak ada credential atau token rahasia disimpan pada audit.

Pengujian impersonasi menemukan dan memperbaiki bug lama: operator unit sebelumnya ditolak mengubah unitnya sendiri karena akses ke unit induk yang tidak berubah ikut diperiksa. Induk kini readonly untuk operator dan backend tetap melarang perpindahan induk tanpa izin global.

Migration audit diterapkan lokal tanpa reset database; tidak ada perubahan server produksi.


## Penyelesaian pekerjaan tertunda — 30 November 2026

Fitur impersonasi dituntaskan dengan pemeriksaan akhir, build dan commit/push. Satu snapshot AEE fakultas yang sebelumnya baru diuji melalui fixture sekarang berhasil diambil langsung dari halaman publik melalui konektor (run records=1, missing=[]), tanpa mengambil ulang seluruh Prodi. Total tersimpan 302 snapshot: 301 dari Prodi dan satu AEE fakultas. Tidak ada pengesahan otomatis; izin pengelola dan auto-sync tetap false.

Catatan awal tujuh Prodi/83 snapshot telah diperbarui agar tidak lagi dianggap status terkini. File credential lokal di root repository ditambahkan ke .gitignore tanpa dibaca, dihapus atau dimasukkan ke Git. Belum dilakukan deployment produksi.

Yang memerlukan keputusan institusi: konfirmasi definisi/periode data dan pengesahan, izin sinkronisasi terjadwal, evaluasi pengguna, lalu otorisasi tahap deployment. Modul di roadmap berada di luar v0.1.0-alpha dan tidak ditambahkan sebagai placeholder.

Validasi penutupan 30 November: masing-masing 71 tes / 464 assertion lulus di SQLite in-memory dan MySQL simko_testing (PHP 8.4.28); npm build berhasil. Pengambilan publik AEE fakultas berhasil dengan satu rekaman dan tanpa mapping yang hilang. Hak persetujuan dan jadwal otomatis tetap tidak diaktifkan.


## Kartu indikator dan grafik tren dashboard (30 November 2026)

Bagian Indikator & Tren memakai grid kartu responsif, satu kartu per indikator/sumber/satuan. Lulusan dan mahasiswa baru mempunyai grafik garis dan tabel periode terpisah. Periode diurutkan kronologis; tahun yang hilang diberi gap null dan nol tetap nol. Jenis periode berbeda (kalender, akademik, semester, observasi), sumber, serta satuan tidak dicampur. Grafik beberapa unit menggunakan dataset terpisah, tanpa penjumlahan atau rata-rata yang tidak terverifikasi.

Indikator tunggal/kategorikal menampilkan nilai, periode, status validasi dan tabel. Periode tidak jelas tidak digambar sebagai tren. Source URL, waktu pembaruan dan validasi tetap terlihat pada kartu/tabel dan tooltip. Profil organisasi, SOTK, jabatan, statistik serta status sinkronisasi dipertahankan. Dashboard hanya membaca database lokal dan menghormati scope unit.

Pada unit 15 (S1 Teknik Elektro) data aktual membentuk 20 kartu, dengan dua grafik: Lulusan 2023–2027 dan Mahasiswa Baru 2022/2023–2026/2027. Nilai/label periode tetap mengikuti sumber; tidak ada angka dummy. Validasi otomatis PHP 8.4.28: 79 tes / 499 assertion lulus di SQLite dan MySQL simko_testing. Build frontend berhasil. Tidak ada migration maupun perubahan layanan/produksi.

## Penyederhanaan informasi dashboard (30 November 2026)

Sesuai evaluasi pengguna, kartu dan tabel indikator tidak menampilkan status pengesahan/validasi, kolom pembaruan, sumber, maupun tooltip validasi. Pesan verifikasi periode dihapus dari dashboard; konteks TS tetap diberi label konteks, sedangkan periode yang tidak diketahui ditampilkan sebagai tanda pisah. Tidak mengubah periode asli, snapshot, status persetujuan, izin akses, atau aturan kelayakan grafik. Informasi provenance dan kontrol mutu tetap tersedia melalui Integrasi Data.

Pengujian akhir: 79 tes / 529 assertion lulus masing-masing pada SQLite in-memory dan MySQL simko_testing; build frontend berhasil. Percobaan awal paralel berbenturan karena wrapper memakai file konfigurasi yang sama; pengujian diulang berurutan dan lulus. Tidak ada perubahan database aplikasi atau server produksi.

## 30 November 2026 — Label periode tetap ditampilkan

Koreksi tampilan sesuai evaluasi: tahun/konteks TS yang tercatat ditampilkan ringkas sebagai "Periode 2026", tanpa awalan Konteks TS, titik dua, atau catatan verifikasi. Tahun akademik tetap utuh. Periode yang benar-benar tidak diketahui tidak diisi dengan tahun rekaan. Perubahan hanya pada label dashboard; periode asli dan aturan grafik tetap sama.

## 30 November 2026 — Header unit dan periode tanpa label kosong

Nama unit terpilih tampil pada header dashboard dan judul ringkasan. Label periode pada kartu/statistik disembunyikan bila periode tidak diketahui; tabel tanpa periode tidak menampilkan kolom periode, dan sel periode tidak diketahui dalam tabel campuran dibiarkan kosong. Tahun yang diketahui tetap tampil sebagai Periode 2026. Data asli, RBAC, dan aturan grafik tidak berubah.
Verifikasi: pengujian dashboard SQLite dan MySQL simko_testing masing-masing lulus 2 tes / 52 assertion.

## 30 November 2026 — Rincian kartu tertutup saat membuka dashboard

Semua tabel rincian indikator memakai details tertutup secara default, termasuk indikator tanpa grafik dengan beberapa rekaman. Klik Tabel data untuk membuka atau menutup rincian; nilai ringkasan dan grafik tetap terlihat. Menggunakan kontrol details/summary bawaan browser yang mendukung keyboard.

## 30 November 2026 — Font konten lebih besar

Ukuran dasar konten menjadi 16px, teks kecil/tabel/formulir/kartu bertambah 2px, judul besar dan angka bertambah 1px. Tipografi sidebar/menu, identitas sidebar, dan ukuran dasar root tetap sehingga navigasi tidak berubah. Aturan responsif dan input mobile dipertahankan dengan ukuran font yang disesuaikan.
Verifikasi: build frontend berhasil; pemeriksaan perbandingan CSS memastikan aturan navigasi/sidebar tidak berubah.
