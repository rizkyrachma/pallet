<?php
// Halaman daftar customer.

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

require_login();

$customers = [];
$error = '';

try {
    $st = db()->prepare('SELECT id, nama, kontak FROM customers ORDER BY nama ASC');
    $st->execute();
    $customers = $st->fetchAll();
} catch (PDOException $e) {
    $error = 'Gagal memuat data customer.';
}

$judulHalaman = 'Daftar Customer';
require __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-2 mb-sm-0">Daftar Customer</h1>
    <a href="<?= e(url('pages/customer_form.php')) ?>" class="btn btn-primary">Tambah Customer</a>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<div class="card">
    <div class="table-responsive">
        <table class="table table-striped table-hover mb-0">
            <thead class="thead-light">
                <tr>
                    <th>Nama</th>
                    <th class="d-none d-md-table-cell">Kontak</th>
                    <!-- Kolom saldo saat ini akan ditambahkan setelah T-07 (hitung_saldo) selesai. -->
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($customers)): ?>
                    <tr>
                        <td colspan="3" class="text-center text-muted py-4">Belum ada data customer.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($customers as $c): ?>
                        <tr>
                            <td><?= e($c['nama']) ?></td>
                            <td class="d-none d-md-table-cell"><?= $c['kontak'] !== null && $c['kontak'] !== '' ? e($c['kontak']) : '-' ?></td>
                            <td class="text-right text-nowrap">
                                <a href="<?= e(url('pages/customer_detail.php?id=' . (int) $c['id'])) ?>" class="btn btn-sm btn-info mb-1">Detail</a>
                                <a href="<?= e(url('pages/customer_form.php?id=' . (int) $c['id'])) ?>" class="btn btn-sm btn-outline-secondary mb-1">Ubah</a>
                                <form
                                    method="post"
                                    action="<?= e(url('pages/customer_delete.php')) ?>"
                                    class="d-inline"
                                    data-confirm="<?= e('Hapus customer ' . $c['nama'] . '? Data tidak dapat dikembalikan.') ?>"
                                    data-confirm-tipe="bahaya"
                                >
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= e((int) $c['id']) ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger mb-1">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
