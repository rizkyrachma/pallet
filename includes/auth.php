<?php
// Fungsi autentikasi admin: login_user, require_login, dan logout_user.

// Memeriksa username dan password ke database; jika cocok, regenerasi session dan simpan data admin.
function login_user(PDO $pdo, string $username, string $password): bool {
    $st = $pdo->prepare('SELECT id, username, password_hash FROM users WHERE username = :username LIMIT 1');
    $st->execute([':username' => $username]);
    $user = $st->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        return false;
    }

    mulai_session();
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['username'] = $user['username'];

    return true;
}

// Memastikan halaman hanya bisa diakses oleh admin yang sudah login.
function require_login(): void {
    mulai_session();
    if (empty($_SESSION['user_id'])) {
        redirect('pages/login.php');
    }
}

// Menghapus seluruh data session dan cookie session saat admin logout.
function logout_user(): void {
    mulai_session();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}
