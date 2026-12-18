<?php
/**
 * Mode Aplikasi Dummy (Tanpa Koneksi MySQL)
 * - Menyediakan data awal realistis SCM PT. Bromelia Indah.
 * - Menyimpan perubahan sementara di file JSON (/tmp) agar fitur CRUD interaktif tetap berjalan.
 * - Menyinkronkan sesi login lewat signed cookie agar login bertahan di lingkungan serverless Vercel.
 */

define('SCMBROM_SESSION_COOKIE', 'scmbrom_session');
define('SCMBROM_SESSION_SECRET', 'scmbrom-dummy-secret-2026');

function scmbrom_is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

function scmbrom_session_init(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!isset($_SESSION['role']) && !empty($_COOKIE[SCMBROM_SESSION_COOKIE])) {
        $raw = $_COOKIE[SCMBROM_SESSION_COOKIE];
        $parts = explode('.', $raw, 2);
        if (count($parts) === 2) {
            [$payloadB64, $sig] = $parts;
            $expected = hash_hmac('sha256', $payloadB64, SCMBROM_SESSION_SECRET);
            if (hash_equals($expected, $sig)) {
                $data = json_decode(base64_decode(strtr($payloadB64, '-_', '+/')), true);
                if (is_array($data) && !empty($data['role'])) {
                    $_SESSION['id_user'] = $data['id_user'] ?? 1;
                    $_SESSION['nama']    = $data['nama'] ?? 'Pengguna';
                    $_SESSION['role']    = $data['role'];
                }
            }
        }
    }
}

function scmbrom_save_session(): void
{
    $payload = json_encode([
        'id_user' => $_SESSION['id_user'] ?? 1,
        'nama'    => $_SESSION['nama'] ?? 'Pengguna',
        'role'    => $_SESSION['role'] ?? '',
    ]);
    $payloadB64 = rtrim(strtr(base64_encode($payload), '+/', '-_'), '=');
    $sig = hash_hmac('sha256', $payloadB64, SCMBROM_SESSION_SECRET);
    setcookie(SCMBROM_SESSION_COOKIE, $payloadB64 . '.' . $sig, [
        'expires'  => time() + 86400,
        'path'     => '/',
        'secure'   => scmbrom_is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function scmbrom_clear_session(): void
{
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
    setcookie(SCMBROM_SESSION_COOKIE, '', [
        'expires'  => time() - 3600,
        'path'     => '/',
        'secure'   => scmbrom_is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function scmbrom_seed_data(): array
{
    return [
        'marketing' => [
            ['idMarketing' => 1, 'namaMarketing' => 'fulan21', 'username' => 'fulan21', 'password' => '12345'],
        ],
        'staffgudang' => [
            ['idStaff' => 1, 'namaStaff' => 'fulan', 'username' => 'fulan23', 'password' => '12345'],
        ],
        'manajer' => [
            ['idManajer' => 1, 'namaManajer' => 'Andi Manajer', 'username' => 'manajer2', 'password' => '12345'],
            ['idManajer' => 2, 'namaManajer' => 'Siti Direktur', 'username' => 'direktur1', 'password' => 'rahasia123'],
        ],
        'staffkeuangan' => [
            ['idUser' => 1, 'nama' => 'fulan13', 'username' => 'keuangan1', 'password' => '12345'],
        ],
        'barang' => [
            ['idBarang' => 1, 'namaBarang' => 'Lily Oriental', 'kategori' => 'Tanaman Hias', 'stok' => 24, 'asalBarang' => 'Supplier Flora Indah', 'batas_rop' => 80, 'penjualan_rata' => 40, 'penjualan_maks' => 70, 'lead_time_rata' => 1, 'lead_time_maks' => 2, 'satuan' => 'Unit'],
            ['idBarang' => 2, 'namaBarang' => 'Lisianthus', 'kategori' => 'Tanaman Hias', 'stok' => 42, 'asalBarang' => 'Supplier Flora Indah', 'batas_rop' => 70, 'penjualan_rata' => 35, 'penjualan_maks' => 49, 'lead_time_rata' => 1, 'lead_time_maks' => 2, 'satuan' => 'Unit'],
            ['idBarang' => 4, 'namaBarang' => 'Rose (Mawar)', 'kategori' => 'Tanaman Hias', 'stok' => 68, 'asalBarang' => 'CV. Bunga Nusantara', 'batas_rop' => 100, 'penjualan_rata' => 60, 'penjualan_maks' => 80, 'lead_time_rata' => 1, 'lead_time_maks' => 2, 'satuan' => 'Unit'],
            ['idBarang' => 9, 'namaBarang' => 'Gerbera', 'kategori' => 'Tanaman Hias', 'stok' => 32, 'asalBarang' => 'Supplier Flora Indah', 'batas_rop' => 60, 'penjualan_rata' => 55, 'penjualan_maks' => 68, 'lead_time_rata' => 1, 'lead_time_maks' => 2, 'satuan' => 'Unit'],
        ],
        'pesanan' => [
            ['idPesanan' => 1, 'idMarketing' => 1, 'idBarang' => 1, 'Tanggal' => '2026-07-20', 'Jumlah' => 40, 'Status' => 'Diproses', 'nama_kastamer' => 'pelanggan1'],
            ['idPesanan' => 2, 'idMarketing' => 1, 'idBarang' => 4, 'Tanggal' => '2026-07-21', 'Jumlah' => 50, 'Status' => 'Diproses', 'nama_kastamer' => 'pelanggan2'],
            ['idPesanan' => 3, 'idMarketing' => 1, 'idBarang' => 4, 'Tanggal' => '2026-07-22', 'Jumlah' => 40, 'Status' => 'Diproses', 'nama_kastamer' => 'pelanggan1.1'],
            ['idPesanan' => 4, 'idMarketing' => 1, 'idBarang' => 4, 'Tanggal' => '2026-07-23', 'Jumlah' => 30, 'Status' => 'Diproses', 'nama_kastamer' => 'pelanggan1.3'],
            ['idPesanan' => 5, 'idMarketing' => 1, 'idBarang' => 1, 'Tanggal' => '2026-07-24', 'Jumlah' => 20, 'Status' => 'Diproses', 'nama_kastamer' => 'pelanggan2.2'],
            ['idPesanan' => 6, 'idMarketing' => 1, 'idBarang' => 1, 'Tanggal' => '2026-07-25', 'Jumlah' => 25, 'Status' => 'Diproses', 'nama_kastamer' => 'pelanggan2.3'],
            ['idPesanan' => 7, 'idMarketing' => 1, 'idBarang' => 9, 'Tanggal' => '2026-07-26', 'Jumlah' => 20, 'Status' => 'Diproses', 'nama_kastamer' => 'kastamer1'],
            ['idPesanan' => 8, 'idMarketing' => 1, 'idBarang' => 9, 'Tanggal' => '2026-07-27', 'Jumlah' => 30, 'Status' => 'Diproses', 'nama_kastamer' => 'kastamer2'],
            ['idPesanan' => 9, 'idMarketing' => 1, 'idBarang' => 9, 'Tanggal' => '2026-07-28', 'Jumlah' => 25, 'Status' => 'Diproses', 'nama_kastamer' => 'kastamer3'],
            ['idPesanan' => 10, 'idMarketing' => 1, 'idBarang' => 2, 'Tanggal' => '2026-07-29', 'Jumlah' => 35, 'Status' => 'Diproses', 'nama_kastamer' => 'kastamer4'],
            ['idPesanan' => 11, 'idMarketing' => 1, 'idBarang' => 2, 'Tanggal' => '2026-07-30', 'Jumlah' => 25, 'Status' => 'Diproses', 'nama_kastamer' => 'kastamer5'],
            ['idPesanan' => 12, 'idMarketing' => 1, 'idBarang' => 2, 'Tanggal' => '2026-07-30', 'Jumlah' => 15, 'Status' => 'Diproses', 'nama_kastamer' => 'kastamer'],
        ],
        'purchaseorder' => [
            ['idPO' => 1, 'idBarang' => 1, 'idMarketing' => 1, 'tanggalPO' => '2026-08-01', 'jumlah' => 120, 'namaSupplier' => 'Supplier Flora Indah', 'status' => 'Pending', 'status_po' => 'Pending', 'bukti_bayar' => null],
            ['idPO' => 2, 'idBarang' => 4, 'idMarketing' => 1, 'tanggalPO' => '2026-08-02', 'jumlah' => 100, 'namaSupplier' => 'CV. Bunga Nusantara', 'status' => 'Menunggu Pembayaran', 'status_po' => 'Menunggu Pembayaran', 'bukti_bayar' => null],
            ['idPO' => 3, 'idBarang' => 2, 'idMarketing' => 1, 'tanggalPO' => '2026-08-03', 'jumlah' => 80, 'namaSupplier' => 'Supplier Flora Indah', 'status' => 'Dibayar Lunas', 'status_po' => 'Dibayar Lunas', 'bukti_bayar' => 'BUKTI_PO_10_1785127139.png'],
            ['idPO' => 4, 'idBarang' => 9, 'idMarketing' => 1, 'tanggalPO' => '2026-08-04', 'jumlah' => 60, 'namaSupplier' => 'Supplier Flora Indah', 'status' => 'Selesai', 'status_po' => 'Selesai', 'bukti_bayar' => 'BUKTI_PO_11_1785577539.jpg'],
        ],
        'laporan' => [
            ['idLaporan' => 15, 'jenis' => 'Laporan Pengadaan PO', 'periodeAwal' => '2026-07-25', 'periodeAkhir' => '2026-08-04'],
            ['idLaporan' => 25, 'jenis' => 'Laporan Transaksi Pesanan', 'periodeAwal' => '2026-07-20', 'periodeAkhir' => '2026-07-30'],
        ],
        'notifikasi' => [
            ['idNotif' => 1, 'role_tujuan' => 'Marketing', 'pesan' => '<strong>INFO GUDANG:</strong> Stok <strong>Lily Oriental</strong> telah kritis. Mohon Marketing segera menerbitkan PO sebanyak <strong>120</strong> unit.', 'tanggal' => '2026-08-20 14:56:46', 'status_baca' => 'Belum'],
            ['idNotif' => 2, 'role_tujuan' => 'Marketing', 'pesan' => '<strong>INFO GUDANG:</strong> Stok <strong>Gerbera</strong> telah kritis. Mohon Marketing segera menerbitkan PO sebanyak <strong>38</strong> unit.', 'tanggal' => '2026-08-08 18:23:33', 'status_baca' => 'Sudah'],
        ],
    ];
}

function scmbrom_store_path(): string
{
    return rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'scmbrom_dummy_db.json';
}

function scmbrom_db_load(): array
{
    $path = scmbrom_store_path();
    if (is_file($path)) {
        $json = @file_get_contents($path);
        $data = $json ? json_decode($json, true) : null;
        if (is_array($data) && isset($data['barang'], $data['pesanan'], $data['purchaseorder'])) {
            return $data;
        }
    }
    $seed = scmbrom_seed_data();
    @file_put_contents($path, json_encode($seed, JSON_PRETTY_PRINT));
    return $seed;
}

function scmbrom_db_save(array $db): bool
{
    return @file_put_contents(scmbrom_store_path(), json_encode($db, JSON_PRETTY_PRINT)) !== false;
}

function scmbrom_next_id(array $rows, string $pk): int
{
    $max = 0;
    foreach ($rows as $row) {
        if (isset($row[$pk]) && (int) $row[$pk] > $max) {
            $max = (int) $row[$pk];
        }
    }
    return $max + 1;
}

function scmbrom_find_by_id(array $rows, string $pk, $id): ?array
{
    foreach ($rows as $row) {
        if (isset($row[$pk]) && (string) $row[$pk] === (string) $id) {
            return $row;
        }
    }
    return null;
}

scmbrom_session_init();
$dummyDb = scmbrom_db_load();
