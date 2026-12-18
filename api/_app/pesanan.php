<?php
session_start();
// Validasi Hak Akses
if (!isset($_SESSION['role']) || ($_SESSION['role'] != 'Marketing' && $_SESSION['role'] != 'Manajer')) {
    echo "<script>alert('Akses Ditolak! Anda tidak memiliki wewenang untuk membuka modul Pesanan.'); window.location='index.php';</script>";
    exit;
}

require __DIR__ . '/koneksi.php';

// ==========================================
// LOGIKA UNTUK MENAMBAH PESANAN BARU
// ==========================================
if (isset($_POST['simpan_pesanan'])) {
    $nama_kastamer = mysqli_real_escape_string($koneksi, $_POST['nama_kastamer']); // Tambahan Data Sesuai SQL
    $idBarang = $_POST['idBarang'];
    $jumlah = $_POST['jumlah'];
    $idMarketing = $_SESSION['id_user']; 
    $tanggal = date('Y-m-d'); 
    $status = "Diproses";

    // 1. Cek Ketersediaan Stok Terlebih Dahulu
    $cekStok = mysqli_query($koneksi, "SELECT stok FROM Barang WHERE idBarang='$idBarang'");
    $dataStok = mysqli_fetch_assoc($cekStok);

    if ($dataStok['stok'] >= $jumlah) {
        // Jika stok cukup, Insert Pesanan (termasuk nama_kastamer) & Update Stok
        $queryInsert = "INSERT INTO Pesanan (idBarang, idMarketing, Tanggal, Jumlah, Status, nama_kastamer) 
                        VALUES ('$idBarang', '$idMarketing', '$tanggal', '$jumlah', '$status', '$nama_kastamer')";
        $queryUpdate = "UPDATE Barang SET stok = stok - $jumlah WHERE idBarang='$idBarang'";
        
        if (mysqli_query($koneksi, $queryInsert) && mysqli_query($koneksi, $queryUpdate)) {
            echo "<script>alert('Berhasil! Pesanan atas nama $nama_kastamer dicatat dan stok gudang dikurangi.'); window.location='pesanan.php';</script>";
        } else {
            echo "<script>alert('Gagal mencatat pesanan sistem error!');</script>";
        }
    } else {
        // Jika stok kurang
        echo "<script>alert('Gagal! Stok barang tidak mencukupi untuk pesanan ini.'); window.location='pesanan.php';</script>";
    }
}

// ==========================================
// MENGAMBIL DATA UNTUK DITAMPILKAN
// ==========================================
// Mengambil data pesanan beserta nama kastamer
$query = "SELECT p.idPesanan, p.Tanggal, p.Jumlah, p.Status, p.nama_kastamer, b.namaBarang, m.namaMarketing 
          FROM Pesanan p
          LEFT JOIN Barang b ON p.idBarang = b.idBarang
          LEFT JOIN Marketing m ON p.idMarketing = m.idMarketing
          ORDER BY p.idPesanan DESC";
$result = mysqli_query($koneksi, $query);

// Mengambil data barang untuk pilihan di form
$queryBarang = mysqli_query($koneksi, "SELECT idBarang, namaBarang, stok FROM Barang WHERE stok > 0");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pesanan - PT. Bromelia Indah</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        body { background-color: #f4f6f9; font-family: 'Segoe UI', Tahoma, sans-serif; }
    </style>
</head>
<body>

<nav class="navbar navbar-dark bg-info mb-4 shadow-sm">
  <div class="container">
    <a class="navbar-brand text-dark fw-bold" href="index.php">
        <i class="bi bi-cart-check-fill me-2"></i> SCM Bromelia - Modul Marketing
    </a>
    <div>
        <a href="index.php" class="btn btn-outline-dark btn-sm fw-bold">Kembali ke Dashboard</a>
    </div>
  </div>
</nav>

<div class="container">
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
            <h5 class="mb-0 text-info text-dark fw-bold">Data Pesanan Pelanggan</h5>
            
            <?php if ($_SESSION['role'] == 'Marketing') { ?>
                <button class="btn btn-info btn-sm fw-bold text-white" data-bs-toggle="modal" data-bs-target="#modalTambahPesanan">
                    <i class="bi bi-plus-circle me-1"></i> Catat Pesanan Baru
                </button>
            <?php } ?>
        </div>
        
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>No. Transaksi</th>
                            <th>Tanggal</th>
                            <th>Nama Pelanggan</th> <!-- Tambahan Sesuai SQL -->
                            <th>Produk Dipesan</th>
                            <th>Jumlah</th>
                            <th>PIC Marketing</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if (mysqli_num_rows($result) > 0) {
                            while ($row = mysqli_fetch_assoc($result)) { 
                                $badgeColor = 'bg-warning text-dark';
                                if($row['Status'] == 'Selesai') $badgeColor = 'bg-success';
                                if($row['Status'] == 'Dibatalkan') $badgeColor = 'bg-danger';
                        ?>
                        <tr>
                            <td class="fw-bold text-secondary">TRX-00<?= $row['idPesanan']; ?></td>
                            <td><?= htmlspecialchars($row['Tanggal']); ?></td>
                            <td class="fw-bold text-dark"><?= htmlspecialchars($row['nama_kastamer'] ?? 'Tanpa Nama'); ?></td>
                            <td><?= htmlspecialchars($row['namaBarang'] ?? 'Barang Dihapus'); ?></td>
                            <td class="fw-bold fs-5"><?= $row['Jumlah']; ?> <small class="fs-6 fw-normal text-muted">Unit</small></td>
                            <td><i class="bi bi-person-fill text-muted me-1"></i> <?= htmlspecialchars($row['namaMarketing'] ?? '-'); ?></td>
                            <td>
                                <span class="badge <?= $badgeColor; ?>"><?= htmlspecialchars($row['Status']); ?></span>
                            </td>
                        </tr>
                        <?php 
                            }
                        } else {
                            echo "<tr><td colspan='7' class='text-center py-3'>Belum ada transaksi pesanan yang masuk.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- MODAL TAMBAH PESANAN (SESUAI DATA SQL) -->
<!-- ========================================== -->
<div class="modal fade" id="modalTambahPesanan" tabindex="-1" aria-labelledby="modalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header bg-info text-white">
        <h5 class="modal-title fw-bold" id="modalLabel"><i class="bi bi-cart-plus-fill me-2"></i>Form Pesanan Pelanggan</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form action="pesanan.php" method="POST">
          <div class="modal-body">
              
              <!-- Input Nama Pelanggan (Sesuai Class Diagram: nama_kastamer) -->
              <div class="mb-3">
                  <label class="form-label fw-bold">Nama Pelanggan (Kastamer)</label>
                  <div class="input-group">
                      <span class="input-group-text"><i class="bi bi-person-badge"></i></span>
                      <input type="text" name="nama_kastamer" class="form-control" placeholder="Masukkan nama pelanggan..." required autocomplete="off">
                  </div>
              </div>

              <div class="mb-3">
                  <label class="form-label fw-bold">Barang yang Dipesan</label>
                  <select name="idBarang" class="form-select" required>
                      <option value="" selected disabled>-- Pilih Tanaman / Barang --</option>
                      <?php while ($brg = mysqli_fetch_assoc($queryBarang)) { ?>
                          <option value="<?= $brg['idBarang']; ?>">
                              <?= $brg['namaBarang']; ?> (Sisa Stok: <?= $brg['stok']; ?>)
                          </option>
                      <?php } ?>
                  </select>
              </div>

              <div class="mb-3">
                  <label class="form-label fw-bold">Jumlah Pesanan</label>
                  <div class="input-group">
                      <input type="number" name="jumlah" class="form-control" placeholder="Contoh: 10" min="1" required>
                      <span class="input-group-text">Unit</span>
                  </div>
              </div>

          </div>
          <div class="modal-footer">
              <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
              <button type="submit" name="simpan_pesanan" class="btn btn-info text-white fw-bold">Simpan Transaksi</button>
          </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>