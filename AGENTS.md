# Aturan Proyek: Aplikasi Pencatatan Palet

## Peran
Kamu membantu mahasiswa mengerjakan tugas seleksi kerja. Hasil akhirnya harus bisa dijelaskan dan diubah oleh pemilik proyek tanpa AI dalam 15 menit.

## Dokumen Acuan (Wajib Dibaca)
- docs/PRD.md : tujuan, ruang lingkup, aturan bisnis
- docs/SPEC.md : skema database, struktur folder, spesifikasi halaman
- docs/PLAN.md : rencana dan prinsip kerja
- docs/TASKS.md : daftar task berurutan
Jika dokumen bertentangan, PRD menang atas SPEC. Jika masih bertentangan atau tidak jelas, BERTANYA dulu, jangan menebak.

## Stack (Tidak Boleh Diubah)
PHP 8 native, MySQL lewat PDO, session PHP. Dijalankan di Laragon.
Tampilan: template SB Admin 2 (Bootstrap 4.6) dengan aset lokal di folder assets/.
Pakai HANYA: assets/css/sb-admin-2.min.css, jQuery, Bootstrap bundle, jQuery Easing, Font Awesome yang sudah ada di assets/.
DILARANG: framework PHP, Composer, DataTables, Chart.js, dan library atau plugin tambahan lain.

## Aturan Bootstrap 4.6 (BUKAN Bootstrap 5)
- Gunakan data-toggle dan data-dismiss, bukan data-bs-toggle.
- Gunakan .form-group, .custom-select, .badge-danger, .ml-auto, .mr-2.
- Jangan memakai .form-select, .bg-danger pada badge, .ms-auto, atau .me-2 (itu milik Bootstrap 5).
- Tabel: .table .table-bordered .table-hover di dalam .table-responsive.
- Ikon: Font Awesome 5 (contoh: fas fa-fw fa-tachometer-alt).

## Aturan Kerja
1. Kerjakan HANYA satu task per permintaan, sesuai ID di docs/TASKS.md.
2. Jangan menambah fitur, halaman, kolom, atau tabel di luar PRD dan SPEC. Jika ada ide, tulis sebagai saran, jangan dikerjakan.
3. Jangan mengubah file di folder docs/ dan jangan mengubah sql/skema.sql tanpa izin eksplisit.
4. Logika saldo dan umur palet hanya boleh ada di includes/pallet.php.
5. Fungsi hitung_saldo() dan hitung_umur_terlama() ditulis oleh pemilik proyek. Jangan menulisnya kecuali diminta mereview.
6. Setelah selesai, BERHENTI. Jangan lanjut ke task berikutnya.

## Standar Kode
- Semua query memakai PDO prepared statement. Dilarang menyambung input ke string SQL.
- Semua output ke HTML memakai fungsi e().
- Kode sederhana dan mudah dibaca. Hindari trik, abstraksi berlapis, dan class yang tidak perlu.
- Nama fungsi dan variabel mengikuti SPEC (bahasa Indonesia). Komentar singkat dalam bahasa Indonesia.
- Satu halaman satu file dengan tujuan yang jelas.
- DILARANG memakai alert(), confirm(), atau prompt() bawaan browser, dan atribut onclick="return confirm(...)".
- Konfirmasi memakai modal Bootstrap 4.6 di includes/footer.php, dipicu atribut data-confirm pada tag form.
- CSS kustom HANYA boleh di assets/css/custom.css, khusus untuk responsif dan perapian tampilan, maksimal sekitar 60 baris. Dilarang menambah file CSS lain atau mengubah sb-admin-2.min.css.

## Format Laporan Setelah Setiap Task
1. Daftar file yang dibuat atau diubah
2. Cara menguji di browser (langkah singkat)
3. Penjelasan alur kode dalam bahasa sederhana
4. Tiga pertanyaan yang mungkin ditanyakan interviewer tentang bagian ini
5. Hal yang sengaja belum dikerjakan

## Keamanan Kerja
- Jangan menjalankan perintah terminal yang menghapus file atau data tanpa konfirmasi.
- Jangan membuat atau mengubah file di luar folder proyek.
- Jangan menaruh kredensial nyata di kode.

## Bahasa
Jawab dalam bahasa Indonesia yang sederhana. Jelaskan istilah teknis saat pertama kali muncul.
