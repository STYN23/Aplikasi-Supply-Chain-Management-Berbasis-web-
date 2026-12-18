<?php
session_start();
if (!isset($_SESSION['role']) || ($_SESSION['role'] != 'Manajer' && $_SESSION['role'] != 'Marketing')) {
    echo "<script>alert('Akses Ditolak! Modul Laporan hanya untuk Manajer dan Marketing.'); window.location='index.php';</script>";
    exit;
}

require __DIR__ . '/koneksi.php';

// ==========================================
// LOGIKA MEMBUAT LAPORAN BARU
// ==========================================
if (isset($_POST['buat_laporan'])) {
    $jenis = $_POST['jenis'];
    $periodeAwal = $_POST['periodeAwal'];
    $periodeAkhir = $_POST['periodeAkhir'];
    

    // Menghapus idManajer dari query agar menyesuaikan dengan struktur database Anda
    $queryInsert = "INSERT INTO laporan (jenis, periodeAwal, periodeAkhir) 
                    VALUES ('$jenis', '$periodeAwal', '$periodeAkhir')";
    
    if (mysqli_query($koneksi, $queryInsert)) {
        echo "<script>alert('Berhasil! Laporan baru telah di-generate.'); window.location='laporan.php';</script>";
    } else {
        echo "<script>alert('Gagal membuat laporan!');</script>";
    }
}

// Mengambil data riwayat laporan
$query = "SELECT * FROM laporan ORDER BY idLaporan DESC";
$result = mysqli_query($koneksi, $query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan SCM - PT. Bromelia Indah</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style> body { background-color: #f4f6f9; } </style>
</head>
<body>

<nav class="navbar navbar-dark bg-dark mb-4 shadow-sm">
  <div class="container">
    <a class="navbar-brand text-white fw-bold" href="index.php">
        <i class="bi bi-bar-chart-fill me-2"></i>SCM Bromelia - Modul Laporan
    </a>
    <a href="index.php" class="btn btn-outline-light btn-sm fw-bold">Kembali ke Dashboard</a>
  </div>
</nav>

<div class="container">
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
            <h5 class="mb-0 text-dark fw-bold">Rekapitulasi Laporan Operasional</h5>
            <?php if ($_SESSION['role'] == 'Marketing') { ?>
                <button class="btn btn-dark btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#modalLaporan">
                    <i class="bi bi-plus-circle me-1"></i> Generate Laporan Baru
                </button>
            <?php } ?>
        </div>
        <div class="card-body">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>ID Dokumen</th>
                        <th>Kategori Laporan</th>
                        <th>Periode Awal</th>
                        <th>Periode Akhir</th>
                        <th>Aksi / Export</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    if (mysqli_num_rows($result) > 0) {
                        while ($row = mysqli_fetch_assoc($result)) { 
                    ?>
                    <tr>
                        <td class="fw-bold text-secondary">LAP-00<?= $row['idLaporan']; ?></td>
                        <td class="fw-bold text-dark"><?= htmlspecialchars($row['jenis']); ?></td>
                        <td><?= date('d M Y', strtotime($row['periodeAwal'])); ?></td>
                        <td><?= date('d M Y', strtotime($row['periodeAkhir'])); ?></td>
                        <td>
                            <!-- Tombol ini akan membuka halaman cetak di tab baru (target="_blank") -->
                            <a href="cetak_laporan.php?id=<?= $row['idLaporan']; ?>" target="_blank" class="btn btn-sm btn-danger fw-bold shadow-sm">
                                <i class="bi bi-printer-fill me-1"></i> Cetak / PDF
                            </a>
                        </td>
                    </tr>
                    <?php 
                        }
                    } else {
                        echo "<tr><td colspan='5' class='text-center'>Belum ada data laporan.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL TAMBAH LAPORAN -->
<div class="modal fade" id="modalLaporan" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header bg-dark text-white">
        <h5 class="modal-title fw-bold"><i class="bi bi-file-earmark-bar-graph me-2"></i>Filter Laporan Baru</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form action="laporan.php" method="POST">
          <div class="modal-body">
              <div class="mb-3">
                  <label class="form-label fw-bold">Jenis / Kategori Laporan</label>
                  <select name="jenis" class="form-select" required>
                      <!-- Opsi Laporan Pesanan sudah ditambahkan di sini -->
                      <option value="Laporan Transaksi Pesanan">Laporan Transaksi Pesanan</option>
                      <option value="Laporan Pengadaan PO">Laporan Pengadaan Barang (PO)</option>
                  </select>
              </div>
              <div class="row">
                  <!-- Penambahan atribut max="<?= date('Y-m-d'); ?>" agar tidak bisa pilih tanggal maju -->
                  <div class="col-md-6 mb-3">
                      <label class="form-label fw-bold">Periode Awal</label>
                      <input type="date" name="periodeAwal" class="form-control" max="<?= date('Y-m-d'); ?>" required>
                  </div>
                  <div class="col-md-6 mb-3">
                      <label class="form-label fw-bold">Periode Akhir</label>
                      <input type="date" name="periodeAkhir" class="form-control" max="<?= date('Y-m-d'); ?>" required>
                  </div>
              </div>
          </div>
          <div class="modal-footer">
              <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
              <button type="submit" name="buat_laporan" class="btn btn-dark fw-bold">Generate Dokumen</button>
          </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>