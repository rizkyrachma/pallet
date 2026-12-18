<?php
// Halaman login admin.

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

mulai_session();

// Jika admin sudah login, langsung arahkan ke dashboard.
if (!empty($_SESSION['user_id'])) {
    redirect('index.php');
}

$username = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!csrf_verify()) {
        $error = 'Sesi form tidak valid. Muat ulang halaman dan coba lagi.';
    } elseif ($username === '') {
        $error = 'Username wajib diisi.';
    } elseif ($password === '') {
        $error = 'Password wajib diisi.';
    } else {
        try {
            if (login_user(db(), $username, $password)) {
                flash_set('success', 'Berhasil login.');
                redirect('index.php');
            }
            $error = 'Username atau password salah.';
        } catch (PDOException $e) {
            $error = 'Terjadi gangguan koneksi database. Silakan coba lagi.';
        }
    }
}

$judulHalaman = 'Login';
$sembunyikanNavbar = true;
require __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center mt-5">
    <div class="col-md-5 col-lg-4">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h4 mb-3 text-center">Login Admin</h1>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
                <?php endif; ?>

                <form method="post" action="<?= e(url('pages/login.php')) ?>">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input
                            type="text"
                            class="form-control"
                            id="username"
                            name="username"
                            value="<?= e($username) ?>"
                            required
                            autofocus
                        >
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input
                            type="password"
                            class="form-control"
                            id="password"
                            name="password"
                            required
                        >
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Masuk</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
