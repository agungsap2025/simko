# Blueprint v0.1.0-alpha

Tujuan: menyediakan fondasi pengelolaan organisasi, dokumen mutu, dan indikator sekunder publik yang terlacak.

Cakupan: Core (auth, pengguna, role/izin, penugasan unit, profil, setting, periode, audit); Organization (jenis unit, unit dinamis, tree, jabatan, pejabat, tupoksi/kewenangan/profil/aktif, riwayat audit); Integration (sumber, mapping, connector, queue, scheduler opt-in, raw aggregate, snapshot, approval, sync/error log, CSV); Dashboard fakultas/departemen/Prodi; QualityDocument (kategori, metadata, relasi, upload privat, URL, versi/revisi, pencarian Livewire).

Enam role awal adalah data konfigurasi. Hanya role administrator awal mempunyai wildcard dan cakupan global. Role pimpinan dan penjaminan mutu awal read-only; operator dapat mengelola organisasi serta dokumen pada unitnya. Administrator dapat mengubah izin sesuai mandat institusi.

Seeder awal tepat 16 unit: 1 fakultas, 2 departemen, 13 Prodi. Seluruh pejabat dan tupoksi dibiarkan kosong sampai ada data resmi. Struktur dapat diedit tanpa perubahan kode.

Acceptance lokal diuji pada PHP 8.4 dan MySQL. Ekstraksi SIMANTUKU sudah mencakup 13 Prodi dan AEE fakultas; kelengkapan indikator bervariasi menurut sumber, dan data masih perlu pengesahan serta izin sebelum penjadwalan. Tidak ada angka dummy.
