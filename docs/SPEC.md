# SPEC: Spesifikasi Teknis

Acuan teknis untuk `PRD.md`. Jika ada konflik, PRD yang menang.

## 1. Arsitektur

- PHP native (8.x), tanpa framework dan tanpa Composer.
- Alur: browser meminta halaman PHP, halaman memanggil fungsi di `includes/`, fungsi memakai PDO ke MySQL, halaman menampilkan HTML (Bootstrap 5 via CDN).
- Pola halaman form: `GET` menampilkan form, `POST` memproses lalu redirect (Post/Redirect/Get) dengan pesan flash.

## 2. Struktur Folder

```
palet-app/
├── config/
│   ├── app.php               (BASE_URL, UMUR_BATAS_HARI, zona waktu)
│   └── database.php          (fungsi db() mengembalikan PDO)
├── includes/
│   ├── auth.php              (login_user, require_login, logout_user)
│   ├── csrf.php              (csrf_token, csrf_field, csrf_verify)
│   ├── helpers.php           (e, redirect, flash_set, flash_get, format_tanggal, url)
│   ├── pallet.php            (hitung_saldo, hitung_umur_terlama, ambil_rekap)
│   ├── header.php
│   └── footer.php
├── pages/
│   ├── login.php
│   ├── logout.php
│   ├── customer_index.php
│   ├── customer_form.php     (tambah dan ubah)
│   ├── customer_delete.php
│   ├── transaksi_index.php   (riwayat dan filter)
│   ├── transaksi_keluar.php
│   ├── transaksi_kembali.php
│   ├── rekap.php
│   ├── export_rekap.php
│   └── export_transaksi.php
├── sql/
│   ├── skema.sql
│   └── seeder.sql
├── docs/
│   └── erd.png
├── index.php                 (dashboard)
└── README.md
```

## 3. Database

Nama database: `pallet`. Engine InnoDB, charset `utf8mb4`.

### 3.1 `sql/skema.sql`

```sql
CREATE DATABASE IF NOT EXISTS pallet
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pallet;

CREATE TABLE users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username VARCHAR(50) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB;

CREATE TABLE customers (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama VARCHAR(100) NOT NULL,
  alamat VARCHAR(255) NULL,
  kontak VARCHAR(100) NULL,
  catatan TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_customers_nama (nama)
) ENGINE=InnoDB;

CREATE TABLE pallet_transactions (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  customer_id INT UNSIGNED NOT NULL,
  tipe ENUM('keluar','kembali') NOT NULL,
  jumlah INT NOT NULL,
  tanggal DATE NOT NULL,
  no_surat_jalan VARCHAR(50) NOT NULL,
  kondisi ENUM('baik','rusak','hilang') NULL,
  catatan VARCHAR(255) NULL,
  created_by INT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_tx_tipe_surat (tipe, no_surat_jalan),
  KEY idx_tx_customer_tanggal (customer_id, tanggal),
  KEY idx_tx_tanggal (tanggal),
  CONSTRAINT fk_tx_customer FOREIGN KEY (customer_id)
    REFERENCES customers(id) ON DELETE RESTRICT,
  CONSTRAINT fk_tx_user FOREIGN KEY (created_by)
    REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB;
```

Catatan desain:
- Tidak ada kolom saldo. Saldo selalu dihitung dari `pallet_transactions` (BR-01).
- `jumlah` bertipe `INT` bertanda agar perhitungan selisih aman. Nilai wajib lebih dari 0 divalidasi di PHP (BR-02).
- `kondisi` `NULL` untuk transaksi keluar, wajib terisi untuk transaksi kembali (divalidasi di PHP).
- Tidak memakai `CHECK` agar kompatibel dengan berbagai versi MySQL dan MariaDB.

### 3.2 Relasi

`customers` 1 ke banyak `pallet_transactions`. `users` 1 ke banyak `pallet_transactions` (pencatat).

## 4. Konfigurasi

`config/app.php`:
```php
<?php
define('BASE_URL', '/palet-app');      // ubah sesuai nama folder di www atau htdocs
define('UMUR_BATAS_HARI', 30);         // BR-11
date_default_timezone_set('Asia/Jakarta');
```

`config/database.php`:
```php
<?php
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=127.0.0.1;dbname=pallet;charset=utf8mb4';
        $pdo = new PDO($dsn, 'root', '', [      // default Laragon: user root, password kosong
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}
```

## 5. Fungsi Inti (`includes/pallet.php`)

Logika saldo hanya boleh ada di file ini.

```php
<?php
function hitung_saldo(PDO $pdo, int $customerId): int {
    $sql = "SELECT
              COALESCE(SUM(CASE WHEN tipe = 'keluar'  THEN jumlah END), 0)
            - COALESCE(SUM(CASE WHEN tipe = 'kembali' THEN jumlah END), 0)
            FROM pallet_transactions
            WHERE customer_id = :id";
    $st = $pdo->prepare($sql);
    $st->execute([':id' => $customerId]);
    return (int) $st->fetchColumn();
}

// BR-10: FIFO. Return jumlah hari batch keluar tertua yang belum tertutup, atau null jika saldo 0.
function hitung_umur_terlama(PDO $pdo, int $customerId): ?int {
    $st = $pdo->prepare(
        "SELECT tipe, jumlah, tanggal FROM pallet_transactions
         WHERE customer_id = :id ORDER BY tanggal ASC, id ASC"
    );
    $st->execute([':id' => $customerId]);
    $rows = $st->fetchAll();

    $sisaKembali = 0;
    foreach ($rows as $r) {
        if ($r['tipe'] === 'kembali') { $sisaKembali += (int) $r['jumlah']; }
    }
    foreach ($rows as $r) {
        if ($r['tipe'] !== 'keluar') { continue; }
        if ($sisaKembali >= (int) $r['jumlah']) {
            $sisaKembali -= (int) $r['jumlah'];   // batch ini tertutup penuh
            continue;
        }
        $tanggal = new DateTimeImmutable($r['tanggal']);
        $hariIni = new DateTimeImmutable('today');
        return (int) $tanggal->diff($hariIni)->days;  // batch ini masih ada sisa
    }
    return null;
}

// Rekap semua customer: total_keluar, total_kembali, saldo, umur_hari.
function ambil_rekap(PDO $pdo, ?string $cari = null): array { /* query agregasi + loop umur */ }

// Log transaksi satu customer: dipisah menjadi dua daftar (keluar dan kembali) serta dua total, tanpa saldo berjalan.
function ambil_log_customer(PDO $pdo, int $customerId): array { /* 1 query -> pisah keluar & kembali + total masing-masing */ }
```

Pseudocode `ambil_rekap`:
1. Query `customers LEFT JOIN pallet_transactions` dengan `GROUP BY customers.id`, hitung `total_keluar` dan `total_kembali` memakai `SUM(CASE ...)`. Filter `nama LIKE :cari` jika ada.
2. Untuk tiap baris: `saldo = total_keluar - total_kembali`, `umur_hari = saldo > 0 ? hitung_umur_terlama(...) : null`.
3. Tandai `perlu_tindak_lanjut = umur_hari !== null && umur_hari > UMUR_BATAS_HARI`.

## 6. Spesifikasi Halaman

### 6.1 Login (`pages/login.php`)
- Input: `username`, `password`, token CSRF.
- Proses: cari user, `password_verify`, jika berhasil `session_regenerate_id(true)` lalu simpan `user_id` dan `username` di session.
- Error: "Username atau password salah." (pesan sama untuk keduanya).
- Jika sudah login, redirect ke dashboard.

### 6.2 Proteksi
Semua halaman selain `login.php` memanggil `require_login()` di baris awal. Jika belum login, redirect ke login.

### 6.3 Customer
| Halaman | Aturan |
|---|---|
| `customer_index.php` | Tabel: nama, kontak, saldo saat ini, aksi (ubah, hapus). Kolom pencarian nama (Could) |
| `customer_form.php` | Nama wajib dan maksimal 100 karakter, unik. Alamat, kontak, catatan opsional |
| `customer_delete.php` | Hanya `POST` dengan CSRF. Jika punya transaksi, tolak dengan pesan "Customer sudah memiliki transaksi dan tidak dapat dihapus." |

### 6.4 Palet Keluar (`pages/transaksi_keluar.php`)
- Input: `customer_id` (dropdown), `tanggal` (default hari ini), `jumlah`, `catatan`.
- Validasi: customer ada, jumlah bilangan bulat > 0, tanggal valid dan tidak melebihi hari ini.
- Proses: nomor surat jalan dibuat oleh `buat_nomor_surat_jalan()` saat `INSERT` (format `KLR-YYYYMMDD-NNN`), `tipe='keluar'`, `kondisi=NULL`, `created_by` dari session.
- Sukses: flash menampilkan pesan berhasil beserta nomor surat jalan yang dibuat, lalu redirect ke riwayat.

### 6.5 Palet Kembali (`pages/transaksi_kembali.php`)
- Input: sama dengan keluar (tanpa input nomor surat jalan), ditambah `kondisi` (baik, rusak, hilang).
- Validasi tambahan: kondisi harus salah satu dari tiga nilai, `jumlah <= hitung_saldo(customer)`.
- Proses: nomor surat jalan dibuat oleh `buat_nomor_surat_jalan()` saat `INSERT` (format `KBL-YYYYMMDD-NNN`), `tipe='kembali'`, `created_by` dari session.
- Error saldo: "Jumlah kembali (X) melebihi saldo customer (Y)."
- Form menampilkan saldo customer terpilih (info) agar admin tahu batasnya.

### 6.6 Riwayat (`pages/transaksi_index.php`)
- Filter (`GET`): `dari`, `sampai`, `customer_id`, `tipe`. Semua opsional.
- Query dinamis: bangun array kondisi `WHERE` dan array parameter, lalu gabungkan dengan `AND`. Tidak boleh menyambung nilai input langsung ke string SQL.
- Urutan: `tanggal DESC, id DESC`.
- Kolom: tanggal, customer, tipe, jumlah, kondisi, nomor surat jalan, catatan, pencatat.
- Tombol ekspor CSV memakai filter yang sedang aktif.

### 6.7 Rekap (`pages/rekap.php`)
- Kolom: customer, total keluar, total kembali, saldo, umur palet di luar (hari), status.
- Status: "Perlu tindak lanjut" (badge merah) jika umur > `UMUR_BATAS_HARI`, "Normal" jika tidak, "Lunas" jika saldo 0.
- Tombol ekspor CSV.

### 6.8 Dashboard (`index.php`)
- Kartu: total palet di luar (jumlah semua saldo), jumlah customer perlu tindak lanjut, jumlah customer.
- Tabel: 5 customer saldo terbesar, 5 transaksi terbaru.

### 6.9 Ekspor CSV
- Header: `Content-Type: text/csv; charset=utf-8` dan `Content-Disposition: attachment; filename="..."`.
- Tulis BOM UTF-8 (`"\xEF\xBB\xBF"`) di awal agar Excel membaca dengan benar.
- Pakai `fputcsv($out, $baris, ';')`, pemisah titik koma untuk Excel regional Indonesia.
- Nama file: `rekap-palet-YYYYMMDD.csv` dan `riwayat-palet-YYYYMMDD.csv`.

## 7. Keamanan

| Hal | Implementasi |
|---|---|
| SQL injection | PDO prepared statement di seluruh query, `ATTR_EMULATE_PREPARES => false` |
| XSS | Fungsi `e()` pembungkus `htmlspecialchars($s, ENT_QUOTES, 'UTF-8')` untuk semua output |
| CSRF | Token acak di session, disisipkan di semua form `POST`, diverifikasi dengan `hash_equals` |
| Password | `password_hash(PASSWORD_DEFAULT)` dan `password_verify` |
| Session | `session_regenerate_id(true)` saat login, cookie `httponly`, logout menghancurkan session |
| Akses | `require_login()` di semua halaman terproteksi |
| Error | Jangan tampilkan pesan exception mentah ke pengguna, tampilkan pesan umum |
| Aksi berbahaya | Hapus hanya lewat `POST`, tidak pernah lewat link `GET` |

## 8. Pesan Standar

| Situasi | Pesan |
|---|---|
| Field wajib kosong | "[Nama field] wajib diisi." |
| Jumlah tidak valid | "Jumlah harus berupa bilangan bulat lebih dari 0." |
| Tanggal masa depan | "Tanggal tidak boleh melebihi hari ini." |
| Kembali melebihi saldo | "Jumlah kembali (X) melebihi saldo customer (Y)." |
| Token tidak valid | "Sesi form tidak valid. Muat ulang halaman dan coba lagi." |

## 9. Data Contoh (`sql/seeder.sql`)

- 1 user admin. Hash dibuat dengan `php -r "echo password_hash('admin123', PASSWORD_DEFAULT);"`, tempel ke seeder. Tulis kredensial di README (khusus demo).
- 5 customer dengan nama fiktif.
- Sekitar 20 transaksi memakai `DATE_SUB(CURDATE(), INTERVAL n DAY)` agar umur palet tetap relevan kapan pun dijalankan.
- Nomor surat jalan di seeder memakai format yang sama (`KLR-YYYYMMDD-NNN` dan `KBL-YYYYMMDD-NNN`).
- Wajib mencakup:
  1. Customer dengan saldo 0 (lunas).
  2. Customer dengan batch keluar lebih dari 30 hari belum kembali.
  3. Transaksi kembali dengan kondisi baik, rusak, dan hilang.
  4. Customer tanpa transaksi sama sekali.
  5. Kembali sebagian yang membuat FIFO menutup sebagian batch.

## 10. Kasus Uji

| ID | Skenario | Hasil yang diharapkan |
|---|---|---|
| TC-01 | Akses halaman terproteksi tanpa login | Redirect ke login |
| TC-02 | Login dengan password salah | Pesan error, tidak masuk |
| TC-03 | Tambah customer dengan nama sama | Ditolak, nama harus unik |
| TC-04 | Hapus customer yang punya transaksi | Ditolak dengan pesan |
| TC-05 | Keluar 100 palet untuk customer baru | Saldo menjadi 100 |
| TC-06 | Keluar dengan jumlah 0 atau negatif atau huruf | Ditolak |
| TC-07 | Keluar dengan tanggal besok | Ditolak |
| TC-08 | Dua transaksi keluar di tanggal sama | Menghasilkan nomor berurutan, -001 lalu -002 |
| TC-09 | Kembali 40 baik dari saldo 100 | Saldo menjadi 60 |
| TC-10 | Kembali 61 dari saldo 60 | Ditolak dengan pesan saldo |
| TC-11 | Kembali 5 rusak dan 5 hilang | Saldo berkurang 10, kondisi tersimpan |
| TC-12 | FIFO: keluar 10 (40 hari lalu), keluar 10 (5 hari lalu), kembali 10 | Umur terlama 5 hari |
| TC-13 | Filter riwayat dengan semua kombinasi | Hasil sesuai, tidak error |
| TC-14 | Input `<script>alert(1)</script>` di catatan | Tampil sebagai teks, tidak dieksekusi |
| TC-15 | Input `' OR 1=1 --` di pencarian | Diperlakukan sebagai teks biasa |
| TC-16 | Kirim form tanpa token CSRF | Ditolak |
| TC-17 | Ekspor CSV dibuka di Excel | Kolom terpisah rapi, karakter benar |
| TC-18 | Customer dengan keluar 100 dan kembali 40 (kondisi baik) | Tabel keluar: 1 baris dan total 100. Tabel kembali: 1 baris, kondisi Baik, total 40. Kartu saldo: 60 |

## 11. Definition of Done

- [ ] Semua FR Must lolos kasus uji terkait.
- [ ] Tidak ada query yang menyambung input langsung ke string SQL.
- [ ] Semua output di-escape.
- [ ] README berisi cara instal (Laragon dan XAMPP), ERD, asumsi dan alasan, struktur folder, akun demo.
- [ ] Seeder bisa di-import di database kosong tanpa error.
- [ ] Penulis lolos simulasi interview 15 menit tanpa AI.
