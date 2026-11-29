# Arsitektur

Modular monolith Laravel. Modul pada app/Modules/{Core,Organization,Integration,QualityDocument,Dashboard}; dashboard merupakan komposisi query pada DashboardController, view resources/views/dashboard. Routing HTTP tetap routes/web.php; command dan jadwal routes/console.php. Tidak ada tabel modul masa depan.

Core/Access menghitung izin dari memberships → roles.permissions dan seluruh turunan unit; global_access hanya diterapkan pada role yang mempunyai permission diminta. Master global memerlukan izin global. Query daftar dan operasi mutasi/unduh/ekspor memeriksa cakupan yang sama. Pengguna nonaktif ditolak login maupun sesi aktif. Login memakai session regeneration, CSRF dan rate limiter. Audit menyaring password/token; referensi unit pada audit sengaja tanpa FK agar riwayat penghapusan tetap terpelihara.

OrganizationService mengubah hierarki di dalam transaksi dan lock, menolak parent diri sendiri dan siklus. Relasi unit lain menggunakan FK restrict. Unit dengan relasi tidak dihapus; nonaktifkan sebagai alternatif. Seed firstOrCreate tidak menimpa perubahan struktur pengguna pada run berikutnya.

Connector interface menyediakan sync(prodi, dryRun, allowedUnits). Implementasi SIMANTUKU memakai HTTP Client dan DomCrawler; parser JavaScript hanya JSON literal dari konfigurasi grafik bernama yang sudah dikenal. Tidak ada eval, browser scraping, atau pola URL detail yang diasumsikan. Host/scheme tetap, redirect ditolak, HTTP error/robots memblokir run. Semua request serial. Cache lock mencegah run bersamaan; transaksi menyimpan hasil setelah seluruh ekstraksi berhasil. Error hanya menyimpan kelas exception untuk menghindari kebocoran data respons. RawPayload menyimpan JSON agregat terpilih dengan hash dan URL; data personal dari halaman tidak diarsipkan.

Snapshot mengandung sumber, URL, unit, indikator, nilai nullable, satuan, periode, waktu pengambilan, validasi, run dan fingerprint. Perubahan nilai membuat snapshot baru; nilai sama pada periode sama tidak duplikat. Approval mencatat pengguna/waktu dan membuat record immutable melalui model. Akses SQL langsung tetap di luar kontrak aplikasi; kredensial database harus dibatasi pada operator resmi.

Dashboard mengambil data lokal terbaru per unit/indikator/periode. Agregasi hanya bila seluruh Prodi pada cakupan memiliki nilai dengan periode sama. Ketidaklengkapan menghasilkan gap, tidak nol. Peringkat akreditasi dihitung per Prodi terbaru, tanpa menggabungkan dokumen atau indikator berbeda. Grafik Chart.js dan tabel menyatakan sumber/status/periodenya.

Dokumen mempunyai metadata induk dan versi/revisi terpisah, upload disk local privat. Unduh melalui controller dengan izin unit, attachment, nosniff. File baru harus MIME yang diizinkan dan ≤20 MB; tidak ada route publik storage untuk dokumen. Revisi lama tidak dihapus. Relasi satu dokumen terkait mendukung SOP/formulir; metadata dapat diperbarui terpisah dari versi.

Tabel queue/cache/session menggunakan fasilitas Laravel. Scheduler melewati empat gate opt-in; queue job satu attempt, timeout 600 detik. NeoSIAK/NeoSISDAM hanya master nonaktif sampai spesifikasi resmi tersedia.

Dashboard/IndicatorCards mengelompokkan snapshot terbaru menurut indikator, sumber, dan satuan; mengurutkan periode, memisahkan unit sebagai dataset, serta mempertahankan gap/null dan provenance untuk kartu Chart.js. Jenis periode campuran atau tidak diketahui tetap disajikan dalam tabel.
