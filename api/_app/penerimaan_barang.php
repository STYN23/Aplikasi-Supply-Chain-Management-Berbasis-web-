<?php
session_start();
// Validasi Hak Akses: Hanya Staf Gudang dan Manajer
if (!isset($_SESSION['role']) || ($_SESSION['role'] != 'Staf Gudang' && $_SESSION['role'] != 'Manajer')) {
    echo "<script>alert('Akses Ditolak! Modul ini khusus Staf Gudang.'); window.location='index.php';</script>";
    exit;
}

require __DIR__ . '/koneksi.php';

// ==========================================
// LOGIKA STAF GUDANG MENERIMA BARANG MASUK
// ==========================================
if (isset($_POST['terima_barang'])) {
    $idPO = $_POST['id_po'];
    $idBarang = $_POST['id_barang'];
    $jumlahPO = $_POST['jumlah'];

    // 1. Update penambahan stok fisik di tabel Barang (masuk ke data stok_barang.php)
    $queryUpdateStok = "UPDATE barang SET stok = stok + $jumlahPO WHERE idBarang = '$idBarang'";
    
    // 2. Update status PO menjadi 'Selesai' (agar terkirim notifikasinya ke Staf Keuangan)
    $queryUpdatePO = "UPDATE purchaseorder SET status = 'Selesai', status_po = 'Selesai' WHERE idPO = '$idPO'";
    
    if (mysqli_query($koneksi, $queryUpdateStok) && mysqli_query($koneksi, $queryUpdatePO)) {
        echo "<script>alert('Barang berhasil diterima! Stok otomatis bertambah di data stok barang dan notifikasi dikirim ke Keuangan.'); window.location='penerimaan_barang.php';</script>";
    } else {
        echo "<script>alert('Terjadi kesalahan sistem saat memproses data.');</script>";
    }
}

// Mengambil data Surat PO 
// Mengambil po.* memastikan kolom bukti_bayar ikut terpanggil
$query = "SELECT po.*, b.namaBarang FROM purchaseorder po 
          LEFT JOIN barang b ON po.idBarang = b.idBarang 
          ORDER BY po.idPO DESC";
$result = mysqli_query($koneksi, $query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barang Masuk - PT. Bromelia Indah</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style> body { background-color: #f4f6f9; font-family: 'Segoe UI', Tahoma, sans-serif;} </style>
</head>
<body>

<nav class="navbar navbar-dark bg-success mb-4 shadow-sm">
  <div class="container">
    <a class="navbar-brand fw-bold" href="index.php"><i class="bi bi-box-arrow-in-down me-2"></i>SCM Bromelia - Penerimaan Barang Masuk</a>
    <a href="index.php" class="btn btn-outline-light btn-sm fw-bold">Kembali ke Dashboard</a>
  </div>
</nav>

<div class="container">
    <div class="card shadow-sm border-0 border-top border-success border-4">
        <div class="card-header bg-white py-3">
            <h5 class="mb-0 text-dark fw-bold">Daftar Barang Masuk (Dari PO Manajer)</h5>
            <small class="text-muted">Staf gudang melakukan validasi penerimaan barang dari Supplier yang sudah dibayar oleh Keuangan.</small>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>No. Surat PO</th>
                            <th>Tgl Pengajuan</th>
                            <th>Nama Supplier</th>
                            <th>Barang Masuk</th>
                            <th>Jumlah</th>
                            <th>Dokumen Bukti Bayar</th> <!-- Kolom Baru -->
                            <th>Status Saat Ini</th>
                            <th>Aksi Gudang</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if (mysqli_num_rows($result) > 0) {
                            while ($row = mysqli_fetch_assoc($result)) { 
                                // Ambil status dari database (mendukung status atau status_po)
                                $statusPO = $row['status_po'] ?? $row['status'] ?? 'Pending';
                        ?>
                        <tr>
                            <td class="fw-bold text-secondary">PO-00<?= $row['idPO']; ?></td>
                            <td><?= $row['tanggalPO'] ?? $row['tanggal'] ?? '-'; ?></td>
                            <td><i class="bi bi-truck text-muted me-1"></i> <?= htmlspecialchars($row['namaSupplier'] ?? $row['supplier'] ?? 'Supplier A'); ?></td>
                            <td class="text-success fw-bold"><?= htmlspecialchars($row['namaBarang']); ?></td>
                            <td class="fs-5 fw-bold"><?= $row['jumlah']; ?> <small class="text-muted fs-6">Unit</small></td>
                            
                            <!-- BAGIAN MENAMPILKAN BUKTI BAYAR DARI KEUANGAN -->
                            <td>
                                <?php if (!empty($row['bukti_bayar'])) { ?>
                                    <a href="uploads/<?= $row['bukti_bayar']; ?>" target="_blank" class="btn btn-sm btn-outline-info fw-bold">
                                        <i class="bi bi-file-earmark-text"></i> Lihat Bukti
                                    </a>
                                <?php } else { ?>
                                    <span class="text-muted small"><i>Belum Tersedia</i></span>
                                <?php } ?>
                            </td>

                            <td>
                                <?php if ($statusPO == 'Pending') { ?>
                                    <span class="badge bg-warning text-dark">Menunggu Manajer</span>
                                <?php } elseif ($statusPO == 'Menunggu Pembayaran') { ?>
                                    <span class="badge bg-secondary">Menunggu Pembayaran Keuangan</span>
                                <?php } elseif ($statusPO == 'Dibayar Lunas') { ?>
                                    <span class="badge bg-primary">Siap Diterima (Dalam Pengiriman)</span>
                                <?php } else { ?>
                                    <span class="badge bg-success">Selesai Diterima</span>
                                <?php } ?>
                            </td>
                            <td>
                                <?php 
                                // Tombol Terima Barang HANYA BISA DIKLIK jika statusnya sudah 'Dibayar Lunas' (oleh Keuangan)
                                if (($statusPO == 'Dibayar Lunas' || $statusPO == 'Disetujui Manajer') && $_SESSION['role'] == 'Staf Gudang') { 
                                ?>
                                    <form action="penerimaan_barang.php" method="POST">
                                        <input type="hidden" name="id_po" value="<?= $row['idPO']; ?>">
                                        <input type="hidden" name="id_barang" value="<?= $row['idBarang']; ?>">
                                        <input type="hidden" name="jumlah" value="<?= $row['jumlah']; ?>">
                                        <button type="submit" name="terima_barang" class="btn btn-success btn-sm fw-bold shadow-sm" onclick="return confirm('Apakah fisik barang sudah dicek? Stok akan otomatis bertambah ke halaman stok barang.');">
                                            <i class="bi bi-check-circle-fill me-1"></i> Terima Barang
                                        </button>
                                    </form>
                                <?php } elseif ($statusPO == 'Selesai' || $statusPO == 'Diterima Gudang') { ?>
                                    <span class="text-success fw-bold small"><i class="bi bi-check-all"></i> Masuk Stok</span>
                                <?php } else { ?>
                                    <span class="text-muted small">Menunggu Keuangan</span>
                                <?php } ?>
                            </td>
                        </tr>
                        <?php 
                            } 
                        } else {
                            echo "<tr><td colspan='8' class='text-center py-4 text-muted'>Belum ada data Surat PO.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>