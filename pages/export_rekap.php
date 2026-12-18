<?php
// Proses ekspor data rekap palet per customer ke file CSV.

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/pallet.php';

require_login();

try {
    $pdo = db();
    $rekap = ambil_rekap($pdo);
} catch (PDOException $e) {
    flash_set('danger', 'Gagal mengekspor data rekap palet.');
    redirect('pages/rekap.php');
}

$namaFile = 'rekap-palet-' . date('Ymd') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $namaFile . '"');

$out = fopen('php://output', 'w');
// Tulis BOM UTF-8 agar Excel membaca karakter UTF-8 dengan benar.
fwrite($out, "\xEF\xBB\xBF");

fputcsv($out, [
    'Customer',
    'Total Keluar',
    'Total Kembali',
    'Saldo',
    'Umur Palet di Luar (Hari)',
    'Status',
], ';');

foreach ($rekap as $r) {
    if ($r['saldo'] === 0) {
        $status = 'Lunas';
    } elseif ($r['perlu_tindak_lanjut']) {
        $status = 'Perlu tindak lanjut';
    } else {
        $status = 'Normal';
    }

    fputcsv($out, [
        $r['nama'],
        $r['total_keluar'],
        $r['total_kembali'],
        $r['saldo'],
        $r['umur_hari'] !== null ? $r['umur_hari'] : '-',
        $status,
    ], ';');
}

fclose($out);
exit;
