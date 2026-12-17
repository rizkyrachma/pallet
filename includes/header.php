<?php
// Bagian atas halaman HTML dan navigasi Bootstrap.

$judulTampil = isset($judulHalaman) && $judulHalaman !== '' ? $judulHalaman . ' - Pencatatan Palet' : 'Pencatatan Palet';
$halamanAktif = basename($_SERVER['SCRIPT_NAME'] ?? '');
$flash = flash_get();
$tipeAlertValid = ['success', 'danger', 'warning', 'info'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judulTampil) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php if (empty($sembunyikanNavbar)): ?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="<?= e(url('index.php')) ?>">Palet App</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuUtama" aria-controls="menuUtama" aria-expanded="false" aria-label="Buka navigasi">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menuUtama">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link<?= $halamanAktif === 'index.php' ? ' active' : '' ?>" href="<?= e(url('index.php')) ?>">Dashboard</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link<?= str_starts_with($halamanAktif, 'customer_') ? ' active' : '' ?>" href="<?= e(url('pages/customer_index.php')) ?>">Customer</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link<?= $halamanAktif === 'transaksi_keluar.php' ? ' active' : '' ?>" href="<?= e(url('pages/transaksi_keluar.php')) ?>">Palet Keluar</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link<?= $halamanAktif === 'transaksi_kembali.php' ? ' active' : '' ?>" href="<?= e(url('pages/transaksi_kembali.php')) ?>">Palet Kembali</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link<?= $halamanAktif === 'transaksi_index.php' ? ' active' : '' ?>" href="<?= e(url('pages/transaksi_index.php')) ?>">Riwayat</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link<?= $halamanAktif === 'rekap.php' ? ' active' : '' ?>" href="<?= e(url('pages/rekap.php')) ?>">Rekap</a>
                </li>
            </ul>
            <ul class="navbar-nav ms-auto">
                <?php if (!empty($_SESSION['username'])): ?>
                    <li class="nav-item">
                        <span class="navbar-text me-3"><?= e($_SESSION['username']) ?></span>
                    </li>
                <?php endif; ?>
                <li class="nav-item">
                    <a class="nav-link" href="<?= e(url('pages/logout.php')) ?>">Logout</a>
                </li>
            </ul>
        </div>
    </div>
</nav>
<?php endif; ?>

<main class="container py-4">
<?php if ($flash !== null): ?>
    <?php $tipeAlert = in_array($flash['tipe'], $tipeAlertValid, true) ? $flash['tipe'] : 'info'; ?>
    <div class="alert alert-<?= e($tipeAlert) ?> alert-dismissible fade show" role="alert">
        <?= e($flash['pesan']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
<?php endif; ?>
