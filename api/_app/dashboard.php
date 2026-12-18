<?php
session_start();

if (!isset($_SESSION['role'])) {
    header("Location: login.php");
    exit;
}

$nama_user = $_SESSION['nama'] ?? 'Pengguna';
$role_user = $_SESSION['role'];

require __DIR__ . '/koneksi.php';

// Menghitung Total Barang & Stok
$queryBarang = mysqli_query($koneksi, "SELECT COUNT(idBarang) AS jenis_barang, SUM(stok) AS total_stok FROM Barang");
$dataBarang = mysqli_fetch_assoc($queryBarang);

// Menghitung Total Pesanan
$queryPesanan = mysqli_query($koneksi, "SELECT COUNT(idPesanan) AS total_pesanan FROM Pesanan");
$dataPesanan = mysqli_fetch_assoc($queryPesanan);

// Menghitung Total PO
$queryPO = mysqli_query($koneksi, "SELECT COUNT(idPO) AS total_po FROM PurchaseOrder");
$dataPO = mysqli_fetch_assoc($queryPO);


$queryKritis = mysqli_query($koneksi, "SELECT namaBarang, stok, batas_rop FROM Barang WHERE stok <= batas_rop");
$jumlahKritis = mysqli_num_rows($queryKritis);


// 1. Preview Stok (Hanya Staf Gudang)
$queryStokGudang = mysqli_query($koneksi, "SELECT idBarang, namaBarang, stok, batas_rop FROM Barang ORDER BY stok ASC LIMIT 5");

// 2. Preview Pesanan (Hanya Marketing) 
$queryPesananTerbaru = mysqli_query($koneksi, "SELECT idPesanan, nama_kastamer, Tanggal, Status FROM Pesanan ORDER BY idPesanan DESC LIMIT 5");

// 3. Preview Pembayaran PO (Hanya Staf Keuangan)
$queryPembayaranTerbaru = mysqli_query($koneksi, "SELECT idPO, tanggalPO, namaSupplier, jumlah, status_po FROM PurchaseOrder ORDER BY idPO DESC LIMIT 5");

// 4. Laporan Eksekutif PO (Hanya Manajer)
$queryPOPending = mysqli_query($koneksi, "SELECT po.idPO, po.tanggalPO, po.jumlah, po.namaSupplier, po.status, b.namaBarang 
                                          FROM PurchaseOrder po 
                                          LEFT JOIN Barang b ON po.idBarang = b.idBarang 
                                          WHERE po.status = 'Pending' ORDER BY po.idPO DESC LIMIT 5");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard SCM - PT. Bromelia Indah</title>
     <link rel="icon" href="assets/Brom.png" type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    
    <style>
        body { background-color: #f4f6f9; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .sidebar { background-color: #212529; min-height: 100vh; color: #fff; }
        .sidebar .brand { font-size: 1.25rem; font-weight: bold; color: #20c997; text-decoration: none; display: block; }
        .nav-link { color: #c2c7d0; margin-bottom: 5px; border-radius: 5px; transition: all 0.3s; }
        .nav-link:hover, .nav-link.active { background-color: #20c997; color: #fff; }
        .widget-card { border: none; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); transition: transform 0.2s; }
        .widget-card:hover { transform: translateY(-5px); }
        .widget-icon { font-size: 2.5rem; opacity: 0.8; }
        
        /* Animasi kedip untuk Notifikasi */
        .pulse-alert { animation: pulse 2s infinite; }
        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(220, 53, 69, 0.4); }
            70% { box-shadow: 0 0 0 10px rgba(220, 53, 69, 0); }
            100% { box-shadow: 0 0 0 0 rgba(220, 53, 69, 0); }
        }
    </style>
</head>
<body>

<div class="d-flex">
    <!-- SIDEBAR KIRI -->
    <div class="sidebar p-3 d-none d-md-block" style="width: 260px;">
        <a href="index.php" class="brand text-center mb-4 mt-2">
            <i class="bi bi-tree-fill me-2 text-success"></i>BROMELIA.INDAH
        </a>
        <hr class="text-secondary">
        <ul class="nav flex-column mt-3">
            <li class="nav-item">
                <a class="nav-link active" href="index.php"><i class="bi bi-grid-1x2-fill me-2"></i> Dashboard Utama</a>
            </li>
            
            <li class="nav-item mt-3 mb-1 text-uppercase text-secondary small fw-bold">Menu Operasional</li>
            
            <?php if ($role_user == 'Staf Gudang' || $role_user == 'Manajer') { ?>
            <li class="nav-item">
                <a class="nav-link" href="stok_barang.php"><i class="bi bi-box-seam-fill me-2"></i> Stok & Keluar</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="penerimaan_barang.php"><i class="bi bi-box-arrow-in-down me-2"></i> Barang Masuk (PO)</a>
            </li>
            <?php } ?>

            <?php if ($role_user == 'Marketing' || $role_user == 'Manajer') { ?>
            <li class="nav-item">
                <a class="nav-link" href="pesanan.php"><i class="bi bi-cart-check-fill me-2"></i> Kelola Pesanan</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="po.php"><i class="bi bi-file-earmark-text-fill me-2"></i> Purchase Order (PO)</a>
            </li>
            <?php } ?>

            <?php if ($role_user == 'Staf Keuangan' || $role_user == 'Manajer') { ?>
            <li class="nav-item">
                <a class="nav-link" href="pembayaran.php"><i class="bi bi-wallet2 me-2"></i> Pembayaran Invoice</a>
            </li>
            <?php } ?>

            <!-- MENU LAPORAN -->
            <li class="nav-item mt-3 mb-1 text-uppercase text-secondary small fw-bold">Laporan & Analitik</li>
            <li class="nav-item">
                <a class="nav-link" href="laporan.php"><i class="bi bi-bar-chart-fill me-2"></i> Laporan SCM Lengkap</a>
            </li>
            
            <li class="nav-item mt-3 mb-1 text-uppercase text-secondary small fw-bold">Pengaturan</li>
            <li class="nav-item">
                <a class="nav-link text-danger" href="logout.php"><i class="bi bi-box-arrow-left me-2"></i> Keluar / Logout</a>
            </li>
        </ul>
    </div>

    <!-- KONTEN UTAMA -->
    <div class="flex-grow-1">
        <!-- TOP NAVBAR -->
        <nav class="navbar navbar-expand bg-white shadow-sm px-4 py-3">
            <div class="d-flex align-items-center">
                <h5 class="mb-0 fw-bold text-dark">Sistem Informasi SCM</h5>
            </div>
            <div class="ms-auto d-flex align-items-center">
                <div class="me-3 text-end">
                    <div class="fw-bold text-dark" style="font-size: 14px;"><?= htmlspecialchars($nama_user); ?></div>
                    <div class="text-success fw-bold" style="font-size: 12px;"><?= $role_user; ?></div>
                </div>
                <img src="https://ui-avatars.com/api/?name=<?= urlencode($nama_user); ?>&background=20c997&color=fff" alt="User" class="rounded-circle" width="40" height="40">
            </div>
        </nav>

        <div class="container-fluid p-4">
            
            
            <?php if (($role_user == 'Manajer' || $role_user == 'Marketing') && $jumlahKritis > 0) { ?>
                <div class="alert alert-danger shadow-sm border-0 border-start border-danger border-5 pulse-alert mb-4" role="alert">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="fw-bold mb-1 text-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>Permintaan Restock dari Gudang!</h5>
                            <p class="mb-2 text-dark">Terdapat <strong><?= $jumlahKritis; ?> jenis barang</strong> yang telah menyentuh batas minimum (Reorder Point):</p>
                            <ul class="mb-0 fw-bold text-dark">
                                <?php while($kritis = mysqli_fetch_assoc($queryKritis)) { ?>
                                    <li><?= $kritis['namaBarang']; ?> <span class="text-danger">(Sisa: <?= $kritis['stok']; ?> Unit)</span></li>
                                <?php } ?>
                            </ul>
                        </div>
                        <div class="text-end ms-3">
                            <a href="po.php" class="btn btn-danger fw-bold shadow-sm">
                                <i class="bi <?= $role_user == 'Manajer' ? 'bi-check-circle' : 'bi-file-earmark-plus'; ?> me-1"></i> 
                                <?= $role_user == 'Manajer' ? 'Cek Validasi PO' : 'Buat Surat PO'; ?>
                            </a>
                        </div>
                    </div>
                </div>
            <?php } ?>

            <!-- Banner Selamat Datang -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card bg-success text-white border-0 shadow-sm" style="border-radius: 12px; background: linear-gradient(45deg, #198754, #20c997);">
                        <div class="card-body p-4">
                            <h4 class="fw-bold">Dashboard <?= $role_user; ?></h4>
                            <p class="mb-0">Selamat datang di SCM PT. Bromelia Indah. Berikut adalah ringkasan informasi sistem secara real-time.</p>
                        </div>
                    </div>
                </div>
            </div>

            <
            <div class="row g-4 mb-4">
                <div class="col-md-6 col-lg-3">
                    <div class="card widget-card bg-white h-100">
                        <div class="card-body d-flex justify-content-between align-items-center p-4">
                            <div>
                                <h6 class="text-muted fw-bold mb-1">Jenis Barang</h6>
                                <h2 class="mb-0 fw-bold text-dark"><?= $dataBarang['jenis_barang'] ?? 0; ?></h2>
                            </div>
                            <div class="widget-icon text-primary"><i class="bi bi-tags-fill"></i></div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6 col-lg-3">
                    <div class="card widget-card bg-white h-100">
                        <div class="card-body d-flex justify-content-between align-items-center p-4">
                            <div>
                                <h6 class="text-muted fw-bold mb-1">Total Stok Fisik</h6>
                                <h2 class="mb-0 fw-bold text-dark"><?= $dataBarang['total_stok'] ?? 0; ?></h2>
                            </div>
                            <div class="widget-icon text-success"><i class="bi bi-box-seam-fill"></i></div>
                        </div>
                    </div>
                </div>

                <div class="col-md-6 col-lg-3">
                    <div class="card widget-card bg-white h-100">
                        <div class="card-body d-flex justify-content-between align-items-center p-4">
                            <div>
                                <h6 class="text-muted fw-bold mb-1">Total Pesanan</h6>
                                <h2 class="mb-0 fw-bold text-dark"><?= $dataPesanan['total_pesanan'] ?? 0; ?></h2>
                            </div>
                            <div class="widget-icon text-warning"><i class="bi bi-cart-check-fill"></i></div>
                        </div>
                    </div>
                </div>

                <div class="col-md-6 col-lg-3">
                    <div class="card widget-card bg-white h-100">
                        <div class="card-body d-flex justify-content-between align-items-center p-4">
                            <div>
                                <h6 class="text-muted fw-bold mb-1">Surat PO (Pengadaan)</h6>
                                <h2 class="mb-0 fw-bold text-dark"><?= $dataPO['total_po'] ?? 0; ?></h2>
                            </div>
                            <div class="widget-icon text-danger"><i class="bi bi-file-earmark-text-fill"></i></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                
                
                <?php if ($role_user == 'Manajer') { ?>
                <div class="col-12 mb-4">
                    <div class="card border-0 shadow-sm border-top border-primary border-4">
                        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                            <h6 class="mb-0 fw-bold text-primary"><i class="bi bi-clipboard2-data-fill me-2"></i>Laporan Eksekutif: PO Menunggu Validasi</h6>
                            <a href="po.php" class="btn btn-sm btn-primary fw-bold shadow-sm">Buka Modul PO</a>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover table-striped mb-0 align-middle text-center">
                                    <thead class="table-light">
                                        <tr>
                                            <th>No. PO</th>
                                            <th>Tanggal</th>
                                            <th class="text-start">Barang yang Dipesan</th>
                                            <th>Supplier</th>
                                            <th>Jumlah</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        if (mysqli_num_rows($queryPOPending) > 0) {
                                            while($po = mysqli_fetch_assoc($queryPOPending)) { 
                                        ?>
                                        <tr>
                                            <td class="fw-bold">PO-00<?= $po['idPO']; ?></td>
                                            <td><?= $po['tanggalPO']; ?></td>
                                            <td class="text-start fw-bold text-dark"><?= $po['namaBarang']; ?></td>
                                            <td><?= $po['namaSupplier']; ?></td>
                                            <td class="fw-bold text-primary"><?= $po['jumlah']; ?> Unit</td>
                                            <td><span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split"></i> Butuh Persetujuan Anda</span></td>
                                        </tr>
                                        <?php } } else { echo '<tr><td colspan="6" class="text-muted py-4">Semua PO telah tervalidasi. Tidak ada tugas tertunda.</td></tr>'; } ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <?php } ?>

                
                <?php if ($role_user == 'Staf Gudang') { ?>
                <div class="col-12 mb-4">
                    <div class="card border-0 shadow-sm border-top border-success border-4">
                        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                            <h6 class="mb-0 fw-bold text-success"><i class="bi bi-box-seam me-2"></i>Preview Stok Barang Terkini</h6>
                            <a href="stok_barang.php" class="btn btn-sm btn-success fw-bold shadow-sm">Ke Modul Gudang</a>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover table-striped mb-0 align-middle text-center">
                                    <thead class="table-light">
                                        <tr>
                                            <th width="5%">No</th>
                                            <th class="text-start">Nama Barang / Tanaman</th>
                                            <th width="15%">Stok Tersedia</th>
                                            <th width="15%">Batas ROP</th>
                                            <th width="15%">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $no = 1;
                                        if($queryStokGudang) {
                                            while($stokGudang = mysqli_fetch_assoc($queryStokGudang)) { 
                                                $badge = ($stokGudang['stok'] <= $stokGudang['batas_rop']) ? '<span class="badge bg-danger rounded-pill px-3">Kritis</span>' : '<span class="badge bg-success rounded-pill px-3">Aman</span>';
                                        ?>
                                        <tr>
                                            <td><?= $no++; ?></td>
                                            <td class="text-start fw-semibold"><?= htmlspecialchars($stokGudang['namaBarang']); ?></td>
                                            <td class="fw-bold fs-6"><?= $stokGudang['stok']; ?></td>
                                            <td><?= $stokGudang['batas_rop']; ?></td>
                                            <td><?= $badge; ?></td>
                                        </tr>
                                        <?php } } ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <?php } ?>

                
                <?php if ($role_user == 'Marketing') { ?>
                <div class="col-12 mb-4">
                    <div class="card border-0 shadow-sm border-top border-info border-4">
                        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                            <h6 class="mb-0 fw-bold text-info"><i class="bi bi-cart-check me-2"></i>Pesanan Masuk Terbaru</h6>
                            <a href="pesanan.php" class="btn btn-sm btn-info fw-bold text-white shadow-sm">Kelola Pesanan</a>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover table-striped mb-0 align-middle text-center">
                                    <thead class="table-light">
                                        <tr>
                                            <th>No</th>
                                            <th>ID Pesanan</th>
                                            <th class="text-start">Nama Kastamer</th>
                                            <th>Tanggal</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $no = 1;
                                        if($queryPesananTerbaru) {
                                            while($psn = mysqli_fetch_assoc($queryPesananTerbaru)) { 
                                                $badgePsn = 'bg-warning text-dark';
                                                if($psn['Status'] == 'Selesai') $badgePsn = 'bg-success';
                                                if($psn['Status'] == 'Dibatalkan') $badgePsn = 'bg-danger';
                                        ?>
                                        <tr>
                                            <td><?= $no++; ?></td>
                                            <td class="fw-bold text-secondary">TRX-00<?= $psn['idPesanan']; ?></td>
                                            <td class="text-start fw-bold text-dark"><?= htmlspecialchars($psn['nama_kastamer']); ?></td>
                                            <td><?= htmlspecialchars($psn['Tanggal']); ?></td>
                                            <td><span class="badge <?= $badgePsn; ?>"><?= htmlspecialchars($psn['Status']); ?></span></td>
                                        </tr>
                                        <?php } } ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <?php } ?>

                <!-- ======================================================== -->
                <!-- 4. DASHBOARD KHUSUS STAF KEUANGAN -->
                <!-- ======================================================== -->
                <?php if ($role_user == 'Staf Keuangan') { ?>
                <div class="col-12 mb-4">
                    <div class="card border-0 shadow-sm border-top border-warning border-4">
                        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                            <h6 class="mb-0 fw-bold text-warning text-dark"><i class="bi bi-wallet2 me-2"></i>Tagihan PO Menunggu Pembayaran</h6>
                            <a href="pembayaran.php" class="btn btn-sm btn-warning fw-bold text-dark shadow-sm">Modul Pembayaran</a>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover table-striped mb-0 align-middle text-center">
                                    <thead class="table-light">
                                        <tr>
                                            <th>No</th>
                                            <th>Nomor PO</th>
                                            <th class="text-start">Nama Supplier</th>
                                            <th>Jumlah Pesanan</th>
                                            <th>Status Pembayaran</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $no = 1;
                                        if($queryPembayaranTerbaru) {
                                            while($pay = mysqli_fetch_assoc($queryPembayaranTerbaru)) { 
                                                $badgePay = $pay['status_po'] == 'Dibayar Lunas' ? '<span class="badge bg-success">Lunas</span>' : '<span class="badge bg-danger pulse-alert">Belum Dibayar</span>';
                                        ?>
                                        <tr>
                                            <td><?= $no++; ?></td>
                                            <td class="fw-bold">PO-<?= $pay['idPO']; ?></td>
                                            <td class="text-start"><?= htmlspecialchars($pay['namaSupplier']); ?></td>
                                            <td class="fw-bold"><?= $pay['jumlah']; ?> Unit</td>
                                            <td><?= $badgePay; ?></td>
                                        </tr>
                                        <?php } } ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <?php } ?>

            </div>

        </div> 
    </div> 
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>