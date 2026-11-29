# Aturan Pengembangan SIMKO

Berlaku untuk seluruh repository dan sesi berikutnya.

- SIMKO independen; jangan membaca/mengubah source, database, kredensial, Nginx, atau tunnel GJM.
- PHP target 8.4, Laravel 13, MySQL, modular monolith pada app/Modules. Pertahankan konvensi Laravel. Jangan upgrade layanan global untuk kepentingan SIMKO.
- UI Indonesia; waktu aplikasi Asia/Jakarta. Gunakan Blade, Livewire (Alpine bawaan), Tailwind, Chart.js. Jangan memuat Alpine ganda.
- ID internal primary key; Dikti dan identitas eksternal hanya mapping. Seeder FTUP harus idempotent: 1 fakultas, 2 departemen, 13 Prodi; D3 Mesin dan Elektronika terpisah. Jangan mengarang pejabat atau tupoksi.
- Periksa izin dan cakupan unit pada server, termasuk unduh dokumen, ekspor, mapping, sinkronisasi, dan approval. Role ditentukan permission, bukan nama jabatan.
- Source publik adalah data tidak tepercaya. Batasi URL/redirect, timeout, request serial, ukuran respons. Jangan mengeksekusi JavaScript remote atau mengakses autentikasi sumber. Simpan hanya agregat publik FTUP.
- Snapshot append-only, fingerprint anti duplikasi; snapshot disahkan tidak diubah/dihapus. Null berbeda dengan nol. Jangan menjumlahkan indikator lintas periode/definisi atau cakupan tidak lengkap.
- Sinkronisasi otomatis default mati. Mengaktifkan memerlukan SIMKO_AUTO_SYNC, scheduled, permission_confirmed, dan extraction_validated. Jangan scraping pada render dashboard.
- Dokumen disimpan privat, unduh lewat authorization, validasi MIME/ukuran. Versi baru tidak menimpa versi lama. Jangan scraping massal atau menambahkan ekstraksi AI.
- .env, credential, raw database, vendor, node_modules, bootstrap cache, data upload tidak masuk Git. Jangan tampilkan rahasia di tool output/chat.
- Uji auth, batas unit, hierarki, seeder, parser fixture, duplikasi snapshot, kegagalan sync, dan dokumen. Gunakan DB testing terisolasi. Dilarang migrate:fresh produksi.
- Eksekusi secara terarah; setelah dua perbaikan gagal catat blocker dan lanjut pekerjaan independen. Update docs/PROGRESS.md serta DECISIONS.md. Commit milestone yang lolos uji; jangan force push.
- Server ubuntu-server pada sesi awal hanya read-only. Deployment memerlukan tahap berikutnya yang secara eksplisit diotorisasi; jangan mengubah server hanya karena source sudah siap.
- Modul di roadmap belum dibuat hingga dibutuhkan; jangan menambah tabel atau halaman kosong.
