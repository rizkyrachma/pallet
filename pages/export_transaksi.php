<?php
// Proses ekspor riwayat transaksi palet ke file CSV sesuai filter aktif.

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();

// Ambil nilai filter dari query string (GET) yang sama dengan halaman riwayat.
$dari = trim((string) ($_GET['dari'] ?? ''));
$sampai = trim((string) ($_GET['sampai'] ?? ''));
$customerId = trim((string) ($_GET['customer_id'] ?? ''));
$tipe = trim((string) ($_GET['tipe'] ?? ''));

$errors = [];
$kondisi = [];
$params = [];

if ($dari !== '') {
    $dtDari = DateTimeImmutable::createFromFormat('Y-m-d', $dari);
    if (!$dtDari || $dtDari->format('Y-m-d') !== $dari) {
        $errors[] = 'Format tanggal "Dari" tidak valid.';
    } else {
        $kondisi[] = 't.tanggal >= :dari';
        $params[':dari'] = $dari;
    }
}

if ($sampai !== '') {
    $dtSampai = DateTimeImmutable::createFromFormat('Y-m-d', $sampai);
    if (!$dtSampai || $dtSampai->format('Y-m-d') !== $sampai) {
        $errors[] = 'Format tanggal "Sampai" tidak valid.';
    } else {
        $kondisi[] = 't.tanggal <= :sampai';
        $params[':sampai'] = $sampai;
    }
}

if ($customerId !== '') {
    $customerIdValid = filter_var($customerId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($customerIdValid === false) {
        $errors[] = 'Filter customer tidak valid.';
    } else {
        $kondisi[] = 't.customer_id = :customer_id';
        $params[':customer_id'] = $customerIdValid;
    }
}

if ($tipe !== '') {
    if (!in_array($tipe, ['keluar', 'kembali'], true)) {
        $errors[] = 'Filter tipe transaksi tidak valid.';
    } else {
        $kondisi[] = 't.tipe = :tipe';
        $params[':tipe'] = $tipe;
    }
}

if (!empty($errors)) {
    flash_set('danger', $errors[0]);
    redirect('pages/transaksi_index.php');
}

$sql = "SELECT
            t.tanggal,
            c.nama AS customer_nama,
            t.tipe,
            t.jumlah,
            t.kondisi,
            t.no_surat_jalan,
            t.catatan,
            u.username AS pencatat
        FROM pallet_transactions t
        JOIN customers c ON c.id = t.customer_id
        JOIN users u ON u.id = t.created_by";

if (!empty($kondisi)) {
    $sql .= ' WHERE ' . implode(' AND ', $kondisi);
}

$sql .= ' ORDER BY t.tanggal DESC, t.id DESC';

try {
    $pdo = db();
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $transaksi = $st->fetchAll();
} catch (PDOException $e) {
    flash_set('danger', 'Gagal mengekspor riwayat transaksi.');
    redirect('pages/transaksi_index.php');
}

$namaFile = 'riwayat-palet-' . date('Ymd') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $namaFile . '"');

$out = fopen('php://output', 'w');
// Tulis BOM UTF-8 agar Excel membaca karakter UTF-8 dengan benar.
fwrite($out, "\xEF\xBB\xBF");

fputcsv($out, [
    'Tanggal',
    'Customer',
    'Tipe',
    'Jumlah',
    'Kondisi',
    'No. Surat Jalan',
    'Catatan',
    'Pencatat',
], ';');

foreach ($transaksi as $t) {
    fputcsv($out, [
        $t['tanggal'],
        $t['customer_nama'],
        $t['tipe'] === 'keluar' ? 'Keluar' : 'Kembali',
        (int) $t['jumlah'],
        $t['kondisi'] !== null && $t['kondisi'] !== '' ? ucfirst($t['kondisi']) : '-',
        $t['no_surat_jalan'],
        $t['catatan'] !== null && $t['catatan'] !== '' ? $t['catatan'] : '-',
        $t['pencatat'],
    ], ';');
}

fclose($out);
exit;
