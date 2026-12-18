<?php
// Halaman rekap saldo dan umur palet per customer.

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/pallet.php';

require_login();

$rekap = [];
$error = '';

try {
    $pdo = db();
    $rekap = ambil_rekap($pdo);
} catch (PDOException $e) {
    $error = 'Gagal memuat data rekap palet.';
}

$judulHalaman = 'Rekap Palet';
require __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-2">
    <h1 class="h4 mb-0">Rekap Palet per Customer</h1>
    <a href="<?= e(url('pages/export_rekap.php')) ?>" class="btn btn-success">Ekspor CSV</a>
</div>

<p class="text-muted small mb-3">
    Customer dengan umur palet di luar lebih dari <?= e(UMUR_BATAS_HARI) ?> hari ditandai perlu tindak lanjut.
</p>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<div class="card">
    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Customer</th>
                    <th class="text-end">Total Keluar</th>
                    <th class="text-end">Total Kembali</th>
                    <th class="text-end">Saldo</th>
                    <th class="text-end">Umur Palet di Luar (Hari)</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rekap)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">Belum ada data customer.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rekap as $r): ?>
                        <tr>
                            <td><?= e($r['nama']) ?></td>
                            <td class="text-end"><?= e($r['total_keluar']) ?></td>
                            <td class="text-end"><?= e($r['total_kembali']) ?></td>
                            <td class="text-end fw-semibold"><?= e($r['saldo']) ?></td>
                            <td class="text-end">
                                <?= $r['umur_hari'] !== null ? e($r['umur_hari']) . ' hari' : '-' ?>
                            </td>
                            <td>
                                <?php if ($r['saldo'] === 0): ?>
                                    <span class="badge bg-secondary">Lunas</span>
                                <?php elseif ($r['perlu_tindak_lanjut']): ?>
                                    <span class="badge bg-danger">Perlu tindak lanjut</span>
                                <?php else: ?>
                                    <span class="badge bg-success">Normal</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
