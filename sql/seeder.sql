-- Data contoh (seeder) untuk aplikasi pencatatan palet (SPEC bagian 9).
-- Jalankan file ini setelah mengimport sql/skema.sql pada database kosong.
--
-- PENTING sebelum import:
-- 1. Buat hash password admin lewat terminal:
--    php -r "echo password_hash('admin123', PASSWORD_DEFAULT);"
-- 2. Ganti placeholder 'GANTI_DENGAN_HASIL_PASSWORD_HASH' di bawah dengan hasil hash tersebut.

USE pallet;

-- =============================================================================
-- 1. User Admin Awal (1 user)
-- =============================================================================
INSERT INTO users (id, username, password_hash) VALUES
(1, 'admin', '$2y$10$fX5gxdy4sQdPVRtaX94BkO2WT/tA.Zep.8wYKXfPLbogFG3uwkASi');

-- =============================================================================
-- 2. Data Customer Fiktif (5 customer)
-- =============================================================================
INSERT INTO customers (id, nama, alamat, kontak, catatan) VALUES
(1, 'PT Sinar Pangan Nusantara',  'Jl. Industri Raya No. 12, Semarang',  '0812-3401-1001 (Budi)',  'Kasus 1: saldo 0 (lunas)'),
(2, 'PT Karya Minuman Segar',     'Jl. Kawasan Terboyo Blok B4, Demak',  '0812-3402-2002 (Sari)',  'Kasus 2 & 5: batch > 30 hari tertutup sebagian'),
(3, 'PT Jaya Kemasan Prima',      'Jl. Kaligawe KM 8, Semarang',         '0813-3403-3003 (Andi)',  'Kasus 3 & 5: kondisi baik/rusak/hilang + FIFO lintas batch'),
(4, 'CV Mandiri Distribusi Jaya', 'Jl. Lingkar Demak No. 45, Demak',     '0813-3404-4004 (Rina)',  'Kasus 2 & 5: batch pertama lunas, batch kedua > 30 hari'),
(5, 'PT Cahaya Logistik Baru',    'Jl. Pelabuhan Tanjung Emas No. 9',    '0815-3405-5005 (Dedi)',  'Kasus 4: customer baru tanpa transaksi');

-- =============================================================================
-- 3. Data Transaksi Palet (20 transaksi, tanggal relatif terhadap hari ini)
--    Memakai DATE_SUB(CURDATE(), INTERVAL n DAY) agar umur FIFO selalu relevan.
--    Nomor surat jalan mengikuti format BR-06: KLR-YYYYMMDD-NNN / KBL-YYYYMMDD-NNN.
-- =============================================================================
INSERT INTO pallet_transactions
    (customer_id, tipe, jumlah, tanggal, no_surat_jalan, kondisi, catatan, created_by)
VALUES
-- -----------------------------------------------------------------------------
-- KASUS 1: Customer dengan saldo 0 / Lunas (PT Sinar Pangan Nusantara, id = 1)
-- Total keluar = 75, total kembali = 75, saldo = 0, umur = NULL (Lunas)
-- -----------------------------------------------------------------------------
(1, 'keluar',  40, DATE_SUB(CURDATE(), INTERVAL 45 DAY), CONCAT('KLR-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 45 DAY), '%Y%m%d'), '-001'), NULL,   'Pengiriman rutin periode pertama', 1),
(1, 'kembali', 40, DATE_SUB(CURDATE(), INTERVAL 30 DAY), CONCAT('KBL-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 30 DAY), '%Y%m%d'), '-001'), 'baik', 'Pengembalian penuh periode pertama', 1),
(1, 'keluar',  35, DATE_SUB(CURDATE(), INTERVAL 20 DAY), CONCAT('KLR-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 20 DAY), '%Y%m%d'), '-001'), NULL,   'Pengiriman rutin periode kedua', 1),
(1, 'kembali', 35, DATE_SUB(CURDATE(), INTERVAL 10 DAY), CONCAT('KBL-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 10 DAY), '%Y%m%d'), '-001'), 'baik', 'Pengembalian penuh periode kedua', 1),

-- -----------------------------------------------------------------------------
-- KASUS 2 & 5: Batch keluar > 30 hari belum kembali + kembali sebagian
-- (PT Karya Minuman Segar, id = 2)
-- Total keluar = 125, total kembali = 40, saldo = 85
-- FIFO: 40 kembali menutup sebagian batch 50 hari lalu (sisa 20 dari 60) -> umur = 50 hari (Perlu tindak lanjut)
-- -----------------------------------------------------------------------------
(2, 'keluar',  60, DATE_SUB(CURDATE(), INTERVAL 50 DAY), CONCAT('KLR-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 50 DAY), '%Y%m%d'), '-001'), NULL,   'Pengiriman batch awal minuman kemasan', 1),
(2, 'keluar',  40, DATE_SUB(CURDATE(), INTERVAL 38 DAY), CONCAT('KLR-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 38 DAY), '%Y%m%d'), '-001'), NULL,   'Tambahan pengiriman akhir bulan', 1),
(2, 'kembali', 30, DATE_SUB(CURDATE(), INTERVAL 28 DAY), CONCAT('KBL-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 28 DAY), '%Y%m%d'), '-001'), 'baik', 'Pengembalian sebagian tahap 1', 1),
(2, 'keluar',  25, DATE_SUB(CURDATE(), INTERVAL 15 DAY), CONCAT('KLR-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 15 DAY), '%Y%m%d'), '-001'), NULL,   'Pengiriman reguler', 1),
(2, 'kembali', 10, DATE_SUB(CURDATE(), INTERVAL 5 DAY),  CONCAT('KBL-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 5 DAY),  '%Y%m%d'), '-001'), 'baik', 'Pengembalian sebagian tahap 2', 1),

-- -----------------------------------------------------------------------------
-- KASUS 3 & 5: Kembali dengan kondisi baik, rusak, dan hilang + FIFO menutup penuh
-- batch 1 lalu sebagian batch 2 (PT Jaya Kemasan Prima, id = 3)
-- Total keluar = 100, total kembali = 45 (35 baik + 5 rusak + 5 hilang), saldo = 55
-- FIFO: 45 menutup penuh batch 42 hari lalu (30), sisa 15 menutup sebagian batch 22 hari lalu (50) -> umur = 22 hari (Normal)
-- -----------------------------------------------------------------------------
(3, 'keluar',  30, DATE_SUB(CURDATE(), INTERVAL 42 DAY), CONCAT('KLR-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 42 DAY), '%Y%m%d'), '-001'), NULL,     'Pengiriman karton batch 1', 1),
(3, 'keluar',  50, DATE_SUB(CURDATE(), INTERVAL 22 DAY), CONCAT('KLR-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 22 DAY), '%Y%m%d'), '-001'), NULL,     'Pengiriman karton batch 2', 1),
(3, 'kembali', 35, DATE_SUB(CURDATE(), INTERVAL 18 DAY), CONCAT('KBL-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 18 DAY), '%Y%m%d'), '-001'), 'baik',   'Pengembalian palet kondisi layak pakai', 1),
(3, 'kembali',  5, DATE_SUB(CURDATE(), INTERVAL 12 DAY), CONCAT('KBL-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 12 DAY), '%Y%m%d'), '-001'), 'rusak',  'Papan palet patah saat bongkar muat', 1),
(3, 'kembali',  5, DATE_SUB(CURDATE(), INTERVAL 8 DAY),  CONCAT('KBL-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 8 DAY),  '%Y%m%d'), '-001'), 'hilang', 'Berita acara kehilangan gudang customer', 1),
(3, 'keluar',  20, DATE_SUB(CURDATE(), INTERVAL 3 DAY),  CONCAT('KLR-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 3 DAY),  '%Y%m%d'), '-001'), NULL,     'Pengiriman tambahan minggu ini', 1),

-- -----------------------------------------------------------------------------
-- KASUS 2 & 5 (variasi): FIFO menutup penuh batch 1 (48 hari), menyisakan sebagian
-- batch 2 (35 hari > 30 hari) (CV Mandiri Distribusi Jaya, id = 4)
-- Total keluar = 90, total kembali = 30 (25 baik + 5 rusak), saldo = 60
-- FIFO: 30 menutup penuh batch 48 hari lalu (20), sisa 10 menutup sebagian batch 35 hari lalu (40) -> umur = 35 hari (Perlu tindak lanjut)
-- -----------------------------------------------------------------------------
(4, 'keluar',  20, DATE_SUB(CURDATE(), INTERVAL 48 DAY), CONCAT('KLR-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 48 DAY), '%Y%m%d'), '-001'), NULL,    'Pengiriman perdana gudang barat', 1),
(4, 'keluar',  40, DATE_SUB(CURDATE(), INTERVAL 35 DAY), CONCAT('KLR-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 35 DAY), '%Y%m%d'), '-001'), NULL,    'Pengiriman stok distribusi bulanan', 1),
(4, 'kembali', 25, DATE_SUB(CURDATE(), INTERVAL 20 DAY), CONCAT('KBL-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 20 DAY), '%Y%m%d'), '-001'), 'baik',  'Pengembalian armada pengiriman', 1),
(4, 'keluar',  30, DATE_SUB(CURDATE(), INTERVAL 6 DAY),  CONCAT('KLR-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 6 DAY),  '%Y%m%d'), '-001'), NULL,    'Pengiriman stok baru', 1),
(4, 'kembali',  5, DATE_SUB(CURDATE(), INTERVAL 1 DAY),  CONCAT('KBL-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 1 DAY),  '%Y%m%d'), '-001'), 'rusak', 'Balok tengah palet retak', 1);

-- -----------------------------------------------------------------------------
-- KASUS 4: Customer tanpa transaksi sama sekali (PT Cahaya Logistik Baru, id = 5)
-- Tidak ada baris di pallet_transactions -> saldo = 0, umur = NULL (Lunas)
-- -----------------------------------------------------------------------------
