<?php
// HAPUS SEBELUM KIRIM: halaman sementara untuk menguji koneksi database (T-03) dan layout/navbar (T-04).

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

$judulHalaman = 'Tes Koneksi & Layout';
$pesanHasil = '';

try {
    $pdo = db();
    $st = $pdo->prepare('SELECT 1');
    $st->execute();
    $hasil = (string) $st->fetchColumn();
    $pesanHasil = 'Koneksi database berhasil. Hasil SELECT 1 = ' . $hasil;
    flash_set('success', 'Pesan flash berhasil tampil dari header.php.');
} catch (PDOException $e) {
    http_response_code(500);
    $pesanHasil = 'Koneksi database gagal. Periksa apakah MySQL menyala dan konfigurasi di config/database.php sudah benar.';
    flash_set('danger', 'Gagal terhubung ke database.');
}

require __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <div class="card-body">
        <h1 class="h4 mb-3">Halaman Tes Sementara</h1>
        <p class="mb-2"><?= e($pesanHasil) ?></p>
        <p class="text-muted mb-0">Contoh format_tanggal('2026-03-05'): <strong><?= e(format_tanggal('2026-03-05')) ?></strong></p>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
