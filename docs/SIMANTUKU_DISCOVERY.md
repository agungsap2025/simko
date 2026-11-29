# Status terkini — 30 November 2026

Discovery mengikuti filter jenjang dari URL literal yang disediakan UI /daftar-prodi; tidak menebak URL detail. Identitas 13 Prodi telah tersimpan. Ekstraksi Prodi terakhir menghasilkan 301 snapshot yang mencakup identitas, 12 akreditasi yang tersedia, mahasiswa baru, lulusan, mahasiswa aktif/DPR/homebase, rasio dan KPI agregat yang dikenali. Cakupan tiap indikator berbeda; tidak mengisi nilai yang hilang.

AEE fakultas diambil langsung pada 30 November dari /capaian-iku-fakultas: parser membaca array JSON labels/series (AEE), hanya label fakultas pada mapping faculty:TEKNIK, dan periode dari opsi tahun terpilih. Tidak menghitung ulang rerata atau menggandakan agregat Prodi. Satu snapshot AEE fakultas telah disimpan; total saat penutupan 302.

Nilai scalar tanpa periode eksplisit menggunakan penanda ketidakpastian; KPI dengan TS hanya menyimpan konteks sumber. Pengguna berizin harus memetakan periode dengan dasar verifikasi sebagai snapshot turunan sebelum pengesahan bila periode tidak pasti. Raw storage hanya JSON agregat FTUP. Semua data tetap pending, auto-sync dan izin pengelola belum dikonfirmasi.

Rekognisi dosen, rincian distribusi jabatan akademik dan indikator lain yang belum mempunyai parser teruji tetap dinyatakan belum tersedia. Catatan berikut merekam discovery awal; angka 7 Prodi/83 snapshot bukan kondisi terkini.

# Discovery SIMANTUKU

Tanggal observasi: 29 November 2026. Hanya halaman publik. robots.txt mengembalikan `User-agent: *` dengan `Disallow:` kosong saat pemeriksaan. Tidak ditemukan pembatasan autentikasi pada halaman yang dibaca; izin pengelola untuk penjadwalan belum dikonfirmasi.

| Halaman | Hasil terbatas |
|---|---|
| /daftar-prodi | HTTP 200, kartu .prodi-item berisi jenjang, nama, kode Dikti dan tautan Detail |
| /pemutu2 | HTTP 200, satu tabel; belum dipetakan karena definisi indikator perlu telaah |
| /utama/statistik/mahasiswa | HTTP 200, tanpa tabel HTML pada respons; terdapat script grafik; belum dipetakan |
| /capaian-iku-fakultas | HTTP 200, satu tabel; belum diimpor agar tidak salah agregasi |
| /prodi/s1/55201 | HTTP 200, akreditasi dan konfigurasi grafik JSON literal tersedia pada HTML |

URL detail tujuh Prodi ditemukan dari tautan, bukan dibentuk dari kode. HTML berisi cukup data sehingga Playwright tidak diperlukan. Parser hanya membaca bagian yang dikenali; tidak memanggil tombol refresh atau endpoint internal.

## Hasil awal discovery S1 (historis)

7 Prodi dengan kode 23201, 22201, 23301, 55201, 21201, 20201, 26201. Total 83 rekaman: 7 identitas, 6 status akreditasi, 35 mahasiswa baru (5 periode × 7 Prodi), 35 lulusan (5 periode × 7 Prodi). Nama sumber untuk 55201 adalah Teknik Informatika; nama organisasi lokal S1 Informatika tetap sesuai instruksi, tidak ditimpa.

Indikator `program_identity`: teks jenjang/nama dari kartu; unit nama Prodi; periode tanggal pengambilan. `accreditation`: hanya nilai peringkat yang dikenali, bukan sertifikat atau skor numerik; periode observasi. `new_students`: kategori chartPemutu1Options berupa tahun akademik, angka orang. `graduates`: kategori chartPemutu5Options berupa tahun kalender pada label grafik. Tooltip sumber juga memuat keterangan tahun akademik; hubungan keduanya belum disahkan. Semua data berstatus pending dan memerlukan pemeriksaan institusi sebelum dipakai untuk laporan resmi.

Contoh Informatika yang benar-benar ditemukan: mahasiswa baru 165, 149, 150, 149, 139 untuk 2022/2023–2026/2027; lulusan 78, 76, 80, 113, 0 pada label 2023–2027; akreditasi UNGGUL. Nilai nol berasal dari sumber dan tidak dianggap nilai kosong. Label tahun mendatang tetap pending, tidak diubah menjadi angka rekaan atau dianggap tahun penuh final.

## Batasan dan blocker

Pada discovery awal enam kode belum ditemukan karena filter default hanya S1. Hal ini sudah diperbaiki dengan mengikuti filter jenjang publik; keenam kode 22104, 23906, 21401, 20401, 21101, 21002 kini ditemukan. Struktur lokal tetap memuat seluruh 13 Prodi. Jadwal otomatis dimatikan. Jumlah mahasiswa aktif, jumlah dosen beserta periodenya, rasio, jabatan akademik, prestasi, rekognisi, publikasi, tracer study, serta IKU fakultas belum diekstrak/dianggap tervalidasi. Banyak halaman detail memuat data personal; penyimpanan raw hanya JSON agregat terpilih, tidak seluruh HTML.

Kegagalan DNS/TLS sementara sempat terjadi. PHP CLI global berhasil sinkronisasi dengan CA trust store Windows yang sah; tidak ada verify=false. Pengujian connector memakai fixture sehingga tidak mengulang request saat unit test. Seluruh run menyimpan status success/partial/failed, count dan waktu; kegagalan tidak menghapus snapshot terakhir.
