<?php
// Proses hapus customer melalui metode POST.

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

require_login();

// Tolak jika diakses selain metode POST (SPEC bagian 6.3 dan 7).
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    flash_set('danger', 'Permintaan hapus harus dikirim lewat metode POST.');
    redirect('pages/customer_index.php');
}

if (!csrf_verify()) {
    flash_set('danger', 'Sesi form tidak valid. Muat ulang halaman dan coba lagi.');
    redirect('pages/customer_index.php');
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if ($id === false || $id === null || $id <= 0) {
    flash_set('danger', 'ID customer tidak valid.');
    redirect('pages/customer_index.php');
}

$pdo = db();

try {
    // BR-09: Customer yang sudah punya transaksi tidak boleh dihapus.
    $stCek = $pdo->prepare('SELECT COUNT(*) FROM pallet_transactions WHERE customer_id = :id');
    $stCek->execute([':id' => $id]);

    if ((int) $stCek->fetchColumn() > 0) {
        flash_set('danger', 'Customer sudah memiliki transaksi dan tidak dapat dihapus.');
        redirect('pages/customer_index.php');
    }

    $stHapus = $pdo->prepare('DELETE FROM customers WHERE id = :id');
    $stHapus->execute([':id' => $id]);

    if ($stHapus->rowCount() === 0) {
        flash_set('danger', 'Customer tidak ditemukan.');
    } else {
        flash_set('success', 'Customer berhasil dihapus.');
    }
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        flash_set('danger', 'Customer sudah memiliki transaksi dan tidak dapat dihapus.');
    } else {
        flash_set('danger', 'Gagal menghapus customer. Silakan coba lagi.');
    }
}

redirect('pages/customer_index.php');
