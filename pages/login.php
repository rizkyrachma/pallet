<?php
// Halaman login admin (berdiri sendiri tanpa includes/header.php dan includes/footer.php).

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

$flash = flash_get();
$tipeAlertValid = ['success', 'danger', 'warning', 'info'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Login - Palet App</title>
    <link href="<?= e(url('assets/vendor/fontawesome-free/css/all.min.css')) ?>" rel="stylesheet" type="text/css">
    <link href="<?= e(url('assets/css/sb-admin-2.min.css')) ?>" rel="stylesheet">
    <link href="<?= e(url('assets/css/custom.css')) ?>" rel="stylesheet">
</head>
<body class="bg-gradient-primary">

<div class="container">
    <div class="row justify-content-center">
        <div class="col-xl-5 col-lg-6 col-md-8">
            <div class="card o-hidden border-0 shadow-lg mt-3 mt-md-5">
                <div class="card-body p-3 p-md-5">
                    <div class="text-center mb-4">
                        <h1 class="h4 text-gray-900 mb-1">Palet App</h1>
                        <p class="text-muted small mb-0">Silakan login untuk melanjutkan</p>
                    </div>

                    <?php if ($flash !== null): ?>
                        <?php $tipeAlert = in_array($flash['tipe'], $tipeAlertValid, true) ? $flash['tipe'] : 'info'; ?>
                        <div class="alert alert-<?= e($tipeAlert) ?> alert-dismissible fade show" role="alert">
                            <?= e($flash['pesan']) ?>
                            <button type="button" class="close" data-dismiss="alert" aria-label="Tutup">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    <?php endif; ?>

                    <?php if ($error !== ''): ?>
                        <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
                    <?php endif; ?>

                    <form class="user" method="post" action="<?= e(url('pages/login.php')) ?>">
                        <?= csrf_field() ?>
                        <div class="form-group">
                            <label for="username" class="sr-only">Username</label>
                            <input
                                type="text"
                                class="form-control form-control-user"
                                id="username"
                                name="username"
                                value="<?= e($username) ?>"
                                placeholder="Username"
                                required
                                autofocus
                            >
                        </div>
                        <div class="form-group position-relative">
                            <label for="password" class="sr-only">Password</label>
                            <input
                                type="password"
                                class="form-control form-control-user pr-5"
                                id="password"
                                name="password"
                                placeholder="Password"
                                required
                            >
                            <button
                                type="button"
                                class="btn btn-link text-muted position-absolute"
                                id="togglePassword"
                                aria-label="Tampilkan password"
                                style="top: 50%; right: 0.75rem; transform: translateY(-50%); text-decoration: none;"
                            >
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <button type="submit" class="btn btn-primary btn-user btn-block">Masuk</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="<?= e(url('assets/vendor/jquery/jquery.min.js')) ?>"></script>
<script src="<?= e(url('assets/vendor/bootstrap/js/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(url('assets/vendor/jquery-easing/jquery.easing.min.js')) ?>"></script>
<script src="<?= e(url('assets/js/sb-admin-2.min.js')) ?>"></script>
<script>
$(function () {
    $('#togglePassword').on('click', function () {
        var $input = $('#password');
        var tampil = $input.attr('type') === 'password';
        $input.attr('type', tampil ? 'text' : 'password');
        $(this).attr('aria-label', tampil ? 'Sembunyikan password' : 'Tampilkan password');
        $(this).find('i').toggleClass('fa-eye fa-eye-slash');
    });
});
</script>
</body>
</html>
