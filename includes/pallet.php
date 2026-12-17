<?php
// Logika inti palet: hitung_saldo, hitung_umur_terlama, dan ambil_rekap.
// Saldo = total palet keluar - total palet kembali (BR-01).
// Saldo tidak disimpan di database, selalu dihitung dari transaksi.
function hitung_saldo(PDO $pdo, int $customerId): int {
    $sql = "SELECT
              COALESCE(SUM(CASE WHEN tipe = 'keluar'  THEN jumlah END), 0)
            - COALESCE(SUM(CASE WHEN tipe = 'kembali' THEN jumlah END), 0)
            FROM pallet_transactions
            WHERE customer_id = :id";
    $st = $pdo->prepare($sql);
    $st->execute([':id' => $customerId]);
    return (int) $st->fetchColumn();
}
