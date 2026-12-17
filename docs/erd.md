# Referensi ERD: Database `pallet`

Referensi untuk menggambar ulang **ERD** (*Entity Relationship Diagram*) di Draw.io lalu mengekspornya ke `docs/erd.png`. Semua tabel, kolom, tipe data, dan relasi mengikuti `docs/SPEC.md` bagian 3.

```mermaid
erDiagram
    users ||--o{ pallet_transactions : "mencatat (created_by)"
    customers ||--o{ pallet_transactions : "memiliki (customer_id)"

    users {
        int id PK "INT UNSIGNED, AUTO_INCREMENT, NOT NULL"
        varchar username UK "VARCHAR(50), NOT NULL, uq_users_username"
        varchar password_hash "VARCHAR(255), NOT NULL"
        timestamp created_at "NOT NULL, DEFAULT CURRENT_TIMESTAMP"
    }

    customers {
        int id PK "INT UNSIGNED, AUTO_INCREMENT, NOT NULL"
        varchar nama UK "VARCHAR(100), NOT NULL, uq_customers_nama"
        varchar alamat "VARCHAR(255), NULL"
        varchar kontak "VARCHAR(100), NULL"
        text catatan "TEXT, NULL"
        timestamp created_at "NOT NULL, DEFAULT CURRENT_TIMESTAMP"
        timestamp updated_at "NOT NULL, ON UPDATE CURRENT_TIMESTAMP"
    }

    pallet_transactions {
        int id PK "INT UNSIGNED, AUTO_INCREMENT, NOT NULL"
        int customer_id FK "INT UNSIGNED, NOT NULL -> customers.id (RESTRICT)"
        enum tipe UK "ENUM('keluar','kembali'), NOT NULL, bagian uq_tx_tipe_surat"
        int jumlah "INT, NOT NULL (> 0 divalidasi di PHP)"
        date tanggal "DATE, NOT NULL"
        varchar no_surat_jalan UK "VARCHAR(50), NOT NULL, bagian uq_tx_tipe_surat"
        enum kondisi "ENUM('baik','rusak','hilang'), NULL"
        varchar catatan "VARCHAR(255), NULL"
        int created_by FK "INT UNSIGNED, NOT NULL -> users.id (RESTRICT)"
        timestamp created_at "NOT NULL, DEFAULT CURRENT_TIMESTAMP"
    }
```

## Ringkasan Constraint dan Index untuk Draw.io

- **Relasi 1 ke Banyak (`1 : 0..*`)**
  - `customers.id` -> `pallet_transactions.customer_id` (`fk_tx_customer`, `ON DELETE RESTRICT`)
  - `users.id` -> `pallet_transactions.created_by` (`fk_tx_user`, `ON DELETE RESTRICT`)
- **Unique Key**
  - `users`: `uq_users_username (username)`
  - `customers`: `uq_customers_nama (nama)`
  - `pallet_transactions`: `uq_tx_tipe_surat (tipe, no_surat_jalan)` — unik per pasangan tipe dan nomor surat jalan
- **Index Tambahan**
  - `pallet_transactions`: `idx_tx_customer_tanggal (customer_id, tanggal)` dan `idx_tx_tanggal (tanggal)`
- **Engine & Charset**
  - Database `pallet`, Engine `InnoDB`, Charset `utf8mb4`, Collation `utf8mb4_unicode_ci`
