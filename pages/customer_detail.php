<?php
// Halaman detail customer: info customer, ringkasan saldo/umur, serta log palet keluar dan kembali terpisah.

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/pallet.php';

require_login();

// Validasi parameter GET id harus bilangan bulat positif.
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false || $id === null) {
    flash_set('danger', 'Customer tidak ditemukan.');
    redirect('pages/customer_index.php');
}

try {
    $pdo = db();

    $stCust = $pdo->prepare('SELECT id, nama, alamat, kontak, catatan FROM customers WHERE id = :id LIMIT 1');
    $stCust->execute([':id' => $id]);
    $customer = $stCust->fetch();

    if (!$customer) {
        flash_set('danger', 'Customer tidak ditemukan.');
        redirect('pages/customer_index.php');
    }

    // Saldo dan umur tetap diambil dari fungsi inti di includes/pallet.php.
    $saldo = hitung_saldo($pdo, $id);
    $umurHari = $saldo > 0 ? hitung_umur_terlama($pdo, $id) : null;
    $perluTindakLanjut = $umurHari !== null && $umurHari > UMUR_BATAS_HARI;
    $log = ambil_log_customer($pdo, $id);
} catch (PDOException $e) {
    flash_set('danger', 'Gagal memuat detail customer.');
    redirect('pages/customer_index.php');
}

$warnaKondisi = [
    'baik'   => 'badge-success',
    'rusak'  => 'badge-warning',
    'hilang' => 'badge-danger',
];

$judulHalaman = 'Detail Customer';
require __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-2 mb-md-0 text-gray-800">Detail Customer</h1>
    <div>
        <a href="<?= e(url('pages/transaksi_keluar.php')) ?>" class="btn btn-sm btn-primary mr-2 mb-1">
            <i class="fas fa-arrow-circle-up mr-1"></i>Palet Keluar
        </a>
        <a href="<?= e(url('pages/transaksi_kembali.php')) ?>" class="btn btn-sm btn-success mr-2 mb-1">
            <i class="fas fa-arrow-circle-down mr-1"></i>Palet Kembali
        </a>
        <a href="<?= e(url('pages/customer_index.php')) ?>" class="btn btn-sm btn-outline-secondary mb-1">Kembali</a>
    </div>
</div>

<!-- Kartu Informasi Customer -->
<div class="card shadow-sm mb-4">
    <div class="card-header py-3">
        <h2 class="h6 m-0 font-weight-bold text-primary">Informasi Customer</h2>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6 mb-2">
                <div class="text-xs font-weight-bold text-uppercase text-muted">Nama</div>
                <div class="font-weight-bold text-gray-800"><?= e($customer['nama']) ?></div>
            </div>
            <div class="col-md-6 mb-2">
                <div class="text-xs font-weight-bold text-uppercase text-muted">Kontak</div>
                <div><?= $customer['kontak'] !== null && $customer['kontak'] !== '' ? e($customer['kontak']) : '-' ?></div>
            </div>
            <div class="col-md-6 mb-2 mb-md-0">
                <div class="text-xs font-weight-bold text-uppercase text-muted">Alamat</div>
                <div><?= $customer['alamat'] !== null && $customer['alamat'] !== '' ? e($customer['alamat']) : '-' ?></div>
            </div>
            <div class="col-md-6">
                <div class="text-xs font-weight-bold text-uppercase text-muted">Catatan</div>
                <div><?= $customer['catatan'] !== null && $customer['catatan'] !== '' ? e($customer['catatan']) : '-' ?></div>
            </div>
        </div>
    </div>
</div>

<!-- Empat Kartu Ringkasan -->
<div class="row">
    <div class="col-6 col-md-3 mb-4">
        <div class="card border-left-primary shadow-sm h-100 py-2">
            <div class="card-body">
                <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Saldo Palet</div>
                <div class="h4 mb-0 font-weight-bold text-gray-800"><?= e($saldo) ?></div>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-3 mb-4">
        <div class="card border-left-info shadow-sm h-100 py-2">
            <div class="card-body">
                <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Total Keluar</div>
                <div class="h4 mb-0 font-weight-bold text-gray-800"><?= e($log['total_keluar']) ?></div>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-3 mb-4">
        <div class="card border-left-success shadow-sm h-100 py-2">
            <div class="card-body">
                <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Total Kembali</div>
                <div class="h4 mb-0 font-weight-bold text-gray-800"><?= e($log['total_kembali']) ?></div>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-3 mb-4">
        <div class="card <?= $perluTindakLanjut ? 'border-left-danger' : 'border-left-warning' ?> shadow-sm h-100 py-2">
            <div class="card-body">
                <div class="text-xs font-weight-bold <?= $perluTindakLanjut ? 'text-danger' : 'text-warning' ?> text-uppercase mb-1">Umur Palet Terlama</div>
                <div class="h4 mb-1 font-weight-bold text-gray-800">
                    <?= $umurHari !== null ? e($umurHari) . ' hari' : '-' ?>
                </div>
                <div>
                    <?php if ($saldo === 0): ?>
                        <span class="badge badge-secondary">Lunas</span>
                    <?php elseif ($perluTindakLanjut): ?>
                        <span class="badge badge-danger">Perlu tindak lanjut</span>
                    <?php else: ?>
                        <span class="badge badge-success">Normal</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Tabel 1: Log Palet Keluar -->
<div class="card shadow-sm mb-4">
    <div class="card-header py-3">
        <h2 class="h6 m-0 font-weight-bold text-primary">Log Palet Keluar</h2>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered table-hover mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Tanggal</th>
                        <th>No. Surat Jalan</th>
                        <th class="text-right">Jumlah</th>
                        <th class="d-none d-md-table-cell">Catatan</th>
                        <th class="d-none d-md-table-cell">Pencatat</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($log['keluar'])): ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">Belum ada transaksi.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($log['keluar'] as $row): ?>
                            <tr>
                                <td class="text-nowrap"><?= e(format_tanggal($row['tanggal'])) ?></td>
                                <td class="text-nowrap"><?= e($row['no_surat_jalan']) ?></td>
                                <td class="text-right"><?= e((int) $row['jumlah']) ?></td>
                                <td class="d-none d-md-table-cell"><?= $row['catatan'] !== null && $row['catatan'] !== '' ? e($row['catatan']) : '-' ?></td>
                                <td class="d-none d-md-table-cell"><?= e($row['pencatat']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr class="font-weight-bold bg-light">
                        <td colspan="2">Total Keluar</td>
                        <td class="text-right"><?= e($log['total_keluar']) ?></td>
                        <td colspan="2" class="d-none d-md-table-cell"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<!-- Tabel 2: Log Palet Kembali -->
<div class="card shadow-sm mb-4">
    <div class="card-header py-3">
        <h2 class="h6 m-0 font-weight-bold text-success">Log Palet Kembali</h2>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered table-hover mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Tanggal</th>
                        <th>No. Surat Jalan</th>
                        <th class="text-right">Jumlah</th>
                        <th>Kondisi</th>
                        <th class="d-none d-md-table-cell">Catatan</th>
                        <th class="d-none d-md-table-cell">Pencatat</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($log['kembali'])): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">Belum ada transaksi.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($log['kembali'] as $row): ?>
                            <tr>
                                <td class="text-nowrap"><?= e(format_tanggal($row['tanggal'])) ?></td>
                                <td class="text-nowrap"><?= e($row['no_surat_jalan']) ?></td>
                                <td class="text-right"><?= e((int) $row['jumlah']) ?></td>
                                <td>
                                    <?php if ($row['kondisi'] !== null && $row['kondisi'] !== ''): ?>
                                        <?php $kelasKondisi = $warnaKondisi[$row['kondisi']] ?? 'badge-secondary'; ?>
                                        <span class="badge <?= e($kelasKondisi) ?>"><?= e(ucfirst($row['kondisi'])) ?></span>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td class="d-none d-md-table-cell"><?= $row['catatan'] !== null && $row['catatan'] !== '' ? e($row['catatan']) : '-' ?></td>
                                <td class="d-none d-md-table-cell"><?= e($row['pencatat']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr class="font-weight-bold bg-light">
                        <td colspan="2">Total Kembali</td>
                        <td class="text-right"><?= e($log['total_kembali']) ?></td>
                        <td></td>
                        <td colspan="2" class="d-none d-md-table-cell"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
