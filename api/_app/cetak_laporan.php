<?php
require_once __DIR__ . '/koneksi.php';

if (!isset($_SESSION['role']) || ($_SESSION['role'] != 'Manajer' && $_SESSION['role'] != 'Marketing')) {
    echo "<script>alert('Akses Ditolak!'); window.location='index.php';</script>";
    exit;
}

$idLaporan   = $_GET['id'] ?? 0;
$dataLaporan = scmbrom_find_by_id($dummyDb['laporan'], 'idLaporan', $idLaporan);

if (!$dataLaporan) {
    echo "<script>alert('Data laporan tidak ditemukan!'); window.location='laporan.php';</script>";
    exit;
}

$jenis        = $dataLaporan['jenis'];
$periodeAwal  = $dataLaporan['periodeAwal'];
$periodeAkhir = $dataLaporan['periodeAkhir'];

$selisih_detik = strtotime($periodeAkhir) - strtotime($periodeAwal);
$total_hari    = floor($selisih_detik / (60 * 60 * 24)) + 1;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak <?= htmlspecialchars($jenis); ?> - PT. Bromelia Indah</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #ffffff; color: #000; font-family: 'Segoe UI', Tahoma, sans-serif; }
        .table th { background-color: #f8f9fa !important; -webkit-print-color-adjust: exact; }
        @media print {
            .no-print { display: none !important; }
            .container { width: 100%; max-width: 100%; padding: 0; }
            .badge { border: 1px solid #000; color: #000 !important; background: transparent !important; }
        }
    </style>
</head>
<body onload="window.print()">

<div class="container my-4">
    <div class="d-flex justify-content-between align-items-center mb-4 no-print">
        <a href="laporan.php" class="btn btn-secondary btn-sm">Kembali</a>
        <button onclick="window.print()" class="btn btn-dark btn-sm fw-bold">Cetak Dokumen</button>
    </div>

    <div class="text-center border-bottom border-2 border-dark pb-3 mb-4">
        <h3 class="fw-bold text-uppercase mb-1">PT. BROMELIA INDAH</h3>
        <p class="text-muted mb-2">Divisi Supply Chain Management (SCM)</p>
        <h4 class="fw-bold mt-3 text-dark text-decoration-underline"><?= mb_strtoupper(htmlspecialchars($jenis)); ?></h4>
        <p class="mb-0 fw-bold">Periode: <?= date('d M Y', strtotime($periodeAwal)); ?> s/d <?= date('d M Y', strtotime($periodeAkhir)); ?> (<?= $total_hari; ?> Hari)</p>
    </div>

    <?php if ($jenis == 'Laporan Transaksi Pesanan') { ?>
        <?php
        $transaksiPeriode = array_values(array_filter($dummyDb['pesanan'], function ($p) use ($periodeAwal, $periodeAkhir) {
            return $p['Tanggal'] >= $periodeAwal && $p['Tanggal'] <= $periodeAkhir;
        }));
        usort($transaksiPeriode, fn($a, $b) => strcmp($a['Tanggal'], $b['Tanggal']));
        ?>
        <h6 class="fw-bold mb-3 text-uppercase text-secondary">A. Rincian Data Transaksi</h6>
        <table class="table table-bordered table-sm align-middle text-center mb-5">
            <thead>
                <tr>
                    <th>No</th>
                    <th>No. TRX</th>
                    <th>Tanggal</th>
                    <th>Nama Pelanggan</th>
                    <th class="text-start">Produk Dipesan</th>
                    <th>Jumlah</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $no = 1;
                $grand_total = 0;

                if (count($transaksiPeriode) > 0) {
                    foreach ($transaksiPeriode as $row) {
                        $brg = scmbrom_find_by_id($dummyDb['barang'], 'idBarang', $row['idBarang']);
                        $grand_total += $row['Jumlah'];
                ?>
                <tr>
                    <td><?= $no++; ?></td>
                    <td>TRX-00<?= $row['idPesanan']; ?></td>
                    <td><?= date('d/m/Y', strtotime($row['Tanggal'])); ?></td>
                    <td><?= htmlspecialchars($row['nama_kastamer']); ?></td>
                    <td class="text-start"><?= htmlspecialchars($brg['namaBarang'] ?? '-'); ?></td>
                    <td class="fw-bold"><?= $row['Jumlah']; ?></td>
                    <td><?= htmlspecialchars($row['Status']); ?></td>
                </tr>
                <?php } } else { echo "<tr><td colspan='7' class='py-3'>Belum ada transaksi di periode ini.</td></tr>"; } ?>
            </tbody>
            <?php if ($grand_total > 0) { ?>
            <tfoot>
                <tr>
                    <td colspan="5" class="text-end fw-bold">TOTAL KESELURUHAN BARANG KELUAR:</td>
                    <td class="fw-bold fs-5"><?= $grand_total; ?></td>
                    <td></td>
                </tr>
            </tfoot>
            <?php } ?>
        </table>

        <h6 class="fw-bold mb-3 text-uppercase text-secondary">B. Rekapitulasi Analisis (Dasar Hitung ROP & Safety Stock)</h6>
        <table class="table table-bordered table-sm align-middle text-center">
            <thead>
                <tr>
                    <th>No</th>
                    <th class="text-start">Nama Barang</th>
                    <th>Total Terjual</th>
                    <th>Rata-rata</th>
                    <th>Maksimum</th>
                    <th>LT</th>
                    <th class="bg-light">Safety Stock</th>
                    <th class="bg-light">ROP</th> 
                </tr>
            </thead>
            <tbody>
                <?php
                $rekapMap = [];
                foreach ($transaksiPeriode as $p) {
                    $idB = $p['idBarang'];
                    if (!isset($rekapMap[$idB])) {
                        $brg = scmbrom_find_by_id($dummyDb['barang'], 'idBarang', $idB);
                        $rekapMap[$idB] = [
                            'namaBarang'     => $brg['namaBarang'] ?? '-',
                            'total_terjual'  => 0,
                            'jumlah_pesanan' => 0,
                            'maks_pesanan'   => 0,
                        ];
                    }
                    $rekapMap[$idB]['total_terjual'] += $p['Jumlah'];
                    $rekapMap[$idB]['jumlah_pesanan']++;
                    if ($p['Jumlah'] > $rekapMap[$idB]['maks_pesanan']) {
                        $rekapMap[$idB]['maks_pesanan'] = $p['Jumlah'];
                    }
                }
                $rekapList = array_values($rekapMap);
                usort($rekapList, fn($a, $b) => $b['total_terjual'] <=> $a['total_terjual']);

                $no = 1;
                if (count($rekapList) > 0) {
                    foreach ($rekapList as $rekap) {
                        $tot = $rekap['total_terjual'];
                        $jml = $rekap['jumlah_pesanan'];
                        $rata_rata = ($jml > 0) ? round($tot / $jml, 2) : 0;
                        $max_sale  = $rekap['maks_pesanan'];
                        $lt = 2;

                        $safety_stock = ($max_sale - $rata_rata) * $lt;
                        $safety_stock = $safety_stock < 0 ? 0 : round($safety_stock, 2);
                        $rop = round(($rata_rata * $lt) + $safety_stock, 2);

                        $rata_rata_indo    = str_replace('.', ',', $rata_rata);
                        $safety_stock_indo = str_replace('.', ',', $safety_stock);
                        $rop_indo          = str_replace('.', ',', $rop);
                ?>
                <tr>
                    <td><?= $no++; ?></td>
                    <td class="text-start fw-bold"><?= htmlspecialchars($rekap['namaBarang']); ?></td>
                    <td class="fw-bold"><?= $tot; ?></td>
                    <td class="fw-bold"><?= $rata_rata_indo; ?></td>
                    <td class="fw-bold"><?= $max_sale; ?></td>
                    <td class="fw-bold"><?= $lt; ?> hari</td>
                    <td class="fw-bold bg-light text-success"><?= $safety_stock_indo; ?></td>
                    <td class="fw-bold bg-light text-primary"><?= $rop_indo; ?></td>
                </tr>
                <?php } } else { echo "<tr><td colspan='8' class='py-3'>Belum ada data untuk dianalisis.</td></tr>"; } ?>
            </tbody>
        </table>
        
        <p class="small text-dark mt-2 mb-0"><strong>Keterangan Rumus SCM:</strong></p>
        <p class="small text-muted mt-1 mb-1">* SS = (Penjualan Maksimum - Penjualan Rata-rata) × LT</p>
        <p class="small text-muted mt-0">* ROP = (Penjualan Rata-rata × LT) + SS</p>

    <?php } else { ?>
        
        <table class="table table-bordered table-sm align-middle text-center">
            <thead>
                <tr>
                    <th>No</th>
                    <th>No. PO</th>
                    <th class="text-start">Nama Barang</th>
                    <th>Supplier</th>
                    <th>Tanggal</th>
                    <th>Jumlah</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $no = 1;
                if (count($dummyDb['purchaseorder']) > 0) {
                    foreach ($dummyDb['purchaseorder'] as $po) {
                        $brg = scmbrom_find_by_id($dummyDb['barang'], 'idBarang', $po['idBarang']);
                ?>
                <tr>
                    <td><?= $no++; ?></td>
                    <td>PO-00<?= $po['idPO']; ?></td>
                    <td class="text-start"><?= htmlspecialchars($brg['namaBarang'] ?? '-'); ?></td>
                    <td><?= htmlspecialchars($po['namaSupplier']); ?></td>
                    <td><?= htmlspecialchars($po['tanggalPO']); ?></td>
                    <td class="fw-bold"><?= $po['jumlah']; ?></td>
                    <td><?= htmlspecialchars($po['status']); ?></td>
                </tr>
                <?php } } else { ?>
                <tr>
                    <td colspan="7" class="py-4 text-center">Belum ada data Purchase Order.</td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
        
    <?php } ?>

    <div class="row mt-5 pt-4">
        <div class="col-8"></div>
        <div class="col-4 text-center">
            <p class="mb-5">Jakarta, <?= date('d F Y'); ?><br>Mengetahui,<br><strong>Manajer Operasional</strong></p>
            <br><br><br>
            <p class="fw-bold text-decoration-underline mb-0">( _______________________ )</p>
        </div>
    </div>
</div>

</body>
</html>
