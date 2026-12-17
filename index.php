<?php
// Halaman dashboard utama aplikasi pencatatan palet.

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';

require_login();

$judulHalaman = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>

<div class="card">
    <div class="card-body">
        <h1 class="h4 mb-2">Dashboard</h1>
        <p class="text-muted mb-0">Halo, <strong><?= e($_SESSION['username']) ?></strong>. Ringkasan data palet akan diisi pada task T-16.</p>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
