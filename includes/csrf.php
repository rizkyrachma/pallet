<?php
// Fungsi proteksi CSRF: csrf_token, csrf_field, dan csrf_verify.

// Mengambil token CSRF dari session, atau membuat token acak baru jika belum ada.
function csrf_token(): string {
    mulai_session();
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Menghasilkan elemen input tersembunyi berisi token CSRF untuk disisipkan di form POST.
function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

// Memverifikasi kecocokan token CSRF dari POST terhadap token di session memakai hash_equals.
function csrf_verify(): bool {
    mulai_session();
    $tokenSession = $_SESSION['csrf_token'] ?? '';
    $tokenForm = $_POST['csrf_token'] ?? '';

    if (!is_string($tokenSession) || !is_string($tokenForm) || $tokenSession === '' || $tokenForm === '') {
        return false;
    }

    return hash_equals($tokenSession, $tokenForm);
}
