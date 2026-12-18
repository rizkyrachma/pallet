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

function hitung_umur_terlama(PDO $pdo, int $customerId): ?int {
    // 1. Ambil semua transaksi customer, urut dari yang paling lama
    $st = $pdo->prepare(
        "SELECT tipe, jumlah, tanggal FROM pallet_transactions
         WHERE customer_id = :id ORDER BY tanggal ASC, id ASC"
    );
    $st->execute([':id' => $customerId]);
    $rows = $st->fetchAll();

    // 2. Jumlahkan semua palet yang sudah kembali
    $sisaKembali = 0;
    foreach ($rows as $r) {
        if ($r['tipe'] === 'kembali') {
            $sisaKembali += (int) $r['jumlah'];
        }
    }

    // 3. Telusuri pengiriman dari yang paling lama
    foreach ($rows as $r) {
        if ($r['tipe'] !== 'keluar') {
            continue;
        }

        if ($sisaKembali >= (int) $r['jumlah']) {
            // pengiriman ini tertutup penuh oleh palet kembali
            $sisaKembali -= (int) $r['jumlah'];
            continue;
        }

        // 4. Pengiriman ini masih ada sisa, hitung umurnya
        $tanggal = new DateTimeImmutable($r['tanggal']);
        $hariIni = new DateTimeImmutable('today');
        return (int) $tanggal->diff($hariIni)->days;
    }

    // 5. Semua pengiriman sudah tertutup, tidak ada palet di luar
    return null;
}