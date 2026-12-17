# PLAN: Rencana Pengerjaan 3 Hari

Acuan: `PRD.md` (apa dan kenapa), `SPEC.md` (bagaimana), `TASKS.md` (daftar kerja).

## 1. Prinsip Kerja

1. **Paham dulu, baru lanjut.** Setiap langkah punya "cek paham". Kalau belum bisa menjelaskan dengan kata sendiri, jangan lanjut.
2. **Inti dulu, hiasan belakangan.** Urutan prioritas: validasi saldo, keamanan dasar, README, baru fitur Should dan Could.
3. **Tidak ada fitur di luar PRD.** Ide baru masuk ke Backlog (PRD bagian 12), bukan ke kode.
4. **Kode sederhana.** Hindari pola atau package yang tidak bisa dijelaskan dalam satu kalimat.
5. **Commit kecil dan sering** dengan pesan yang jelas, supaya riwayat kerja bisa dibaca reviewer.

## 2. Aturan Memakai AI

AI boleh dipakai saat tugas, tetapi sesi interview tanpa AI. Maka polanya:

| Boleh | Tidak boleh |
|---|---|
| Minta penjelasan konsep (PDO, CSRF, FIFO) | Menyalin kode panjang tanpa dibaca |
| Minta review dan cari bug di kode buatan sendiri | Menerima kode yang tidak bisa dijelaskan barisnya |
| Minta saran penamaan dan struktur | Menambah fitur di luar PRD karena disarankan AI |
| Minta contoh kasus uji | Menyerahkan penulisan logika saldo sepenuhnya ke AI |

Aturan emas: **logika saldo, validasi, dan FIFO ditulis sendiri**, lalu direview AI.

Jika AI dipakai untuk menghasilkan kode, beri instruksi: "Ikuti `PRD.md` dan `SPEC.md`, jangan menambah fitur, jangan memakai framework atau package, dan jelaskan tiap bagian."

## 3. Jadwal

Catatan: login dikerjakan di Hari 1 (bukan Hari 2) karena kolom `created_by` pada transaksi membutuhkan user.
Pada hari kuliah (Senin atau Kamis), pilih pekerjaan ringan seperti ERD, skema, README, atau perapian tampilan. Pekerjaan logika inti dikerjakan di hari tanpa kuliah.

### Hari 1: Fondasi dan inti logika

| Urutan | Pekerjaan | Cek paham |
|---|---|---|
| 1 | ERD di Draw.io | Kenapa transaksi satu tabel dengan kolom `tipe`? |
| 2 | `skema.sql` dan import | Arti primary key, foreign key, `ENUM`, `ON DELETE RESTRICT` |
| 3 | `config/` dan koneksi PDO | Apa itu PDO dan kenapa prepared statement |
| 4 | `helpers.php`, `header.php`, `footer.php` | Cara `require_once` dan `BASE_URL` bekerja |
| 5 | Login, logout, `require_login` | Kenapa `password_hash`, apa itu session |
| 6 | CRUD customer | Alur satu request dari form sampai database |
| 7 | `hitung_saldo()` | Jelaskan query baris per baris |
| 8 | Form palet keluar | Aturan validasi dan alasannya |
| 9 | Form palet kembali plus validasi saldo | Kenapa tidak boleh melebihi saldo |

**Target akhir Hari 1:** admin bisa login, menambah customer, mencatat keluar dan kembali, dan validasi saldo bekerja.

### Hari 2: Fitur pelengkap dan keamanan

| Urutan | Pekerjaan | Cek paham |
|---|---|---|
| 10 | Riwayat dan filter dinamis | Cara menyusun `WHERE` dengan parameter |
| 11 | `hitung_umur_terlama()` (FIFO) | Telusuri satu contoh angka di kertas |
| 12 | Halaman rekap | Rumus saldo dan status |
| 13 | CSRF di semua form | Jelaskan serangan CSRF dengan contoh |
| 14 | Audit `e()` di semua output | Jelaskan XSS dengan contoh |
| 15 | `seeder.sql` | Apakah data mencakup 5 kasus di SPEC bagian 9 |

**Target akhir Hari 2:** semua fitur Must berjalan dan aman.

### Hari 3: Finishing dan latihan

| Urutan | Pekerjaan | Cek paham |
|---|---|---|
| 16 | Dashboard | Query agregasi apa yang dipakai |
| 17 | Ekspor CSV | Header HTTP untuk unduhan, kenapa BOM dan pemisah titik koma |
| 18 | Uji semua kasus TC-01 sampai TC-17 | Catat bug dan perbaikannya |
| 19 | README lengkap | Tiap asumsi punya satu kalimat alasan |
| 20 | Video demo atau deploy (Could) | Alur: login, catat, rekap, ekspor |
| 21 | Simulasi interview | Lihat bagian 4 |
| 22 | Kumpulkan tugas | Cek ulang format pengumpulan yang diminta |

## 4. Simulasi Interview (Tanpa AI, 15 Menit per Tugas)

Setelah aplikasi selesai, tutup AI dan hanya buka dokumentasi resmi PHP. Kerjakan satu per satu, catat waktunya:

1. Tambah kolom `nama_sopir` di transaksi (skema, form, riwayat).
2. Tambah filter berdasarkan kondisi di riwayat.
3. Ubah aturan: kembali boleh melebihi saldo dengan peringatan saja.
4. Tambah kolom total keluar dan total kembali di dashboard.
5. Ubah format tanggal di seluruh tampilan menjadi dd-mm-yyyy.
6. Ubah batas umur dari 30 menjadi 14 hari.
7. Tambah pencarian customer di halaman rekap.

Jika ada yang melewati 15 menit, baca ulang bagian kodenya dan cari penyebabnya.

## 5. Persiapan Pertanyaan Interview

| Pertanyaan | Poin jawaban |
|---|---|
| Kenapa PHP native tanpa framework? | Aplikasi kecil, kode mudah dijelaskan dan diubah, tanpa konsep tambahan |
| Kenapa saldo tidak disimpan sebagai kolom? | Menghindari selisih, sumber kebenaran hanya transaksi |
| Kenapa transaksi tidak bisa diedit? | Jejak audit dan mencegah saldo negatif, koreksi lewat void sebagai pengembangan |
| Bagaimana mencegah SQL injection dan XSS? | Prepared statement dan `htmlspecialchars` |
| Bagaimana FIFO menghitung umur? | Jelaskan dengan satu contoh angka |
| Apa yang terjadi jika dua admin input bersamaan? | Belum ditangani, solusinya transaksi database dan penguncian baris |
| Apa pengembangan berikutnya? | Tarif sewa, banyak jenis palet, banyak lokasi, void transaksi |
| Bagian mana yang dibantu AI? | Jawab jujur, dan jelaskan bagian yang kamu tulis dan pahami sendiri |

## 6. Rencana Cadangan (Jika Waktu Mepet)

Buang dari bawah, jangan dari atas:

1. Video demo dan deploy
2. Pagination dan pencarian customer
3. Ekspor riwayat (sisakan ekspor rekap)
4. Ekspor CSV seluruhnya
5. Dashboard (rekap sudah memuat info utama)
6. CSRF (tulis di README sebagai batasan, tetapi usahakan tetap ada)

**Tidak boleh dibuang:** login, CRUD customer, keluar, kembali, validasi saldo, riwayat, rekap, seeder, keamanan dasar (prepared statement dan `e()`), README.

## 7. Risiko Waktu

| Risiko | Antisipasi |
|---|---|
| Hari kuliah memakan waktu | Pindahkan pekerjaan ringan ke hari kuliah |
| Terjebak di tampilan | Pakai Bootstrap bawaan tanpa CSS kustom |
| FIFO membingungkan | Tulis dulu contoh angka di kertas sebelum menulis kode |
| Error lingkungan Laragon | Cek `phpinfo()` dan koneksi database di awal Hari 1 |

## 8. Pengumpulan

- Format pengumpulan belum dikonfirmasi rekruiter. Siapkan repository GitHub, file zip, dan video demo, lalu tanyakan satu kali saat hampir selesai.
- Jangan unggah kredensial nyata. Kredensial akun demo boleh ditulis di README.
