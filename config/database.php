<?php
// Koneksi database MySQL melalui fungsi db() berbasis PDO.

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=127.0.0.1;dbname=pallet;charset=utf8mb4';
        $pdo = new PDO($dsn, 'root', '', [      // default Laragon: user root, password kosong
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}
