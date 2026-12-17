<?php
// Fungsi bantu umum: e, redirect, flash_set, flash_get, format_tanggal, dan url.

// Memastikan session aktif sebelum membaca atau menulis pesan flash.
function mulai_session(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

// Mengamankan teks sebelum dicetak ke HTML agar terlindung dari XSS.
function e(string|int|float|null $teks): string {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

// Membentuk URL lengkap dengan awalan BASE_URL agar tidak bergantung pada domain lokal.
function url(string $path = ''): string {
    return rtrim(BASE_URL, '/') . '/' . ltrim($path, '/');
}

// Mengalihkan browser ke path tujuan di dalam aplikasi lalu menghentikan eksekusi skrip.
function redirect(string $path): void {
    header('Location: ' . url($path));
    exit;
}

// Menyimpan pesan sementara (flash) ke session untuk ditampilkan sekali setelah redirect.
function flash_set(string $tipe, string $pesan): void {
    mulai_session();
    $_SESSION['flash'] = [
        'tipe'  => $tipe,
        'pesan' => $pesan,
    ];
}

// Mengambil pesan flash dari session lalu langsung menghapusnya agar tidak muncul dua kali.
function flash_get(): ?array {
    mulai_session();
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

// Mengubah string tanggal (misal YYYY-MM-DD) menjadi format tampilan "d M Y".
function format_tanggal(?string $tanggal): string {
    if ($tanggal === null || $tanggal === '') {
        return '-';
    }
    try {
        return (new DateTimeImmutable($tanggal))->format('d M Y');
    } catch (Exception $e) {
        return $tanggal;
    }
}
