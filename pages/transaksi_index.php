<?php
// Halaman riwayat transaksi palet dengan filter dinamis.

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();

$pdo = null;
$errors = [];
$customers = [];
$transaksi = [];

// Hubungkan database dan muat daftar customer untuk dropdown filter.
try {
    $pdo = db();
    $stCust = $pdo->prepare('SELECT id, nama FROM customers ORDER BY nama ASC');
    $stCust->execute();
    $customers = $stCust->fetchAll();
} catch (PDOException $e) {
    $errors[] = 'Gagal memuat daftar customer.';
}

// Ambil nilai filter dari query string (GET). Semua filter bersifat opsional.
$dari = trim((string) ($_GET['dari'] ?? ''));
$sampai = trim((string) ($_GET['sampai'] ?? ''));
$customerId = trim((string) ($_GET['customer_id'] ?? ''));
$tipe = trim((string) ($_GET['tipe'] ?? ''));

// Bangun klausa WHERE secara dinamis dari array kondisi dan array parameter.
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

if (empty($errors) && $pdo !== null) {
    $sql = "SELECT
                t.id,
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
        $st = $pdo->prepare($sql);
        $st->execute($params);
        $transaksi = $st->fetchAll();
    } catch (PDOException $e) {
        $errors[] = 'Gagal memuat riwayat transaksi.';
    }
}

$adaFilter = ($dari !== '' || $sampai !== '' || $customerId !== '' || $tipe !== '');

// Bangun URL ekspor CSV dengan membawa parameter filter yang sedang aktif.
$filterAktif = [];
if ($dari !== '') {
    $filterAktif['dari'] = $dari;
}
if ($sampai !== '') {
    $filterAktif['sampai'] = $sampai;
}
if ($customerId !== '') {
    $filterAktif['customer_id'] = $customerId;
}
if ($tipe !== '') {
    $filterAktif['tipe'] = $tipe;
}
$pathEkspor = 'pages/export_transaksi.php';
if (!empty($filterAktif)) {
    $pathEkspor .= '?' . http_build_query($filterAktif);
}
$warnaKondisi = [
    'baik'   => 'bg-success',
    'rusak'  => 'bg-warning text-dark',
    'hilang' => 'bg-danger',
];

$judulHalaman = 'Riwayat Transaksi';
require __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">Riwayat Transaksi</h1>
    <a href="<?= e(url($pathEkspor)) ?>" class="btn btn-success">Ekspor CSV</a>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0">
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card mb-3">
    <div class="card-body">
        <form method="get" action="<?= e(url('pages/transaksi_index.php')) ?>" class="row g-3 align-items-end">
            <div class="col-sm-6 col-md-3">
                <label for="dari" class="form-label">Dari Tanggal</label>
                <input
                    type="date"
                    class="form-control"
                    id="dari"
                    name="dari"
                    value="<?= e($dari) ?>"
                >
            </div>

            <div class="col-sm-6 col-md-3">
                <label for="sampai" class="form-label">Sampai Tanggal</label>
                <input
                    type="date"
                    class="form-control"
                    id="sampai"
                    name="sampai"
                    value="<?= e($sampai) ?>"
                >
            </div>

            <div class="col-sm-6 col-md-3">
                <label for="customer_id" class="form-label">Customer</label>
                <select class="form-select" id="customer_id" name="customer_id">
                    <option value="">-- Semua Customer --</option>
                    <?php foreach ($customers as $c): ?>
                        <?php $cid = (int) $c['id']; ?>
                        <option value="<?= e($cid) ?>"<?= (string) $cid === $customerId ? ' selected' : '' ?>>
                            <?= e($c['nama']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-sm-6 col-md-3">
                <label for="tipe" class="form-label">Tipe</label>
                <select class="form-select" id="tipe" name="tipe">
                    <option value="">-- Semua Tipe --</option>
                    <option value="keluar"<?= $tipe === 'keluar' ? ' selected' : '' ?>>Keluar</option>
                    <option value="kembali"<?= $tipe === 'kembali' ? ' selected' : '' ?>>Kembali</option>
                </select>
            </div>

            <div class="col-12 d-flex gap-2">
                <button type="submit" class="btn btn-primary">Terapkan Filter</button>
                <?php if ($adaFilter): ?>
                    <a href="<?= e(url('pages/transaksi_index.php')) ?>" class="btn btn-outline-secondary">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Tanggal</th>
                    <th>Customer</th>
                    <th>Tipe</th>
                    <th class="text-end">Jumlah</th>
                    <th>Kondisi</th>
                    <th>No. Surat Jalan</th>
                    <th>Catatan</th>
                    <th>Pencatat</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($transaksi)): ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">
                            <?= $adaFilter ? 'Tidak ada transaksi yang sesuai dengan filter.' : 'Belum ada data transaksi.' ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($transaksi as $t): ?>
                        <tr>
                            <td class="text-nowrap"><?= e(format_tanggal($t['tanggal'])) ?></td>
                            <td><?= e($t['customer_nama']) ?></td>
                            <td>
                                <?php if ($t['tipe'] === 'keluar'): ?>
                                    <span class="badge bg-primary">Keluar</span>
                                <?php else: ?>
                                    <span class="badge bg-success">Kembali</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end"><?= e((int) $t['jumlah']) ?></td>
                            <td>
                                <?php if ($t['kondisi'] !== null && $t['kondisi'] !== ''): ?>
                                    <?php $kelasKondisi = $warnaKondisi[$t['kondisi']] ?? 'bg-secondary'; ?>
                                    <span class="badge <?= e($kelasKondisi) ?>"><?= e(ucfirst($t['kondisi'])) ?></span>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td class="text-nowrap"><?= e($t['no_surat_jalan']) ?></td>
                            <td><?= $t['catatan'] !== null && $t['catatan'] !== '' ? e($t['catatan']) : '-' ?></td>
                            <td><?= e($t['pencatat']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
