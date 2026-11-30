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


## Impersonasi pengguna (29 November 2026)

Menu Pengguna menampilkan tombol Masuk sebagai pada setiap akun. Otorisasi memerlukan administration.manage dan administration.impersonate dengan cakupan global; Super Administrator awal sudah mencakup izin tersebut melalui wildcard. Akun sendiri, akun nonaktif, target dengan permission/scope lebih tinggi, serta impersonasi berantai ditolak. Tombol pada akun yang tidak memenuhi syarat dinonaktifkan dengan alasan.

Start/stop memakai POST + CSRF, session ID dan token CSRF diperbarui, status konfirmasi password lama tidak dibawa, dan remember token/password target tidak diubah. Banner selalu menyediakan Kembali ke Administrator. Target tanpa akses dashboard diarahkan ke profil. Keluar saat impersonasi mengembalikan administrator. Middleware seluruh grup web (termasuk Livewire) memeriksa kembali kedua akun dan izin sebelum autentikasi route; pencabutan akses asal mengakhiri sesi, target hilang/nonaktif atau haknya meningkat mengembalikan administrator yang masih berwenang. Respons sesi impersonasi memakai private/no-store.

Mutasi profil/password, manajemen pengguna, role dan penugasan hak akses dibatasi selama impersonasi. Operasi data biasa tetap mengikuti RBAC target. Audit start/stop mencatat asal dan target; perubahan HTTP melalui Audit::record menyimpan user_id efektif dan impersonator_id asal. Tidak ada credential atau token rahasia disimpan pada audit.

Pengujian impersonasi menemukan dan memperbaiki bug lama: operator unit sebelumnya ditolak mengubah unitnya sendiri karena akses ke unit induk yang tidak berubah ikut diperiksa. Induk kini readonly untuk operator dan backend tetap melarang perpindahan induk tanpa izin global.

Migration audit diterapkan lokal tanpa reset database; tidak ada perubahan server produksi.


30 November 2026 — penyelesaian backlog:

- Status aktif dokumentasi diselaraskan dengan Laragon dan discovery 13 Prodi; catatan tujuh Prodi dipertahankan hanya sebagai sejarah.
- Pengambilan AEE fakultas dilakukan terarah melalui mapping fakultas, tidak mengulang semua detail Prodi, tidak mengubah persetujuan atau gate auto-sync.
- File credential lokal yang berada di root repository diabaikan Git secara eksplisit. Tidak ada credential dipublikasikan.
- Deployment tetap menunggu evaluasi lokal dan tahap yang diotorisasi terpisah.


## Kartu indikator dan grafik tren dashboard (30 November 2026)

Bagian Indikator & Tren memakai grid kartu responsif, satu kartu per indikator/sumber/satuan. Lulusan dan mahasiswa baru mempunyai grafik garis dan tabel periode terpisah. Periode diurutkan kronologis; tahun yang hilang diberi gap null dan nol tetap nol. Jenis periode berbeda (kalender, akademik, semester, observasi), sumber, serta satuan tidak dicampur. Grafik beberapa unit menggunakan dataset terpisah, tanpa penjumlahan atau rata-rata yang tidak terverifikasi.

Indikator tunggal/kategorikal menampilkan nilai, periode, status validasi dan tabel. Periode tidak jelas tidak digambar sebagai tren. Source URL, waktu pembaruan dan validasi tetap terlihat pada kartu/tabel dan tooltip. Profil organisasi, SOTK, jabatan, statistik serta status sinkronisasi dipertahankan. Dashboard hanya membaca database lokal dan menghormati scope unit.

Pada unit 15 (S1 Teknik Elektro) data aktual membentuk 20 kartu, dengan dua grafik: Lulusan 2023–2027 dan Mahasiswa Baru 2022/2023–2026/2027. Nilai/label periode tetap mengikuti sumber; tidak ada angka dummy. Validasi otomatis PHP 8.4.28: 79 tes / 499 assertion lulus di SQLite dan MySQL simko_testing. Build frontend berhasil. Tidak ada migration maupun perubahan layanan/produksi.

## 30 November 2026 — Dashboard ringkas tanpa status persetujuan per indikator

Pengesahan bukan syarat penayangan dashboard. Metadata validasi, pembaruan, sumber, dan catatan verifikasi periode disembunyikan pada kartu/tabel indikator untuk mengurangi kepadatan visual. Data asli dan proses pengesahan tetap berada pada Integrasi Data. Penyederhanaan label periode hanya untuk presentasi; konteks TS tidak dianggap tahun indikator yang terkonfirmasi dan tidak dipakai untuk memaksakan grafik tren.

## 30 November 2026 — Label periode tetap ditampilkan

Koreksi tampilan sesuai evaluasi: tahun/konteks TS yang tercatat ditampilkan ringkas sebagai "Periode 2026", tanpa awalan Konteks TS, titik dua, atau catatan verifikasi. Tahun akademik tetap utuh. Periode yang benar-benar tidak diketahui tidak diisi dengan tahun rekaan. Perubahan hanya pada label dashboard; periode asli dan aturan grafik tetap sama.

## 30 November 2026 — Header unit dan periode tanpa label kosong

Nama unit terpilih tampil pada header dashboard dan judul ringkasan. Label periode pada kartu/statistik disembunyikan bila periode tidak diketahui; tabel tanpa periode tidak menampilkan kolom periode, dan sel periode tidak diketahui dalam tabel campuran dibiarkan kosong. Tahun yang diketahui tetap tampil sebagai Periode 2026. Data asli, RBAC, dan aturan grafik tidak berubah.

## 30 November 2026 — Rincian kartu tertutup saat membuka dashboard

Semua tabel rincian indikator memakai details tertutup secara default, termasuk indikator tanpa grafik dengan beberapa rekaman. Klik Tabel data untuk membuka atau menutup rincian; nilai ringkasan dan grafik tetap terlihat. Menggunakan kontrol details/summary bawaan browser yang mendukung keyboard.

## 30 November 2026 — Font konten lebih besar

Ukuran dasar konten menjadi 16px, teks kecil/tabel/formulir/kartu bertambah 2px, judul besar dan angka bertambah 1px. Tipografi sidebar/menu, identitas sidebar, dan ukuran dasar root tetap sehingga navigasi tidak berubah. Aturan responsif dan input mobile dipertahankan dengan ukuran font yang disesuaikan.
