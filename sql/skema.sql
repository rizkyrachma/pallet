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
