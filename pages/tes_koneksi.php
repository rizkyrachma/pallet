<?php
// HAPUS SEBELUM KIRIM: halaman sementara untuk menguji koneksi database (T-03).

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

try {
    $pdo = db();
    $st = $pdo->prepare('SELECT 1');
    $st->execute();
    $hasil = (string) $st->fetchColumn();
    echo 'Koneksi database berhasil. Hasil SELECT 1 = ' . htmlspecialchars($hasil, ENT_QUOTES, 'UTF-8');
} catch (PDOException $e) {
    http_response_code(500);
    echo 'Koneksi database gagal. Periksa apakah MySQL menyala dan konfigurasi di config/database.php sudah benar.';
}
