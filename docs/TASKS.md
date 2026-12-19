# TASKS: Daftar Kerja

Centang hanya jika **kriteria selesai** terpenuhi dan **cek paham** bisa dijawab tanpa melihat kode.
Prioritas: **[M]** Must, **[S]** Should, **[C]** Could. Urutan di bawah adalah urutan kerja.

Aturan: jangan mengerjakan task yang tidak ada di daftar ini. Ide baru ditulis di bagian Backlog paling bawah.

---

## Fase 0: Persiapan

- [ ] **T-00 [M] Siapkan lingkungan**
  - Kerja: install Laragon, Start All, buat folder `palet-app` di `www`, `git init`, buat struktur folder sesuai `SPEC.md` bagian 2.
  - Selesai jika: `phpinfo()` tampil dan folder proyek terbuka di browser.
  - Cek paham: apa fungsi folder `www` dan apa bedanya `localhost` dengan alamat `.test`?

---

## Hari 1: Fondasi dan inti logika

- [ ] **T-01 [M] ERD**
  - Kerja: gambar ERD tiga tabel di Draw.io, ekspor ke `docs/erd.png`.
  - Selesai jika: relasi dan tipe kolom sama dengan `SPEC.md` bagian 3.
  - Cek paham: kenapa transaksi keluar dan kembali digabung dalam satu tabel?

- [ ] **T-02 [M] Skema database**
  - Kerja: tulis `sql/skema.sql`, import ke MySQL.
  - Selesai jika: tiga tabel terbentuk tanpa error.
  - Cek paham: apa akibat `ON DELETE RESTRICT`, dan kenapa `kondisi` boleh `NULL`?

- [ ] **T-03 [M] Konfigurasi dan koneksi**
  - Kerja: `config/app.php`, `config/database.php` (fungsi `db()`).
  - Selesai jika: halaman tes bisa menjalankan `SELECT 1` lewat `db()`.
  - Cek paham: kenapa memakai PDO dan prepared statement, apa arti `ATTR_ERRMODE`?

  - [ ] **T-03B [M] Pasang aset SB Admin 2**
  - Kerja: salin aset ke assets/ sesuai langkah di panduan, tambahkan kredit lisensi.
  - Selesai jika: halaman tes memuat CSS dan JS tanpa error 404 di browser (cek tab Network).
  - Cek paham: kenapa aset disimpan lokal dan bukan CDN?

- [ ] **T-04 [M] Helpers dan layout**
  - Kerja: `includes/helpers.php` (`e`, `redirect`, `flash_set`, `flash_get`, `format_tanggal`, `url`), `header.php` (navbar Bootstrap), `footer.php`.
  - Selesai jika: dua halaman berbeda memakai header dan footer yang sama.
  - Cek paham: apa beda `include` dan `require_once`, kenapa output harus lewat `e()`?

- [ ] **T-05 [M] Autentikasi**
  - Kerja: `includes/auth.php`, `pages/login.php`, `pages/logout.php`, buat user admin awal.
  - Selesai jika: TC-01 dan TC-02 lolos, session diregenerasi saat login.
  - Cek paham: kenapa password di-hash, apa fungsi `session_regenerate_id`?

- [ ] **T-06 [M] CRUD customer**
  - Kerja: `customer_index.php`, `customer_form.php`, `customer_delete.php`.
  - Selesai jika: TC-03 dan TC-04 lolos.
  - Cek paham: ceritakan alur satu request tambah customer dari klik tombol sampai data tersimpan.

- [ ] **T-07 [M] Fungsi saldo**
  - Kerja: `includes/pallet.php` berisi `hitung_saldo()`. **Tulis sendiri.**
  - Selesai jika: saldo benar untuk data uji manual.
  - Cek paham: jelaskan query `SUM(CASE ...)` baris per baris.

- [ ] **T-08 [M] Form palet keluar**
  - Kerja: `pages/transaksi_keluar.php` dengan validasi sesuai `SPEC.md` 6.4.
  - Selesai jika: TC-05 sampai TC-08 lolos.
  - Cek paham: apa saja yang divalidasi dan kenapa tiap aturan ada?

- [ ] **T-09 [M] Form palet kembali dan validasi saldo**
  - Kerja: `pages/transaksi_kembali.php` dengan kondisi dan cek saldo.
  - Selesai jika: TC-09 sampai TC-11 lolos.
  - Cek paham: kenapa palet rusak dan hilang tetap mengurangi saldo?

  - [ ] **T-09B [S] Modal konfirmasi**
  - Kerja: satu modal konfirmasi di footer.php, dipicu atribut data-confirm pada form. Ganti semua confirm() bawaan browser.
  - Selesai jika: tidak ada lagi dialog "localhost says", dan Batal tidak mengirim form.
  - Cek paham: apa fungsi preventDefault pada event submit, dan kenapa pesan dimasukkan dengan .text(), bukan .html()?

- [ ] **T-09C [M] Nomor surat jalan otomatis**
  - Kerja: tambah buat_nomor_surat_jalan() di includes/pallet.php, hapus input nomor dari form keluar dan kembali, tampilkan nomor di pesan sukses.
  - Selesai jika: TC-08 baru lolos dan nomor tidak pernah ganda.
  - Cek paham: kenapa COUNT + 1 aman di sini, dan apa gunanya UNIQUE KEY saat dua admin menyimpan bersamaan?

**Gerbang Hari 1:** login, customer, keluar, kembali, validasi saldo berjalan. Jika belum, jangan mulai Hari 2.

---

## Hari 2: Fitur pelengkap dan keamanan

- [ ] **T-10 [M] Riwayat dan filter**
  - Kerja: `pages/transaksi_index.php` dengan filter dinamis (`dari`, `sampai`, `customer_id`, `tipe`).
  - Selesai jika: TC-13 lolos, tidak ada penyambungan input ke string SQL.
  - Cek paham: bagaimana `WHERE` dibangun dari array kondisi dan parameter?

- [ ] **T-11 [M] Umur palet (FIFO)**
  - Kerja: `hitung_umur_terlama()` di `includes/pallet.php`. **Tulis sendiri.**
  - Selesai jika: TC-12 lolos.
  - Cek paham: telusuri satu contoh angka di kertas dan jelaskan hasilnya.

- [ ] **T-12 [M] Rekap**
  - Kerja: `ambil_rekap()` dan `pages/rekap.php` dengan status (Perlu tindak lanjut, Normal, Lunas).
  - Selesai jika: angka rekap sama dengan perhitungan manual dari seeder.
  - Cek paham: dari mana setiap kolom rekap berasal?

- [ ] **T-12B [S] Detail customer**
  - Kerja: tambah `ambil_log_customer()` di `includes/pallet.php` dan halaman detail customer (`pages/customer_detail.php`) sesuai FR-12.
  - Selesai jika: TC-18 dan TC-19 lolos, dan total keluar dikurangi total kembali sama dengan hasil `hitung_saldo()`.
  - Cek paham: bagaimana satu query dipisah menjadi dua daftar di PHP, dan kenapa saldo tetap diambil dari `hitung_saldo()`?

- [ ] **T-13 [S] CSRF**
  - Kerja: `includes/csrf.php`, pasang di semua form `POST`.
  - Selesai jika: TC-16 lolos.
  - Cek paham: jelaskan serangan CSRF dan cara token mencegahnya.

- [ ] **T-14 [M] Audit keamanan**
  - Kerja: periksa semua output memakai `e()` dan semua query memakai prepared statement.
  - Selesai jika: TC-14 dan TC-15 lolos.
  - Cek paham: jelaskan XSS dan SQL injection dengan contoh sendiri.

- [ ] **T-15 [M] Seeder**
  - Kerja: `sql/seeder.sql` sesuai `SPEC.md` bagian 9.
  - Selesai jika: bisa diimport di database kosong tanpa error dan mencakup 5 kasus wajib.
  - Cek paham: kenapa tanggal seeder memakai `DATE_SUB(CURDATE(), ...)`?

**Gerbang Hari 2:** semua fitur Must selesai dan aman.

---

## Hari 3: Finishing dan latihan

- [ ] **T-16 [S] Dashboard**
  - Kerja: `index.php` sesuai `SPEC.md` 6.8.
  - Selesai jika: angka dashboard sama dengan rekap.
  - Cek paham: query agregasi apa yang dipakai untuk 5 saldo terbesar?

- [ ] **T-17 [S] Ekspor CSV**
  - Kerja: `export_rekap.php`, `export_transaksi.php` (BOM, pemisah titik koma, header unduhan).
  - Selesai jika: TC-17 lolos.
  - Cek paham: kenapa perlu BOM dan pemisah titik koma, apa fungsi header `Content-Disposition`?

- [ ] **T-18 [M] Uji menyeluruh**
  - Kerja: jalankan TC-01 sampai TC-17, catat bug dan perbaikannya.
  - Selesai jika: semua kasus lolos atau tercatat sebagai batasan.

- [ ] **T-19 [M] README**
  - Kerja: tulis README dengan isi: deskripsi, studi kasus singkat, stack, cara instal (Laragon dan XAMPP), akun demo, ERD, struktur folder, asumsi dan alasan, batasan, pengembangan lanjutan.
  - Selesai jika: orang lain bisa menjalankan aplikasi hanya dari README.
  - Cek paham: tiap asumsi punya satu kalimat alasan.

- [ ] **T-20 [C] Video demo atau deploy**
  - Kerja: rekam alur login, catat keluar, catat kembali, lihat rekap, ekspor.
  - Selesai jika: durasi sekitar 2 sampai 3 menit dan tautan ada di README.

- [ ] **T-21 [M] Simulasi interview**
  - Kerja: kerjakan 7 tugas di `PLAN.md` bagian 4 tanpa AI.
  - Selesai jika: minimal 5 dari 7 selesai dalam 15 menit masing-masing.

- [ ] **T-22 [M] Pengumpulan**
  - Kerja: konfirmasi format pengumpulan, push ke GitHub, kirim sesuai arahan.
  - Selesai jika: tautan atau file terkirim dan sudah dicek bisa dibuka.

---

## Checklist Akhir Sebelum Kirim

- [ ] Semua task [M] tercentang
- [ ] Tidak ada fitur di luar PRD
- [ ] Tidak ada kredensial nyata di repository
- [ ] `config/database.php` memakai default Laragon dan tertulis di README
- [ ] Import `skema.sql` dan `seeder.sql` dari nol berhasil
- [ ] README sudah diuji dengan mengikuti langkahnya dari awal
- [ ] Saya bisa menjelaskan setiap file tanpa AI

## Backlog (Ide Baru, Jangan Dikerjakan Sekarang)

- (kosong)
