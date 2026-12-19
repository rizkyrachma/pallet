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

// Rekap semua customer: total keluar, total kembali, saldo, umur palet di luar, dan status tindak lanjut.
function ambil_rekap(PDO $pdo, ?string $cari = null): array {
    $sql = "SELECT
                c.id,
                c.nama,
                COALESCE(SUM(CASE WHEN t.tipe = 'keluar'  THEN t.jumlah END), 0) AS total_keluar,
                COALESCE(SUM(CASE WHEN t.tipe = 'kembali' THEN t.jumlah END), 0) AS total_kembali
            FROM customers c
            LEFT JOIN pallet_transactions t ON t.customer_id = c.id";

    $params = [];
    if ($cari !== null && trim($cari) !== '') {
        $sql .= ' WHERE c.nama LIKE :cari';
        $params[':cari'] = '%' . trim($cari) . '%';
    }

    $sql .= ' GROUP BY c.id, c.nama ORDER BY c.nama ASC';

    $st = $pdo->prepare($sql);
    $st->execute($params);
    $rows = $st->fetchAll();

    $hasil = [];
    foreach ($rows as $r) {
        $customerId = (int) $r['id'];
        $saldo = hitung_saldo($pdo, $customerId);
        $umurHari = $saldo > 0 ? hitung_umur_terlama($pdo, $customerId) : null;
        $perluTindakLanjut = $umurHari !== null && $umurHari > UMUR_BATAS_HARI;

        $hasil[] = [
            'id'                  => $customerId,
            'nama'                => $r['nama'],
            'total_keluar'        => (int) $r['total_keluar'],
            'total_kembali'       => (int) $r['total_kembali'],
            'saldo'               => $saldo,
            'umur_hari'           => $umurHari,
            'perlu_tindak_lanjut' => $perluTindakLanjut,
        ];
    }

    return $hasil;
}

// Membuat nomor surat jalan otomatis per tipe dan tanggal (BR-06): KLR-YYYYMMDD-NNN / KBL-YYYYMMDD-NNN.
function buat_nomor_surat_jalan(PDO $pdo, string $tipe, string $tanggal): string {
    if ($tipe !== 'keluar' && $tipe !== 'kembali') {
        throw new InvalidArgumentException('Tipe transaksi tidak valid.');
    }

    $kode = $tipe === 'keluar' ? 'KLR' : 'KBL';
    $tglFormat = (new DateTimeImmutable($tanggal))->format('Ymd');
    $awalan = $kode . '-' . $tglFormat . '-';

    $st = $pdo->prepare(
        "SELECT COUNT(*) FROM pallet_transactions
         WHERE tipe = :tipe AND no_surat_jalan LIKE :awalan"
    );
    $st->execute([
        ':tipe'   => $tipe,
        ':awalan' => $awalan . '%',
    ]);

    $urut = (int) $st->fetchColumn() + 1;
    return $awalan . str_pad((string) $urut, 3, '0', STR_PAD_LEFT);
}

// Mengambil seluruh transaksi satu customer dalam 1 query lalu memilahnya menjadi log keluar dan kembali.
function ambil_log_customer(PDO $pdo, int $customerId): array {
    $st = $pdo->prepare(
        "SELECT
            t.id,
            t.tipe,
            t.tanggal,
            t.no_surat_jalan,
            t.jumlah,
            t.kondisi,
            t.catatan,
            u.username AS pencatat
         FROM pallet_transactions t
         JOIN users u ON u.id = t.created_by
         WHERE t.customer_id = :id
         ORDER BY t.tanggal DESC, t.id DESC"
    );
    $st->execute([':id' => $customerId]);
    $rows = $st->fetchAll();

    $keluar = [];
    $kembali = [];
    $totalKeluar = 0;
    $totalKembali = 0;

    foreach ($rows as $r) {
        $jumlah = (int) $r['jumlah'];
        if ($r['tipe'] === 'keluar') {
            $keluar[] = $r;
            $totalKeluar += $jumlah;
        } else {
            $kembali[] = $r;
            $totalKembali += $jumlah;
        }
    }

    return [
        'keluar'        => $keluar,
        'kembali'       => $kembali,
        'total_keluar'  => $totalKeluar,
        'total_kembali' => $totalKembali,
    ];
}
