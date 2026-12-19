# Aplikasi Pencatatan Palet Keluar dan Kembali

Aplikasi web sederhana untuk mencatat pergerakan palet kayu yang keluar ke customer dan kembali dari customer. Saldo palet tiap customer dihitung otomatis dari riwayat transaksi tanpa kolom saldo manual. Aplikasi juga menghitung umur palet tertua yang masih di luar dengan metode FIFO dan menyediakan ekspor laporan ke CSV.

## Latar Belakang dan Tujuan

Studi kasus ini adalah skenario berdasarkan brief tugas seleksi kerja dan bukan data internal perusahaan.

Pada usaha penyewaan palet kayu, palet terus berpindah antara gudang dan customer. Jika pencatatan dilakukan manual di buku atau spreadsheet terpisah, saldo customer sulit dipastikan dan jumlah pengembalian bisa keliru melebihi pengiriman. Palet yang terlalu lama di luar serta palet yang rusak atau hilang juga sulit dipantau per transaksi.

Tujuan aplikasi ini adalah:

- Menghitung saldo palet per customer secara otomatis dari riwayat transaksi.
- Menolak pencatatan pengembalian yang melebihi saldo customer saat ini.
- Menyimpan riwayat transaksi yang memuat nomor surat jalan, tanggal, kondisi, dan pencatat.
- Memantau customer dengan umur palet di luar yang melewati batas hari.
- Menyediakan tampilan yang bisa dipakai di laptop dan ponsel serta mudah dijalankan ulang di Laragon atau XAMPP.

## Fitur

- **Autentikasi admin**: login dan logout memakai session PHP.
- **Manajemen customer**: tambah, lihat, ubah, dan hapus customer dengan nama unik. Customer yang sudah memiliki transaksi tidak bisa dihapus.
- **Detail customer**: ringkasan saldo, total keluar, total kembali, umur palet terlama, dan dua tabel log terpisah untuk palet keluar dan palet kembali beserta total masing-masing.
- **Catat palet keluar**: validasi customer terdaftar, jumlah bilangan bulat lebih dari 0, tanggal tidak melebihi hari ini, dan pembuatan nomor surat jalan otomatis (`KLR-YYYYMMDD-NNN`).
- **Catat palet kembali**: menampilkan saldo customer saat ini, mewajibkan pilihan kondisi (`baik`, `rusak`, atau `hilang`), menolak jumlah yang melebihi saldo, dan membuat nomor surat jalan otomatis (`KBL-YYYYMMDD-NNN`).
- **Modal konfirmasi**: dialog konfirmasi Bootstrap sebelum menyimpan, mengubah, atau menghapus data customer dan transaksi.
- **Riwayat transaksi**: daftar seluruh transaksi dengan filter opsional menurut rentang tanggal, customer, dan tipe transaksi.
- **Rekap palet**: tabel total keluar, total kembali, saldo, umur palet tertua (FIFO), dan status (`Lunas`, `Normal`, atau `Perlu tindak lanjut` jika lebih dari 30 hari).
- **Dashboard**: kartu total palet di luar, jumlah customer perlu tindak lanjut, jumlah customer terdaftar, tabel 5 customer saldo terbesar, dan tabel 5 transaksi terbaru.
- **Ekspor CSV**: unduh laporan rekap dan riwayat transaksi (mengikuti filter aktif) dengan BOM UTF-8 dan pemisah titik koma agar rapi dibuka di Excel regional Indonesia.

## Teknologi yang Dipakai

- **Backend**: PHP 8 native tanpa framework dan tanpa Composer.
- **Database**: MySQL melalui PDO dengan `prepared statement`.
- **Autentikasi**: session PHP bawaan.
- **Tampilan**: template SB Admin 2 berbasis Bootstrap 4.6 dengan aset lokal di folder `assets/` (CSS SB Admin 2, `custom.css`, jQuery, Bootstrap bundle, jQuery Easing, dan Font Awesome 5).
- **Lingkungan lokal**: Laragon (dapat juga dijalankan di XAMPP).

## Cara Instalasi dan Menjalankan

### Versi yang Dipakai

Aplikasi ini dijalankan dan diuji pada lingkungan berikut:

- **PHP**: `8.3.37` (dengan ekstensi `pdo_mysql` aktif)
- **Database**: MySQL `8.4.3`

### Opsi 1: Laragon

1. Letakkan folder proyek bernama `pallet` ke dalam folder `www` Laragon (`C:\laragon\www\pallet`).
2. Jalankan Laragon lalu klik **Start All** sampai Apache dan MySQL aktif.
3. Buat database `pallet` di MySQL atau langsung jalankan file [sql/skema.sql](sql/skema.sql) karena di dalamnya sudah ada perintah pembuatan database `pallet`.
4. Import [sql/skema.sql](sql/skema.sql) terlebih dahulu lalu import [sql/seeder.sql](sql/seeder.sql) lewat HeidiSQL atau terminal MySQL.
5. Periksa [config/database.php](config/database.php). Pengaturan bawaan memakai host `127.0.0.1`, database `pallet`, user `root`, dan password kosong. Sesuaikan jika pengaturan MySQL lokal berbeda.
6. Periksa konstanta `BASE_URL` di [config/app.php](config/app.php). Nilai bawaan adalah `'/pallet'`. Ubah jika nama folder di `www` berbeda.
7. Buka browser dan akses `http://localhost/pallet/`.

### Opsi 2: XAMPP

1. Letakkan folder proyek bernama `pallet` ke dalam folder `htdocs` XAMPP (`C:\xampp\htdocs\pallet`).
2. Jalankan Apache dan MySQL melalui XAMPP Control Panel.
3. Buka `http://localhost/phpmyadmin`, buat database `pallet` (atau langsung import), lalu import [sql/skema.sql](sql/skema.sql) diikuti [sql/seeder.sql](sql/seeder.sql).
4. Sesuaikan [config/database.php](config/database.php) dan `BASE_URL` di [config/app.php](config/app.php) bila perlu.
5. Buka `http://localhost/pallet/` di browser.

### Akun Demo

File [sql/seeder.sql](sql/seeder.sql) menyediakan satu akun admin khusus untuk demo lokal:

| Username | Password |
|---|---|
| `admin` | `admin123` |

## Struktur Database

![ERD Aplikasi Pencatatan Palet](docs/erd.png)

Database `pallet` memakai engine InnoDB dengan charset `utf8mb4` dan terdiri dari tiga tabel:

- **`users`**: menyimpan akun admin (`id`, `username` unik, `password_hash`, `created_at`).
- **`customers`**: menyimpan data master customer (`id`, `nama` unik, `alamat`, `kontak`, `catatan`, `created_at`, `updated_at`). Tabel ini tidak memiliki kolom saldo.
- **`pallet_transactions`**: menyimpan seluruh transaksi keluar dan kembali dalam satu tabel (`id`, `customer_id`, `tipe`, `jumlah`, `tanggal`, `no_surat_jalan`, `kondisi`, `catatan`, `created_by`, `created_at`). Relasi ke `customers` dan `users` memakai `ON DELETE RESTRICT`. Kombinasi `(tipe, no_surat_jalan)` diberi indeks unik.

## Struktur Folder

```text
pallet/
├── assets/     Aset lokal SB Admin 2, Bootstrap 4.6, jQuery, Font Awesome, dan custom.css
├── config/     Konfigurasi aplikasi (BASE_URL, batas umur, zona waktu) dan koneksi PDO
├── docs/       Dokumen perencanaan, spesifikasi, dan gambar ERD
├── includes/   Fungsi autentikasi, CSRF, helper umum, logika saldo dan FIFO, header, footer
├── pages/      Seluruh halaman fitur dan endpoint proses (satu halaman satu file)
├── sql/        Skema tabel (skema.sql) dan data contoh (seeder.sql)
├── index.php   Halaman dashboard utama
└── README.md   Dokumentasi proyek
```

## Asumsi dan Alasan Keputusan

### Asumsi Bisnis

| Keputusan | Alasan | Alternatif yang tidak dipilih | Konsekuensi atau batasan |
|---|---|---|---|
| Satu jenis palet | Ruang lingkup tugas awal difokuskan pada akurasi alur keluar, kembali, dan saldo. Pemisahan ukuran atau material palet akan menambah tabel master dan kompleksitas form. | Tabel master `pallet_types` dengan saldo per jenis palet. | Aplikasi belum bisa membedakan stok palet kayu ukuran berbeda atau palet plastik pada customer yang sama. |
| Satu lokasi per customer | Satu kolom `alamat` pada tabel `customers` cukup untuk melacak kewajiban palet per entitas customer. Pengelolaan multi-gudang berada di luar target waktu pengerjaan awal. | Tabel relasi `customer_locations` untuk banyak gudang per customer. | Jika satu perusahaan punya beberapa pabrik atau gudang terpisah, pencatatannya harus digabung atau dibuat sebagai customer berbeda. |
| Palet rusak dan hilang tetap mengurangi saldo | Palet yang kembali rusak atau dinyatakan hilang tidak lagi berada di tangan customer sehingga tidak dihitung sebagai palet yang masih dipinjam. Status kondisinya tetap tersimpan per transaksi untuk penelusuran. | Hanya kondisi `baik` yang mengurangi saldo, sementara rusak dan hilang dipisah ke tabel klaim. | Aplikasi belum memisahkan nilai ganti rugi untuk palet rusak atau hilang karena fokus v1 hanya pada posisi stok. |
| Batas umur tindak lanjut 30 hari (`UMUR_BATAS_HARI`) | Angka 30 hari dipilih sebagai ambang awal pemantauan palet lama. Nilai disimpan dalam satu konstanta di `config/app.php` agar mudah diubah sesuai kebijakan. | Batas umur berbeda untuk tiap customer yang disimpan di database. | Seluruh customer memakai batas hari yang sama dan perubahan batas memerlukan edit konstanta di kode. |
| Satu peran pengguna (Admin) | Fokus versi awal adalah pencatatan operasional harian oleh staf gudang. Pembagian peran dan hak akses bertingkat membutuhkan manajemen user terpisah. | Sistem multi-peran seperti operator, supervisor, dan keuangan. | Semua akun admin memiliki hak yang sama dan tidak ada pemisahan wewenang persetujuan. |

### Keputusan Teknis

| Keputusan | Alasan | Alternatif yang tidak dipilih | Konsekuensi atau batasan |
|---|---|---|---|
| PHP native tanpa framework dan tanpa Composer | Ukuran proyek kecil sehingga struktur satu halaman satu file lebih ringkas dan cepat ditelusuri. Proyek juga langsung jalan di Laragon atau XAMPP tanpa langkah instalasi dependensi. | Framework seperti Laravel atau CodeIgniter dengan Composer. | Fitur seperti routing terpusat, ORM, validasi deklaratif, dan migrasi harus ditulis manual. |
| Satu tabel transaksi dengan kolom `tipe` | Transaksi keluar dan kembali punya struktur kolom yang hampir sama dan selalu dibaca bersama untuk menghitung saldo serta riwayat. Satu tabel membuat query agregasi dan urutan kronologis lebih sederhana. | Dua tabel terpisah (`pallet_out` dan `pallet_in`) lalu digabung dengan `UNION`. | Kolom `kondisi` harus dibolehkan `NULL` di level database sehingga kewajiban isi kondisi saat kembali bergantung pada validasi PHP. |
| Saldo dihitung dari transaksi, tidak disimpan sebagai kolom | Sumber kebenaran hanya satu yaitu riwayat transaksi. Cara ini mencegah angka saldo berbeda dari total surat jalan yang tercatat. | Menyimpan kolom `saldo` di tabel `customers` dan memperbaruinya tiap transaksi. | Perhitungan saldo membaca tabel transaksi setiap kali dibutuhkan. Pada implementasi saat ini, `ambil_rekap()` memanggil query per customer (pola N+1) sehingga akan melambat jika jumlah customer dan transaksi sangat besar. |
| Transaksi append-only (tidak ada edit atau hapus transaksi) | Riwayat surat jalan tetap utuh sebagai jejak audit. Pendekatan ini juga mencegah pengubahan transaksi lama yang bisa membuat saldo historis menjadi negatif. | Mengizinkan edit atau hapus transaksi dengan perhitungan ulang saldo. | Jika admin salah memasukkan angka, tanggal, atau kondisi, saat ini belum ada fitur pembatalan (`void`) di aplikasi untuk mengoreksinya. |
| Perhitungan umur palet dengan metode FIFO | Pengembalian palet dianggap menutup pengiriman paling lama lebih dulu. Metode ini wajar dipakai pada pelacakan aset sewa karena tiap palet tidak memiliki nomor seri individual. | Pelacakan per nomor seri palet atau pemilihan batch pengiriman manual saat kembali. | Fungsi `hitung_umur_terlama()` mengambil seluruh transaksi customer ke PHP untuk dihitung, sehingga kinerjanya bisa menurun jika satu customer punya puluhan ribu transaksi. |
| Nomor surat jalan otomatis (`KLR`/`KBL`) dengan penanganan bentrok | Pembuatan nomor otomatis mencegah salah ketik dan duplikasi oleh admin. Indeks unik `(tipe, no_surat_jalan)` ditambah percobaan ulang hingga 3 kali saat kode error `1062` melindungi dari bentrok nomor urut. | Input nomor surat jalan manual oleh admin atau memakai tabel penomoran khusus dengan kunci baris. | Penomoran memakai `COUNT(*) + 1` per tipe dan tanggal, sehingga bila terjadi banyak input serentak lebih dari 3 kali bentrok, percobaan simpan bisa gagal dan harus diulang manual. |
| Tampilan SB Admin 2 (Bootstrap 4.6) dengan aset lokal | Template SB Admin 2 menyediakan tata letak dashboard, sidebar, tabel responsif, dan modal siap pakai. Penyimpanan aset di folder `assets/` membuat tampilan tetap berjalan tanpa koneksi internet. | Memakai Bootstrap 5 lewat CDN atau menulis seluruh CSS dari nol. | Ukuran repositori sedikit lebih besar karena menyimpan aset vendor lokal, dan penulisan kelas HTML harus mengikuti aturan Bootstrap 4.6. |
| Ekspor CSV dengan BOM UTF-8 dan pemisah titik koma | Microsoft Excel dengan pengaturan regional Indonesia umumnya memisahkan kolom CSV memakai titik koma dan membutuhkan BOM UTF-8 agar karakter terbaca benar. Implementasinya cukup memakai `fputcsv()` bawaan PHP tanpa pustaka tambahan. | Memakai pustaka PhpSpreadsheet untuk file `.xlsx` atau CSV pemisah koma. | File CSV tidak membawa format gaya sel seperti warna atau lebar kolom, dan saat ini belum mensterilkan awalan karakter rumus spreadsheet. |

## Keamanan

Langkah keamanan yang diterapkan di kode saat ini:

- **Query database**: seluruh query memakai PDO `prepared statement` dengan `PDO::ATTR_EMULATE_PREPARES => false` tanpa menyambung input langsung ke string SQL.
- **Output HTML**: seluruh output data dinamis dibungkus fungsi `e()` yang memanggil `htmlspecialchars` dengan `ENT_QUOTES` dan `UTF-8`.
- **Password**: password disimpan dalam bentuk hash dari `password_hash()` dan diperiksa memakai `password_verify()`.
- **Session**: cookie session diatur dengan `httponly` dan `samesite` `Lax`, serta ID session diregenerasi lewat `session_regenerate_id(true)` saat login berhasil.
- **Proteksi CSRF**: token acak disimpan di session dan diverifikasi memakai `hash_equals` pada form login, tambah dan ubah customer, hapus customer, palet keluar, dan palet kembali.
- **Proteksi halaman**: fungsi `require_login()` dipanggil di awal `index.php` dan seluruh halaman fitur serta ekspor CSV.
- **Aksi hapus**: penghapusan customer hanya diproses lewat metode `POST` dan menolak akses `GET`.
- **Pesan error**: exception database ditangani dengan blok `try/catch` dan hanya menampilkan pesan umum ke pengguna tanpa stack trace atau path server.

## Batasan Aplikasi

- **Transaksi bersamaan belum dikunci**: validasi saldo dan penyimpanan pada `pages/transaksi_kembali.php` belum dibungkus transaksi database dan penguncian baris (`SELECT ... FOR UPDATE`), sehingga dua admin yang menginput pengembalian bersamaan untuk customer sama berpotensi membuat saldo negatif.
- **Belum ada koreksi atau pembatalan transaksi**: transaksi bersifat append-only dan belum memiliki fitur `void` atau transaksi penyesuaian.
- **Belum ada pencarian customer dan pagination**: daftar customer, riwayat transaksi, rekap, dan detail customer menampilkan seluruh data dalam satu halaman.
- **Pola N+1 query pada rekap dan dropdown kembali**: `ambil_rekap()` dan `pages/transaksi_kembali.php` memanggil `hitung_saldo()` di dalam perulangan per customer, sehingga performa akan menurun pada volume data yang sangat besar.
- **Tanggal kembali belum dibandingkan dengan tanggal keluar pertama**: validasi hanya menolak tanggal yang melebihi hari ini.
- **Form logout belum memakai CSRF dan pesan flash logout tidak tampil**: form logout di `includes/footer.php` belum menyertakan token CSRF, `pages/logout.php` belum membatasi akses ke `POST` atau `require_login()`, dan pesan flash setelah logout tidak muncul karena cookie session lama dihapus sebelum flash diset.
- **Belum ada pembatasan percobaan login dan manajemen akun**: halaman login belum membatasi percobaan gagal berulang, dan belum ada halaman ganti password atau tambah admin.
- **Ekspor CSV belum mensterilkan awalan rumus**: nilai teks yang diawali karakter seperti `=`, `+`, `-`, atau `@` belum diberi awalan pengaman untuk Excel.
- **Di luar cakupan versi 1**: belum mendukung tarif sewa dan tagihan, banyak jenis palet, banyak lokasi per customer, banyak peran pengguna, notifikasi otomatis, dan ekspor PDF.

## Pengembangan Lanjutan

- Menambahkan transaksi database dan penguncian baris pada proses palet kembali untuk menangani input bersamaan.
- Menambahkan mekanisme pembatalan (`void`) atau penyesuaian transaksi agar kesalahan input tetap bisa dikoreksi tanpa merusak jejak audit.
- Menambahkan pencarian customer, pagination pada daftar dan riwayat, serta optimasi query rekap.
- Melengkapi proteksi CSRF dan pengecekan `POST` pada logout, pembatasan percobaan login, serta sterilisasi sel CSV.
- Menambahkan halaman manajemen akun, hak akses bertingkat, perhitungan tarif sewa, dukungan banyak jenis palet dan banyak lokasi, notifikasi palet terlambat, serta ekspor PDF.

## Penggunaan AI

AI digunakan sebagai alat bantu selama pengerjaan proyek ini, antara lain untuk membantu penyusunan kerangka kode, perapian tampilan antarmuka, pengujian, dan penulisan draf dokumentasi. Bagian inti logika bisnis yaitu fungsi `hitung_saldo()` dan `hitung_umur_terlama()` pada `includes/pallet.php` saya tulis sendiri. [ISI SENDIRI: tambahkan pengalaman pribadi Anda saat mengerjakan bagian inti, kendala yang ditemui, atau bagian mana yang Anda modifikasi dan verifikasi sendiri.]

## Kredit dan Lisensi

Tampilan antarmuka menggunakan template **SB Admin 2** karya **Start Bootstrap LLC** yang dirilis di bawah **lisensi MIT**. Salinan lengkap lisensi tersedia di [assets/LICENSE-sb-admin-2.txt](assets/LICENSE-sb-admin-2.txt).
