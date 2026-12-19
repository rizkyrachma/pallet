<?php
// Halaman dashboard utama aplikasi pencatatan palet.

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/pallet.php';

require_login();

$totalPaletDiLuar = 0;
$jumlahPerluTindakLanjut = 0;
$jumlahCustomer = 0;
$topCustomer = [];
$transaksiTerbaru = [];
$error = '';

try {
    $pdo = db();

    // Ambil seluruh rekap customer dari includes/pallet.php agar rumus saldo tetap satu sumber.
    $rekap = ambil_rekap($pdo);
    $jumlahCustomer = count($rekap);

    foreach ($rekap as $r) {
        $totalPaletDiLuar += $r['saldo'];
        if ($r['perlu_tindak_lanjut']) {
            $jumlahPerluTindakLanjut++;
        }
    }

    // Ambil 5 customer dengan saldo terbesar (hanya customer yang masih memiliki saldo > 0).
    $customerBersaldo = array_values(array_filter($rekap, static function (array $r): bool {
        return $r['saldo'] > 0;
    }));

    usort($customerBersaldo, static function (array $a, array $b): int {
        if ($b['saldo'] !== $a['saldo']) {
            return $b['saldo'] <=> $a['saldo'];
        }
        return strcmp($a['nama'], $b['nama']);
    });

    $topCustomer = array_slice($customerBersaldo, 0, 5);

    // Ambil 5 transaksi terbaru berdasarkan tanggal dan ID terakhir.
    $stTx = $pdo->prepare(
        "SELECT
            t.id,
            t.tanggal,
            c.nama AS customer_nama,
            t.tipe,
            t.jumlah,
            t.no_surat_jalan
         FROM pallet_transactions t
         JOIN customers c ON c.id = t.customer_id
         ORDER BY t.tanggal DESC, t.id DESC
         LIMIT 5"
    );
    $stTx->execute();
    $transaksiTerbaru = $stTx->fetchAll();
} catch (PDOException $e) {
    $error = 'Gagal memuat data dashboard.';
}

$judulHalaman = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">Dashboard</h1>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<div class="row mb-2">
    <div class="col-6 col-md-4 mb-3">
        <div class="card h-100">
            <div class="card-body">
                <div class="text-muted small mb-1">Total Palet di Luar</div>
                <div class="h3 font-weight-bold mb-1"><?= e($totalPaletDiLuar) ?></div>
                <div class="text-muted small">Jumlah saldo seluruh customer</div>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-4 mb-3">
        <div class="card h-100">
            <div class="card-body">
                <div class="text-muted small mb-1">Perlu Tindak Lanjut</div>
                <div class="h3 font-weight-bold mb-1<?= $jumlahPerluTindakLanjut > 0 ? ' text-danger' : '' ?>">
                    <?= e($jumlahPerluTindakLanjut) ?>
                </div>
                <div class="text-muted small">Customer dengan umur &gt; <?= e(UMUR_BATAS_HARI) ?> hari</div>
            </div>
        </div>
    </div>

    <div class="col-12 col-md-4 mb-3">
        <div class="card h-100">
            <div class="card-body">
                <div class="text-muted small mb-1">Jumlah Customer</div>
                <div class="h3 font-weight-bold mb-1"><?= e($jumlahCustomer) ?></div>
                <div class="text-muted small">Total customer terdaftar</div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-6 mb-4">
        <div class="card h-100">
            <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center">
                <h2 class="h6 mb-1 mb-sm-0">5 Customer Saldo Terbesar</h2>
                <a href="<?= e(url('pages/rekap.php')) ?>" class="btn btn-sm btn-outline-secondary">Lihat Rekap</a>
            </div>
            <div class="table-responsive">
                <table class="table table-striped table-hover mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th>Customer</th>
                            <th class="text-right">Saldo</th>
                            <th class="text-right">Umur</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($topCustomer)): ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">Belum ada customer dengan saldo palet di luar.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($topCustomer as $c): ?>
                                <tr>
                                    <td><?= e($c['nama']) ?></td>
                                    <td class="text-right font-weight-bold"><?= e($c['saldo']) ?></td>
                                    <td class="text-right text-nowrap">
                                        <?= $c['umur_hari'] !== null ? e($c['umur_hari']) . ' hari' : '-' ?>
                                    </td>
                                    <td>
                                        <?php if ($c['perlu_tindak_lanjut']): ?>
                                            <span class="badge badge-danger">Perlu tindak lanjut</span>
                                        <?php else: ?>
                                            <span class="badge badge-success">Normal</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6 mb-4">
        <div class="card h-100">
            <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center">
                <h2 class="h6 mb-1 mb-sm-0">5 Transaksi Terbaru</h2>
                <a href="<?= e(url('pages/transaksi_index.php')) ?>" class="btn btn-sm btn-outline-secondary">Lihat Riwayat</a>
            </div>
            <div class="table-responsive">
                <table class="table table-striped table-hover mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th>Tanggal</th>
                            <th>Customer</th>
                            <th>Tipe</th>
                            <th class="text-right">Jumlah</th>
                            <th class="d-none d-md-table-cell">No. Surat Jalan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($transaksiTerbaru)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">Belum ada data transaksi.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($transaksiTerbaru as $t): ?>
                                <tr>
                                    <td class="text-nowrap"><?= e(format_tanggal($t['tanggal'])) ?></td>
                                    <td><?= e($t['customer_nama']) ?></td>
                                    <td>
                                        <?php if ($t['tipe'] === 'keluar'): ?>
                                            <span class="badge badge-primary">Keluar</span>
                                        <?php else: ?>
                                            <span class="badge badge-success">Kembali</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-right"><?= e((int) $t['jumlah']) ?></td>
                                    <td class="text-nowrap d-none d-md-table-cell"><?= e($t['no_surat_jalan']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
