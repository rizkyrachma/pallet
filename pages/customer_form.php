<?php
// Halaman form tambah dan ubah data customer.

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

require_login();

$pdo = db();
$errors = [];

// Tentukan apakah ini mode ubah (ada id) atau mode tambah (id = null).
$idMentah = $_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['id'] ?? null) : ($_GET['id'] ?? null);
$id = null;
if ($idMentah !== null && $idMentah !== '') {
    $idValid = filter_var($idMentah, FILTER_VALIDATE_INT);
    if ($idValid === false || $idValid <= 0) {
        flash_set('danger', 'ID customer tidak valid.');
        redirect('pages/customer_index.php');
    }
    $id = $idValid;
}

$modeUbah = $id !== null;
$nama = '';
$alamat = '';
$kontak = '';
$catatan = '';

// Pada mode ubah (GET), muat data lama customer dari database.
if ($modeUbah && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    try {
        $st = $pdo->prepare('SELECT id, nama, alamat, kontak, catatan FROM customers WHERE id = :id LIMIT 1');
        $st->execute([':id' => $id]);
        $customer = $st->fetch();

        if (!$customer) {
            flash_set('danger', 'Customer tidak ditemukan.');
            redirect('pages/customer_index.php');
        }

        $nama = (string) $customer['nama'];
        $alamat = (string) ($customer['alamat'] ?? '');
        $kontak = (string) ($customer['kontak'] ?? '');
        $catatan = (string) ($customer['catatan'] ?? '');
    } catch (PDOException $e) {
        flash_set('danger', 'Gagal memuat data customer.');
        redirect('pages/customer_index.php');
    }
}

// Proses simpan saat form dikirim lewat POST.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim((string) ($_POST['nama'] ?? ''));
    $alamat = trim((string) ($_POST['alamat'] ?? ''));
    $kontak = trim((string) ($_POST['kontak'] ?? ''));
    $catatan = trim((string) ($_POST['catatan'] ?? ''));

    if (!csrf_verify()) {
        $errors[] = 'Sesi form tidak valid. Muat ulang halaman dan coba lagi.';
    } else {
        // Validasi input sesuai SPEC bagian 6.3 dan 8.
        if ($nama === '') {
            $errors[] = 'Nama wajib diisi.';
        } elseif (mb_strlen($nama) > 100) {
            $errors[] = 'Nama maksimal 100 karakter.';
        }

        if (mb_strlen($alamat) > 255) {
            $errors[] = 'Alamat maksimal 255 karakter.';
        }

        if (mb_strlen($kontak) > 100) {
            $errors[] = 'Kontak maksimal 100 karakter.';
        }

        // Pastikan nama belum dipakai customer lain (unik).
        if (empty($errors)) {
            try {
                if ($modeUbah) {
                    $stCek = $pdo->prepare('SELECT id FROM customers WHERE nama = :nama AND id <> :id LIMIT 1');
                    $stCek->execute([':nama' => $nama, ':id' => $id]);
                } else {
                    $stCek = $pdo->prepare('SELECT id FROM customers WHERE nama = :nama LIMIT 1');
                    $stCek->execute([':nama' => $nama]);
                }

                if ($stCek->fetch()) {
                    $errors[] = 'Nama customer sudah digunakan.';
                }
            } catch (PDOException $e) {
                $errors[] = 'Gagal memeriksa data customer. Silakan coba lagi.';
            }
        }

        // Simpan ke database jika semua validasi lolos.
        if (empty($errors)) {
            $alamatSimpan = $alamat !== '' ? $alamat : null;
            $kontakSimpan = $kontak !== '' ? $kontak : null;
            $catatanSimpan = $catatan !== '' ? $catatan : null;

            try {
                if ($modeUbah) {
                    $st = $pdo->prepare(
                        'UPDATE customers
                         SET nama = :nama, alamat = :alamat, kontak = :kontak, catatan = :catatan
                         WHERE id = :id'
                    );
                    $st->execute([
                        ':nama'    => $nama,
                        ':alamat'  => $alamatSimpan,
                        ':kontak'  => $kontakSimpan,
                        ':catatan' => $catatanSimpan,
                        ':id'      => $id,
                    ]);
                    flash_set('success', 'Customer berhasil diperbarui.');
                } else {
                    $st = $pdo->prepare(
                        'INSERT INTO customers (nama, alamat, kontak, catatan)
                         VALUES (:nama, :alamat, :kontak, :catatan)'
                    );
                    $st->execute([
                        ':nama'    => $nama,
                        ':alamat'  => $alamatSimpan,
                        ':kontak'  => $kontakSimpan,
                        ':catatan' => $catatanSimpan,
                    ]);
                    flash_set('success', 'Customer berhasil ditambahkan.');
                }

                redirect('pages/customer_index.php');
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $errors[] = 'Nama customer sudah digunakan.';
                } else {
                    $errors[] = 'Gagal menyimpan data customer. Silakan coba lagi.';
                }
            }
        }
    }
}

$judulHalaman = $modeUbah ? 'Ubah Customer' : 'Tambah Customer';
require __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-2 mb-sm-0"><?= e($judulHalaman) ?></h1>
    <a href="<?= e(url('pages/customer_index.php')) ?>" class="btn btn-outline-secondary">Kembali</a>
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

<div class="card">
    <div class="card-body">
        <form
            method="post"
            action="<?= e(url('pages/customer_form.php')) ?>"
            data-confirm="<?= e($modeUbah ? 'Simpan perubahan data customer?' : 'Simpan customer baru?') ?>"
        >
            <?= csrf_field() ?>
            <?php if ($modeUbah): ?>
                <input type="hidden" name="id" value="<?= e($id) ?>">
            <?php endif; ?>

            <div class="mb-3">
                <label for="nama">Nama Customer <span class="text-danger">*</span></label>
                <input
                    type="text"
                    class="form-control"
                    id="nama"
                    name="nama"
                    maxlength="100"
                    value="<?= e($nama) ?>"
                    required
                    autofocus
                >
            </div>

            <div class="mb-3">
                <label for="kontak">Kontak</label>
                <input
                    type="text"
                    class="form-control"
                    id="kontak"
                    name="kontak"
                    maxlength="100"
                    value="<?= e($kontak) ?>"
                    placeholder="Nomor telepon atau nama PIC"
                >
            </div>

            <div class="mb-3">
                <label for="alamat">Alamat</label>
                <input
                    type="text"
                    class="form-control"
                    id="alamat"
                    name="alamat"
                    maxlength="255"
                    value="<?= e($alamat) ?>"
                >
            </div>

            <div class="mb-3">
                <label for="catatan">Catatan</label>
                <textarea class="form-control" id="catatan" name="catatan" rows="3"><?= e($catatan) ?></textarea>
            </div>

            <button type="submit" class="btn btn-primary btn-hp-block"><?= $modeUbah ? 'Simpan Perubahan' : 'Simpan Customer' ?></button>
            <a href="<?= e(url('pages/customer_index.php')) ?>" class="btn btn-secondary btn-hp-block">Batal</a>
        </form>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
