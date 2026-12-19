# PRD: Aplikasi Pencatatan Palet Keluar dan Kembali per Customer

| Item | Isi |
|---|---|
| Versi | 1.0 (baseline, ubah hanya lewat bagian "Kontrol Perubahan") |
| Konteks | Tugas seleksi PT Demak Indah Kencana, batas pengerjaan 3 hari |
| Stack | PHP native, MySQL (PDO), Bootstrap 5 (CDN), session PHP, Laragon |
| Dokumen terkait | `SPEC.md` (teknis), `PLAN.md` (rencana), `TASKS.md` (daftar kerja) |

> Catatan: studi kasus ini adalah skenario rekaan berdasarkan model bisnis sewa palet. Bukan data internal perusahaan.

---

## 1. Ringkasan

Aplikasi web sederhana untuk mencatat palet yang keluar ke customer dan yang kembali dari customer, lalu menghitung saldo palet per customer secara otomatis dari riwayat transaksi.

## 2. Latar Belakang dan Masalah

Perusahaan penyewaan palet kayu melayani beberapa customer industri barang konsumen. Palet adalah aset yang berputar, jadi perusahaan harus selalu tahu berapa palet yang masih ada di tiap customer.

Jika pencatatan masih manual (buku atau spreadsheet terpisah), masalah yang muncul:

1. Saldo palet customer sulit dipastikan karena dihitung manual dari banyak surat jalan.
2. Selisih data mudah terjadi, misalnya jumlah kembali lebih besar dari jumlah yang pernah dikirim.
3. Palet yang lama berada di customer tidak terpantau, padahal berpengaruh pada penagihan dan ketersediaan aset.
4. Palet rusak atau hilang tidak tercatat per transaksi, sehingga sulit ditelusuri.
5. Membuat rekap untuk atasan atau customer memakan waktu.

## 3. Tujuan dan Ukuran Keberhasilan

| Tujuan | Ukuran keberhasilan |
|---|---|
| Saldo akurat | Saldo selalu sama dengan total keluar dikurangi total kembali, tanpa angka yang diinput manual |
| Tidak ada selisih | Transaksi kembali yang melebihi saldo selalu ditolak |
| Riwayat bisa diaudit | Setiap transaksi punya nomor surat jalan, tanggal, dan pencatat |
| Palet lama terdeteksi | Customer dengan palet di luar lebih dari batas hari tampil di rekap dan dashboard |
| Mudah dijalankan reviewer | Bisa jalan di Laragon atau XAMPP hanya dengan import SQL dan menyesuaikan `config/database.php` |
| Bisa dijelaskan | Semua kode bisa dijelaskan dan diubah penulis tanpa AI dalam 15 menit |

## 4. Pengguna

Satu peran: **Admin** (staf gudang atau operasional). Admin mencatat transaksi, melihat rekap, dan mengekspor laporan.

## 5. Ruang Lingkup

### 5.1 Wajib (Must)
Login admin, CRUD customer, catat palet keluar, catat palet kembali dengan kondisi, validasi saldo, riwayat transaksi dengan filter, rekap saldo dan umur palet di luar, data contoh (seeder), README lengkap.

### 5.2 Sebaiknya Ada (Should)
Dashboard ringkas, ekspor CSV, proteksi CSRF.

### 5.3 Jika Waktu Ada (Could)
Pencarian customer, pagination riwayat, video demo, deploy.

### 5.4 Tidak Dibuat (Won't, v1)
Tarif dan tagihan sewa, banyak jenis atau ukuran palet, banyak lokasi per customer, hak akses bertingkat, edit atau hapus transaksi, notifikasi, API, aplikasi mobile, penanganan transaksi bersamaan.

## 6. Aturan Bisnis

| Kode | Aturan | Alasan |
|---|---|---|
| BR-01 | Saldo customer dihitung dari transaksi (keluar dikurangi kembali), tidak disimpan sebagai kolom | Menghindari selisih antara angka dan riwayat |
| BR-02 | Jumlah transaksi harus bilangan bulat lebih dari 0 | Mencegah data tidak masuk akal |
| BR-03 | Jumlah kembali tidak boleh melebihi saldo customer saat ini | Palet yang belum pernah keluar tidak bisa kembali |
| BR-04 | Transaksi kembali wajib punya kondisi: baik, rusak, atau hilang. Ketiganya mengurangi saldo | Palet rusak atau hilang tidak lagi berada di customer, tetapi harus bisa ditelusuri |
| BR-05 | Transaksi keluar tidak punya kondisi (kolom kosong) | Kondisi hanya relevan saat palet kembali |
| BR-06 | Nomor surat jalan dibuat otomatis oleh sistem dengan format KLR-YYYYMMDD-NNN (keluar) dan KBL-YYYYMMDD-NNN (kembali), unik per tipe
| BR-07 | Tanggal transaksi tidak boleh lebih dari hari ini | Mencegah data masa depan |
| BR-08 | Transaksi tidak bisa diedit atau dihapus (append-only) | Menjaga jejak audit dan mencegah saldo menjadi negatif |
| BR-09 | Customer yang sudah punya transaksi tidak bisa dihapus | Menjaga integritas data |
| BR-10 | Umur palet di luar dihitung dengan metode FIFO: palet kembali menutup palet keluar paling lama lebih dulu. Umur adalah jumlah hari sejak tanggal batch keluar tertua yang belum tertutup | Metode sederhana yang masuk akal untuk penagihan |
| BR-11 | Customer dianggap "perlu ditindaklanjuti" jika umur lebih dari 30 hari. Batas disimpan di satu konstanta | Angka asumsi, mudah diubah |
| BR-12 | Satu jenis palet dan satu lokasi per customer | Membatasi cakupan agar selesai dalam 3 hari |

## 7. Kebutuhan Fungsional

| ID | Kebutuhan | Prioritas | Aturan terkait |
|---|---|---|---|
| FR-01 | Admin login dan logout. Halaman selain login hanya bisa diakses setelah login | Must | |
| FR-02 | Admin menambah, melihat, mengubah, dan menghapus customer | Must | BR-09 |
| FR-03 | Admin mencatat palet keluar (customer, tanggal, jumlah, (nomor dibuat otomatis), catatan) | Must | BR-02, 06, 07 |
| FR-04 | Admin mencatat palet kembali (ditambah kondisi) dan sistem menolak jika melebihi saldo | Must | BR-02 sampai 07 |
| FR-05 | Admin melihat riwayat transaksi, bisa difilter tanggal, customer, dan tipe | Must | |
| FR-06 | Admin melihat rekap per customer: total keluar, total kembali, saldo, umur palet di luar | Must | BR-01, 10, 11 |
| FR-07 | Dashboard: total palet di luar, jumlah customer perlu tindak lanjut, 5 customer saldo terbesar, 5 transaksi terbaru | Should | |
| FR-08 | Ekspor rekap dan riwayat (sesuai filter) ke CSV | Should | |
| FR-09 | Semua form punya token CSRF | Should | |
| FR-10 | Data contoh tersedia melalui `sql/seeder.sql` | Must | |
| FR-11 | Konfirmasi lewat modal sebelum menyimpan, mengubah, atau menghapus data (customer dan transaksi) | Should | BR-08 |
| FR-12 | Halaman detail customer: ringkasan (saldo, total keluar, total kembali, umur palet) dan dua tabel log terpisah, log palet keluar dan log palet kembali, masing-masing dengan total | Should | BR-01, BR-10 |

## 8. Kebutuhan Non-Fungsional

| ID | Kebutuhan |
|---|---|
| NFR-01 | Semua query memakai PDO prepared statement |
| NFR-02 | Semua output ke HTML di-escape dengan `htmlspecialchars` |
| NFR-03 | Password disimpan dengan `password_hash` |
| NFR-04 | Tampilan bisa dipakai di layar laptop dan ponsel (Bootstrap responsif) |
| NFR-05 | Berjalan di PHP 8.x dan MySQL atau MariaDB tanpa fitur khusus versi tertentu |
| NFR-06 | Tidak bergantung pada alamat `.test` Laragon, memakai satu konstanta `BASE_URL` |
| NFR-07 | Satu halaman satu file dengan tujuan jelas, logika saldo hanya di `includes/pallet.php` |

## 9. Asumsi dan Alasan (bahan README)

| Asumsi | Alasan |
|---|---|
| PHP native tanpa framework | Kode lebih sedikit konsep dan mudah dijelaskan saat interview tanpa AI |
| Satu peran admin | Hak akses bertingkat di luar cakupan 3 hari |
| Transaksi append-only | Audit lebih kuat dan validasi saldo lebih sederhana |
| Satu jenis palet dan satu lokasi per customer | Cakupan realistis, struktur data siap dikembangkan |
| Batas 30 hari | Angka awal, bisa diubah sesuai kebijakan perusahaan |
| Ekspor CSV dengan pemisah titik koma | Agar terbuka rapi di Excel dengan pengaturan regional Indonesia |
| Nomor surat jalan dibuat otomatis, alasan: mencegah salah ketik dan duplikat | 

## 10. Risiko

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Waktu habis di fitur tambahan | Inti belum rapi | Kerjakan urutan di `TASKS.md`, fitur Should dan Could dikerjakan terakhir |
| Kode dari AI tidak dipahami | Gagal di sesi ubah fitur | Cek paham di tiap task dan simulasi 15 menit |
| Reviewer sulit menjalankan | Tidak bisa menilai | README jelas, SQL siap import, video demo |
| Dua admin input bersamaan bisa membuat saldo tidak konsisten | Data salah pada kondisi langka | Dicatat sebagai batasan, solusi: transaksi database dan penguncian baris |

## 11. Kontrol Perubahan (Anti-Melenceng)

1. Fitur di luar bagian 5.1 sampai 5.3 **tidak dikerjakan** selama masa tugas. Catat saja di bagian 12.
2. Perubahan aturan bisnis (BR) hanya boleh jika ada alasan tertulis di sini, bukan di tengah coding.
3. Jika waktu mepet, buang dari bawah: Could, lalu Should, urutan di `PLAN.md`. Jangan pernah membuang validasi saldo, keamanan dasar, atau README.

## 12. Pengembangan Lanjutan (Backlog)

Tarif dan tagihan sewa, banyak jenis palet, banyak lokasi per customer, peran pengguna, koreksi transaksi lewat pembatalan (void), penanganan transaksi bersamaan, notifikasi palet lama di luar, laporan PDF.
