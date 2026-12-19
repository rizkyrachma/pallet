<?php
// Bagian atas halaman HTML dengan layout SB Admin 2 (Bootstrap 4.6): sidebar, topbar, dan pesan flash.

$judulTampil = isset($judulHalaman) && $judulHalaman !== '' ? $judulHalaman . ' - Palet App' : 'Palet App';
$halamanAktif = basename($_SERVER['SCRIPT_NAME'] ?? '');
$flash = flash_get();
$tipeAlertValid = ['success', 'danger', 'warning', 'info'];
$namaUser = !empty($_SESSION['username']) ? (string) $_SESSION['username'] : 'Admin';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title><?= e($judulTampil) ?></title>
    <link href="<?= e(url('assets/vendor/fontawesome-free/css/all.min.css')) ?>" rel="stylesheet" type="text/css">
    <link href="<?= e(url('assets/css/sb-admin-2.min.css')) ?>" rel="stylesheet">
    <link href="<?= e(url('assets/css/custom.css')) ?>" rel="stylesheet">
</head>
<body id="page-top">

<div id="wrapper">
    <!-- Sidebar -->
    <ul class="navbar-nav bg-gradient-primary sidebar sidebar-dark accordion" id="accordionSidebar">
        <a class="sidebar-brand d-flex align-items-center justify-content-center" href="<?= e(url('index.php')) ?>">
            <div class="sidebar-brand-icon">
                <i class="fas fa-boxes"></i>
            </div>
            <div class="sidebar-brand-text mx-3">Palet App</div>
        </a>

        <hr class="sidebar-divider my-0">

        <li class="nav-item<?= $halamanAktif === 'index.php' ? ' active' : '' ?>">
            <a class="nav-link" href="<?= e(url('index.php')) ?>">
                <i class="fas fa-fw fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>
        </li>

        <hr class="sidebar-divider">

        <li class="nav-item<?= str_starts_with($halamanAktif, 'customer_') ? ' active' : '' ?>">
            <a class="nav-link" href="<?= e(url('pages/customer_index.php')) ?>">
                <i class="fas fa-fw fa-building"></i>
                <span>Customer</span>
            </a>
        </li>

        <li class="nav-item<?= $halamanAktif === 'transaksi_keluar.php' ? ' active' : '' ?>">
            <a class="nav-link" href="<?= e(url('pages/transaksi_keluar.php')) ?>">
                <i class="fas fa-fw fa-arrow-circle-up"></i>
                <span>Palet Keluar</span>
            </a>
        </li>

        <li class="nav-item<?= $halamanAktif === 'transaksi_kembali.php' ? ' active' : '' ?>">
            <a class="nav-link" href="<?= e(url('pages/transaksi_kembali.php')) ?>">
                <i class="fas fa-fw fa-arrow-circle-down"></i>
                <span>Palet Kembali</span>
            </a>
        </li>

        <li class="nav-item<?= $halamanAktif === 'transaksi_index.php' ? ' active' : '' ?>">
            <a class="nav-link" href="<?= e(url('pages/transaksi_index.php')) ?>">
                <i class="fas fa-fw fa-history"></i>
                <span>Riwayat</span>
            </a>
        </li>

        <li class="nav-item<?= $halamanAktif === 'rekap.php' ? ' active' : '' ?>">
            <a class="nav-link" href="<?= e(url('pages/rekap.php')) ?>">
                <i class="fas fa-fw fa-clipboard-list"></i>
                <span>Rekap</span>
            </a>
        </li>
    </ul>
    <!-- Akhir Sidebar -->

    <!-- Content Wrapper -->
    <div id="content-wrapper" class="d-flex flex-column">
        <!-- Main Content -->
        <div id="content">
            <!-- Topbar -->
            <nav class="navbar navbar-expand navbar-light bg-white topbar mb-4 static-top shadow">
                <button id="sidebarToggleTop" class="btn btn-link d-md-none rounded-circle mr-3" type="button" aria-label="Buka menu">
                    <i class="fa fa-bars"></i>
                </button>

                <ul class="navbar-nav ml-auto">
                    <li class="nav-item dropdown no-arrow">
                        <a
                            class="nav-link dropdown-toggle"
                            href="#"
                            id="userDropdown"
                            role="button"
                            data-toggle="dropdown"
                            aria-haspopup="true"
                            aria-expanded="false"
                        >
                            <span class="mr-2 text-gray-600 small"><?= e($namaUser) ?></span>
                            <i class="fas fa-user-circle fa-lg text-gray-400"></i>
                        </a>
                        <div class="dropdown-menu dropdown-menu-right shadow animated--grow-in" aria-labelledby="userDropdown">
                            <a class="dropdown-item" href="#" data-toggle="modal" data-target="#logoutModal">
                                <i class="fas fa-sign-out-alt fa-sm fa-fw mr-2 text-gray-400"></i>
                                Logout
                            </a>
                        </div>
                    </li>
                </ul>
            </nav>
            <!-- Akhir Topbar -->

            <!-- Mulai Konten Halaman -->
            <div class="container-fluid">
                <?php if ($flash !== null): ?>
                    <?php $tipeAlert = in_array($flash['tipe'], $tipeAlertValid, true) ? $flash['tipe'] : 'info'; ?>
                    <div class="alert alert-<?= e($tipeAlert) ?> alert-dismissible fade show" role="alert">
                        <?= e($flash['pesan']) ?>
                        <button type="button" class="close" data-dismiss="alert" aria-label="Tutup">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                <?php endif; ?>
