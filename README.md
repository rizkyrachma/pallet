# Aplikasi Pencatatan Palet Keluar dan Kembali

Aplikasi web untuk mencatat pergerakan palet kayu yang keluar ke customer dan kembali dari customer, menghitung saldo palet per customer secara otomatis dari riwayat transaksi, memantau umur palet di luar menggunakan metode FIFO, serta mengekspor laporan ke CSV.

## Fitur Utama

- **Autentikasi Admin**: login dan logout berbasis session PHP dengan hashing password (`password_hash` / `password_verify`).
- **Manajemen Customer**: tambah, lihat, ubah, dan hapus customer. Customer yang sudah memiliki transaksi tidak dapat dihapus untuk menjaga integritas data.
- **Catat Palet Keluar**: validasi jumlah bilangan bulat lebih dari 0, tanggal tidak melebihi hari ini, dan nomor surat jalan unik untuk tipe keluar.
- **Catat Palet Kembali**: menampilkan saldo customer saat ini, mewajibkan pilihan kondisi (`baik`, `rusak`, atau `hilang`), dan menolak transaksi jika jumlah kembali melebihi saldo.
- **Riwayat Transaksi & Filter Dinamis**: filter opsional berdasarkan rentang tanggal (`dari`, `sampai`), customer, dan tipe transaksi (`keluar` / `kembali`).
- **Rekap Saldo & Umur Palet (FIFO)**: menampilkan total keluar, total kembali, saldo, umur batch keluar tertua yang belum tertutup, serta status (`Lunas`, `Normal`, atau `Perlu tindak lanjut` jika umur lebih dari 30 hari).
- **Dashboard Ringkas**: total palet di luar, jumlah customer perlu tindak lanjut, jumlah customer terdaftar, 5 customer dengan saldo terbesar, dan 5 transaksi terbaru.
- **Ekspor CSV**: unduh laporan rekap maupun riwayat transaksi (mengikuti filter yang aktif) dengan BOM UTF-8 dan pemisah titik koma (`;`).
- **Keamanan Dasar**: seluruh query memakai PDO *prepared statement*, seluruh output HTML diamankan melalui `htmlspecialchars`, dan seluruh form `POST` dilindungi token CSRF (`hash_equals`).

---

## Studi Kasus Singkat

> Catatan: studi kasus ini merupakan skenario rekaan berdasarkan model bisnis penyewaan palet, bukan data internal perusahaan tertentu.

Perusahaan penyewaan palet kayu melayani beberapa customer industri barang konsumen. Karena palet adalah aset yang terus berputar, perusahaan perlu mengetahui jumlah palet yang masih berada di tiap customer setiap saat.

Pencatatan manual dengan buku atau spreadsheet terpisah sering menimbulkan masalah: saldo sulit dipastikan karena tersebar di banyak surat jalan, jumlah palet kembali bisa keliru melebihi jumlah yang pernah dikirim, palet yang terlalu lama berada di customer tidak terpantau, serta palet rusak atau hilang sulit ditelusuri per transaksi. Aplikasi ini menyelesaikan masalah tersebut dengan menjadikan riwayat transaksi sebagai satu-satunya sumber kebenaran (*append-only*) untuk menghitung saldo dan umur palet secara otomatis.

---

## Stack Teknologi

- **Backend**: PHP 8.x native (tanpa framework, tanpa Composer, tanpa package tambahan)
- **Database**: MySQL atau MariaDB melalui PDO (`PDO::ATTR_EMULATE_PREPARES => false`)
- **Frontend**: HTML + Bootstrap 5 via CDN (tanpa library JavaScript tambahan)
- **Autentikasi**: Session PHP bawaan
- **Lingkungan Lokal**: Laragon atau XAMPP

---

## Cara Instalasi

### Prasyarat
- PHP 8.x dengan ekstensi `pdo_mysql` aktif
- MySQL atau MariaDB
- Koneksi internet untuk memuat Bootstrap 5 melalui CDN

### Opsi A: Instalasi di Laragon

1. **Salin proyek ke folder web Laragon**
   Letakkan folder proyek di direktori `www` dengan nama `pallet`:
   ```text
   C:\laragon\www\pallet
   ```
   Jika mengambil dari Git:
   ```bash
   cd C:\laragon\www
   git clone <url-repository> pallet
   ```

2. **Jalankan layanan Laragon**
   Buka Laragon lalu klik **Start All** hingga **Apache** dan **MySQL** berstatus aktif.

3. **Import skema database dan data contoh**
   - Klik tombol **Database** di Laragon (membuka HeidiSQL), lalu hubungkan ke MySQL lokal (default Laragon: host `127.0.0.1`, user `root`, password kosong).
   - Buka menu **File -> Run SQL file...**, pilih `sql/skema.sql` untuk membuat database `pallet` beserta tiga tabelnya.
   - Ulangi **File -> Run SQL file...**, pilih `sql/seeder.sql` untuk mengisi akun admin demo, 5 customer fiktif, dan 20 transaksi contoh.

   Alternatif lewat terminal Laragon:
   ```bash
   mysql -u root < sql/skema.sql
   mysql -u root < sql/seeder.sql
   ```

4. **Periksa konfigurasi**
   - `config/database.php`: default sudah diset untuk Laragon (`host=127.0.0.1`, `dbname=pallet`, user `root`, password kosong). Ubah jika kredensial MySQL lokal berbeda.
   - `config/app.php`: pastikan `BASE_URL` sesuai nama folder di `www` (default `'/pallet'`). Jika folder diletakkan di nama lain, misalnya `C:\laragon\www\palet-app`, ubah `BASE_URL` menjadi `'/palet-app'`.

5. **Buka di browser**
   Akses `http://localhost/pallet/` (aplikasi akan mengarahkan ke halaman login).

### Opsi B: Instalasi di XAMPP

1. **Salin proyek ke folder `htdocs`**
   Letakkan folder proyek di direktori `htdocs` dengan nama `pallet`:
   ```text
   C:\xampp\htdocs\pallet
   ```

2. **Jalankan Apache dan MySQL**
   Buka **XAMPP Control Panel**, lalu klik **Start** pada modul **Apache** dan **MySQL**.

3. **Import skema database dan data contoh lewat phpMyAdmin**
   - Buka `http://localhost/phpmyadmin` di browser.
   - Klik tab **Import** (tidak perlu membuat database manual karena `sql/skema.sql` sudah memuat `CREATE DATABASE IF NOT EXISTS pallet`).
   - Pilih file `sql/skema.sql`, lalu klik **Import / Go**.
   - Setelah database `pallet` terbentuk, klik tab **Import** lagi, pilih `sql/seeder.sql`, lalu klik **Import / Go**.

4. **Periksa konfigurasi**
   - `config/database.php`: default XAMPP juga memakai user `root` dan password kosong pada `127.0.0.1`. Sesuaikan jika password MySQL lokal sudah diubah.
   - `config/app.php`: pastikan `BASE_URL` sesuai nama folder di `htdocs` (default `'/pallet'`).

5. **Buka di browser**
   Akses `http://localhost/pallet/`. Jika Apache XAMPP berjalan di port selain `80` (misalnya `8080`), akses melalui `http://localhost:8080/pallet/`.

---

## Akun Demo

Data contoh di `sql/seeder.sql` menyediakan satu akun admin (khusus untuk keperluan demo lokal):

| Username | Password |
|---|---|
| `admin` | `admin123` |

Jika ingin mengganti password admin di `sql/seeder.sql`, buat hash baru dari terminal:
```bash
php -r "echo password_hash('password_baru', PASSWORD_DEFAULT);"
```
Lalu tempel hasil hash tersebut ke kolom `password_hash` pada tabel `users`.

---

## ERD (Entity-Relationship Diagram)

![ERD Aplikasi Pencatatan Palet](docs/erd.png)

Struktur database terdiri dari 3 tabel (engine InnoDB, charset `utf8mb4`):
- **`users`**: menyimpan akun admin (`id`, `username` unik, `password_hash`).
- **`customers`**: menyimpan data customer (`id`, `nama` unik, `alamat`, `kontak`, `catatan`). Tidak ada kolom saldo karena saldo selalu dihitung dari riwayat transaksi.
- **`pallet_transactions`**: menyimpan transaksi `keluar` dan `kembali` dalam satu tabel (`id`, `customer_id`, `tipe`, `jumlah`, `tanggal`, `no_surat_jalan`, `kondisi`, `catatan`, `created_by`).
  - Relasi `customers` 1 ke banyak `pallet_transactions` (`ON DELETE RESTRICT`).
  - Relasi `users` 1 ke banyak `pallet_transactions` (`ON DELETE RESTRICT`).
  - Indeks unik gabungan `(tipe, no_surat_jalan)` mencegah nomor surat jalan ganda untuk tipe transaksi yang sama.

---

## Struktur Folder

```text
pallet/
├── config/
│   ├── app.php                 # Konstanta BASE_URL, UMUR_BATAS_HARI (30), zona waktu Asia/Jakarta
│   └── database.php            # Fungsi db() untuk koneksi PDO MySQL
├── docs/
│   ├── erd.png                 # Gambar ERD 3 tabel
│   ├── PRD.md                  # Tujuan, ruang lingkup, dan aturan bisnis
│   ├── SPEC.md                 # Spesifikasi teknis dan kasus uji
│   ├── PLAN.md                 # Rencana kerja dan persiapan interview
│   └── TASKS.md                # Daftar kerja berurutan
├── includes/
│   ├── auth.php                # login_user, require_login, logout_user
│   ├── csrf.php                # csrf_token, csrf_field, csrf_verify (hash_equals)
│   ├── footer.php              # Penutup HTML dan skrip Bootstrap
│   ├── header.php              # Header HTML, navbar Bootstrap, dan tampilan flash message
│   ├── helpers.php             # e, url, redirect, flash_set, flash_get, format_tanggal, mulai_session
│   └── pallet.php              # Satu-satunya tempat logika saldo & FIFO: hitung_saldo, hitung_umur_terlama, ambil_rekap
├── pages/
│   ├── customer_delete.php     # Proses hapus customer (POST + CSRF + cek transaksi)
│   ├── customer_form.php       # Form tambah dan ubah customer
│   ├── customer_index.php      # Daftar customer
│   ├── export_rekap.php        # Ekspor rekap ke CSV (BOM UTF-8, pemisah ;)
│   ├── export_transaksi.php    # Ekspor riwayat sesuai filter aktif ke CSV
│   ├── login.php               # Halaman login admin
│   ├── logout.php              # Proses logout dan penghapusan session
│   ├── rekap.php               # Rekap saldo, umur FIFO, dan status per customer
│   ├── transaksi_index.php     # Riwayat transaksi dengan filter dinamis
│   ├── transaksi_keluar.php    # Form pencatatan palet keluar
│   └── transaksi_kembali.php   # Form pencatatan palet kembali + validasi saldo
├── sql/
│   ├── skema.sql               # DDL pembuatan database dan 3 tabel
│   └── seeder.sql              # Data contoh (1 admin, 5 customer, 20 transaksi)
├── index.php                   # Dashboard ringkasan
└── README.md
```

---

## Asumsi dan Alasan

| Asumsi | Alasan |
|---|---|
| PHP native tanpa framework | Ruang lingkup aplikasi kecil sehingga kode ringkas, minim lapisan abstraksi, dan mudah dijelaskan serta dimodifikasi langsung. |
| Satu peran pengguna (Admin) | Fokus versi awal adalah akurasi pencatatan operasional; manajemen hak akses bertingkat berada di luar cakupan 3 hari. |
| Saldo dihitung dari transaksi, bukan disimpan di kolom | Mencegah selisih antara angka saldo dan riwayat surat jalan karena hanya ada satu sumber kebenaran. |
| Transaksi bersifat *append-only* (tidak bisa diedit atau dihapus) | Menjaga jejak audit tetap utuh dan mencegah saldo customer berubah menjadi negatif akibat pengubahan transaksi lama. |
| Palet rusak dan hilang tetap mengurangi saldo | Palet tersebut tidak lagi berada di tangan customer, namun status kondisinya tetap tercatat per transaksi untuk penelusuran. |
| Satu jenis palet dan satu lokasi per customer | Membatasi kompleksitas skema agar versi pertama selesai rapi, sementara struktur relasi siap dikembangkan. |
| Batas umur "Perlu tindak lanjut" = 30 hari (`UMUR_BATAS_HARI`) | Angka kebijakan awal yang disimpan dalam satu konstanta di `config/app.php` agar mudah diubah kapan saja. |
| Umur palet dihitung dengan metode FIFO | Menganggap pengembalian menutup pengiriman paling lama terlebih dahulu sehingga relevan untuk pemantauan keterlambatan dan penagihan. |
| Ekspor CSV memakai BOM UTF-8 dan pemisah titik koma (`;`) | Agar file CSV langsung terbuka rapi per kolom dengan karakter UTF-8 yang benar di Microsoft Excel pengaturan regional Indonesia. |

---

## Batasan (v1)

- **Transaksi bersamaan (*concurrency*) belum ditangani**: jika dua admin mencatat palet kembali untuk customer yang sama pada milidetik yang sama, saldo berpotensi tidak konsisten. Solusi untuk lingkungan multi-admin adalah membungkus pengecekan saldo dan `INSERT` di dalam transaksi database (`BEGIN` / `COMMIT`) dengan penguncian baris (`SELECT ... FOR UPDATE`).
- **Tanggal kembali mundur terhadap tanggal keluar**: sistem menolak tanggal masa depan, tetapi belum membatasi transaksi kembali yang tanggalnya lebih awal daripada transaksi keluar pertama customer.
- **Kinerja perhitungan rekap pada data sangat besar**: `ambil_rekap()` memanggil `hitung_saldo()` dan `hitung_umur_terlama()` per customer (pola *N+1 query*) dan membaca seluruh riwayat customer ke PHP. Ini cukup cepat untuk puluhan hingga ratusan transaksi, tetapi perlu optimasi query atau pengarsipan jika transaksi mencapai puluhan ribu baris per customer.
- **Belum ada pencarian customer dan pagination riwayat**: seluruh daftar ditampilkan dalam satu halaman karena masuk prioritas *Could*.
- **Ketergantungan CDN untuk tampilan**: Bootstrap 5 dimuat melalui CDN sehingga tata letak memerlukan akses internet saat dibuka.

---

## Pengembangan Lanjutan

- Perhitungan tarif sewa palet dan pembuatan tagihan otomatis berdasarkan lama pinjam
- Dukungan banyak jenis atau ukuran palet serta banyak lokasi gudang per customer
- Hak akses pengguna bertingkat (misalnya operator gudang, supervisor, dan keuangan)
- Mekanisme koreksi transaksi melalui pembatalan (*void*) atau transaksi penyesuaian agar jejak audit tetap terjaga
- Penanganan transaksi bersamaan menggunakan transaksi database dan penguncian baris
- Notifikasi otomatis untuk customer yang melewati batas umur palet di luar
- Pencarian customer, pagination riwayat transaksi, dan ekspor laporan PDF
