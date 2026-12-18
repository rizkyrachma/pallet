<?php
// Halaman form pencatatan palet keluar.

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

require_login();

$pdo = db();
$hariIni = date('Y-m-d');
$errors = [];
$customers = [];

// Muat daftar customer untuk dropdown.
try {
    $stCust = $pdo->prepare('SELECT id, nama FROM customers ORDER BY nama ASC');
    $stCust->execute();
    $customers = $stCust->fetchAll();
} catch (PDOException $e) {
    $errors[] = 'Gagal memuat daftar customer.';
}

$customerId = '';
$tanggal = $hariIni;
$jumlahMentah = '';
$noSuratJalan = '';
$catatan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customerId = trim((string) ($_POST['customer_id'] ?? ''));
    $tanggal = trim((string) ($_POST['tanggal'] ?? ''));
    $jumlahMentah = trim((string) ($_POST['jumlah'] ?? ''));
    $noSuratJalan = trim((string) ($_POST['no_surat_jalan'] ?? ''));
    $catatan = trim((string) ($_POST['catatan'] ?? ''));

    if (!csrf_verify()) {
        $errors[] = 'Sesi form tidak valid. Muat ulang halaman dan coba lagi.';
    } else {
        // 1. Validasi customer wajib dipilih dan terdaftar di database.
        $customerIdInt = null;
        if ($customerId === '') {
            $errors[] = 'Customer wajib diisi.';
        } else {
            $customerIdValid = filter_var($customerId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($customerIdValid === false) {
                $errors[] = 'Customer tidak valid.';
            } else {
                $customerIdInt = $customerIdValid;
                try {
                    $stCekCust = $pdo->prepare('SELECT id FROM customers WHERE id = :id LIMIT 1');
                    $stCekCust->execute([':id' => $customerIdInt]);
                    if (!$stCekCust->fetch()) {
                        $errors[] = 'Customer tidak ditemukan.';
                    }
                } catch (PDOException $e) {
                    $errors[] = 'Gagal memeriksa data customer.';
                }
            }
        }

        // 2. Validasi tanggal valid dan tidak melebihi hari ini (BR-07).
        if ($tanggal === '') {
            $errors[] = 'Tanggal wajib diisi.';
        } else {
            $dt = DateTimeImmutable::createFromFormat('Y-m-d', $tanggal);
            if (!$dt || $dt->format('Y-m-d') !== $tanggal) {
                $errors[] = 'Format tanggal tidak valid.';
            } elseif ($tanggal > $hariIni) {
                $errors[] = 'Tanggal tidak boleh melebihi hari ini.';
            }
        }

        // 3. Validasi jumlah berupa bilangan bulat lebih dari 0 (BR-02).
        $jumlahInt = null;
        if ($jumlahMentah === '') {
            $errors[] = 'Jumlah wajib diisi.';
        } else {
            $jumlahValid = filter_var(
                $jumlahMentah,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1, 'max_range' => 2147483647]]
            );
            if ($jumlahValid === false) {
                $errors[] = 'Jumlah harus berupa bilangan bulat lebih dari 0.';
            } else {
                $jumlahInt = $jumlahValid;
            }
        }

        // 4. Validasi nomor surat jalan wajib diisi dan unik untuk tipe keluar (BR-06).
        if ($noSuratJalan === '') {
            $errors[] = 'Nomor surat jalan wajib diisi.';
        } elseif (mb_strlen($noSuratJalan) > 50) {
            $errors[] = 'Nomor surat jalan maksimal 50 karakter.';
        } else {
            try {
                $stCekSj = $pdo->prepare(
                    "SELECT id FROM pallet_transactions
                     WHERE tipe = 'keluar' AND no_surat_jalan = :no
                     LIMIT 1"
                );
                $stCekSj->execute([':no' => $noSuratJalan]);
                if ($stCekSj->fetch()) {
                    $errors[] = 'Nomor surat jalan sudah digunakan untuk transaksi keluar.';
                }
            } catch (PDOException $e) {
                $errors[] = 'Gagal memeriksa nomor surat jalan.';
            }
        }

        // 5. Validasi panjang catatan opsional.
        if (mb_strlen($catatan) > 255) {
            $errors[] = 'Catatan maksimal 255 karakter.';
        }

        // Simpan transaksi keluar (kondisi = NULL sesuai BR-05, created_by dari session).
        if (empty($errors)) {
            try {
                $stSimpan = $pdo->prepare(
                    "INSERT INTO pallet_transactions
                        (customer_id, tipe, jumlah, tanggal, no_surat_jalan, kondisi, catatan, created_by)
                     VALUES
                        (:customer_id, 'keluar', :jumlah, :tanggal, :no_surat_jalan, NULL, :catatan, :created_by)"
                );
                $stSimpan->execute([
                    ':customer_id'    => $customerIdInt,
                    ':jumlah'         => $jumlahInt,
                    ':tanggal'        => $tanggal,
                    ':no_surat_jalan' => $noSuratJalan,
                    ':catatan'        => $catatan !== '' ? $catatan : null,
                    ':created_by'     => (int) $_SESSION['user_id'],
                ]);

                flash_set('success', 'Palet keluar berhasil dicatat.');
                redirect('pages/transaksi_index.php');
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $errors[] = 'Nomor surat jalan sudah digunakan untuk transaksi keluar.';
                } else {
                    $errors[] = 'Gagal menyimpan transaksi palet keluar. Silakan coba lagi.';
                }
            }
        }
    }
}

$judulHalaman = 'Catat Palet Keluar';
require __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">Catat Palet Keluar</h1>
    <a href="<?= e(url('pages/transaksi_index.php')) ?>" class="btn btn-outline-secondary">Lihat Riwayat</a>
</div>

<?php if (empty($customers)): ?>
    <div class="alert alert-warning" role="alert">
        Belum ada data customer. Silakan <a href="<?= e(url('pages/customer_form.php')) ?>" class="alert-link">tambah customer</a> terlebih dahulu sebelum mencatat transaksi.
    </div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0">
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form method="post" action="<?= e(url('pages/transaksi_keluar.php')) ?>">
            <?= csrf_field() ?>

            <div class="mb-3">
                <label for="customer_id" class="form-label">Customer <span class="text-danger">*</span></label>
                <select class="form-select" id="customer_id" name="customer_id" required>
                    <option value="">-- Pilih Customer --</option>
                    <?php foreach ($customers as $c): ?>
                        <option value="<?= e((int) $c['id']) ?>"<?= (string) $c['id'] === $customerId ? ' selected' : '' ?>>
                            <?= e($c['nama']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="tanggal" class="form-label">Tanggal <span class="text-danger">*</span></label>
                    <input
                        type="date"
                        class="form-control"
                        id="tanggal"
                        name="tanggal"
                        value="<?= e($tanggal) ?>"
                        required
                    >
                </div>

                <div class="col-md-6 mb-3">
                    <label for="jumlah" class="form-label">Jumlah Palet <span class="text-danger">*</span></label>
                    <input
                        type="text"
                        inputmode="numeric"
                        class="form-control"
                        id="jumlah"
                        name="jumlah"
                        value="<?= e($jumlahMentah) ?>"
                        placeholder="Contoh: 50"
                        required
                    >
                </div>
            </div>

            <div class="mb-3">
                <label for="no_surat_jalan" class="form-label">Nomor Surat Jalan <span class="text-danger">*</span></label>
                <input
                    type="text"
                    class="form-control"
                    id="no_surat_jalan"
                    name="no_surat_jalan"
                    maxlength="50"
                    value="<?= e($noSuratJalan) ?>"
                    placeholder="Contoh: SJ-OUT-001"
                    required
                >
            </div>

            <div class="mb-3">
                <label for="catatan" class="form-label">Catatan</label>
                <input
                    type="text"
                    class="form-control"
                    id="catatan"
                    name="catatan"
                    maxlength="255"
                    value="<?= e($catatan) ?>"
                    placeholder="Opsional"
                >
            </div>

            <button type="submit" class="btn btn-primary"<?= empty($customers) ? ' disabled' : '' ?>>Simpan Palet Keluar</button>
        </form>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
