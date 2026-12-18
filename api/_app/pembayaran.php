<?php
session_start();
// Akses halaman tetap diizinkan untuk Keuangan & Manajer (agar manajer bisa memantau)
if (!isset($_SESSION['role']) || ($_SESSION['role'] != 'Staf Keuangan' && $_SESSION['role'] != 'Manajer')) {
    echo "<script>alert('Akses Ditolak! Khusus Staf Keuangan & Manajer.'); window.location='index.php';</script>";
    exit;
}

require __DIR__ . '/koneksi.php';
$nama_user = $_SESSION['nama'] ?? 'Pengguna';
$role_user = $_SESSION['role'];

// PROSES UPLOAD BUKTI PEMBAYARAN
if (isset($_POST['upload_bukti'])) {
    // Validasi Keamanan Ekstra: Pastikan yang submit benar-benar Staf Keuangan
    if ($_SESSION['role'] != 'Staf Keuangan') {
        echo "<script>alert('Aksi Ditolak! Hanya Staf Keuangan yang memiliki wewenang mengupload bukti pembayaran.'); window.location='pembayaran.php';</script>";
        exit;
    }

    $idPO = $_POST['idPO'];
    
    // Proses File Gambar/PDF
    $nama_file = $_FILES['bukti_bayar']['name'];
    $tmp_file = $_FILES['bukti_bayar']['tmp_name'];
    
    // Gunakan folder uploads lokal jika writable, fallback ke /tmp saat di Vercel serverless
    $dir_uploads = "uploads/";
    if (!is_dir($dir_uploads) && is_writable('.')) {
        mkdir($dir_uploads, 0777, true);
    }
    if (!is_writable($dir_uploads)) {
        $dir_uploads = rtrim(sys_get_temp_dir(), '/\\') . '/uploads/';
        if (!is_dir($dir_uploads)) {
            mkdir($dir_uploads, 0777, true);
        }
    }
    
    // Ubah nama file agar unik dan tidak tertimpa
    $ext = pathinfo($nama_file, PATHINFO_EXTENSION); 
    $nama_file_baru = "BUKTI_PO_" . $idPO . "_" . time() . "." . $ext;
    
    $folder_tujuan = $dir_uploads . $nama_file_baru;
    
    // Pindahkan file ke folder uploads
    if (move_uploaded_file($tmp_file, $folder_tujuan)) {
        // Update status PO menjadi 'Dibayar Lunas' dan simpan nama file bukti bayar
        $queryUpdate = "UPDATE PurchaseOrder SET status_po = 'Dibayar Lunas', status = 'Dibayar Lunas', bukti_bayar = '$nama_file_baru' WHERE idPO = '$idPO'";
        
        if (mysqli_query($koneksi, $queryUpdate)) {
            echo "<script>alert('Invoice berhasil diupload! Informasi telah diteruskan ke Staf Gudang untuk penerimaan barang.'); window.location='pembayaran.php';</script>";
        } else {
            echo "<script>alert('Gagal mengupdate database.');</script>";
        }
    } else {
        echo "<script>alert('Gagal mengupload file bukti pembayaran.');</script>";
    }
}

// Mengambil data PO 
$queryPO = "SELECT * FROM PurchaseOrder ORDER BY idPO DESC";
$resultPO = mysqli_query($koneksi, $queryPO);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keuangan & Pembayaran PO - PT. Bromelia Indah</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style> body { background-color: #f4f6f9; } </style>
</head>
<body>

<nav class="navbar navbar-dark bg-primary mb-4 shadow-sm">
  <div class="container">
    <a class="navbar-brand fw-bold" href="index.php"><i class="bi bi-wallet2 me-2"></i>Modul Keuangan & Invoice</a>
    <div class="ms-auto d-flex align-items-center">
        <span class="text-white me-3 small">Login sebagai: <strong><?= $role_user; ?></strong></span>
        <a href="index.php" class="btn btn-outline-light btn-sm"><i class="bi bi-arrow-left"></i> Kembali</a>
    </div>
  </div>
</nav>

<div class="container">
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3">
            <h5 class="mb-0 text-primary fw-bold">Daftar Tagihan Purchase Order (PO)</h5>
            <small class="text-muted">Upload bukti pembayaran agar barang dapat segera diproses oleh Gudang.</small>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle text-center">
                    <thead class="table-primary">
                        <tr>
                            <th>No PO</th>
                            <th>Tanggal PO</th>
                            <th>Supplier</th>
                            <th>Status Pembayaran & Bukti</th>
                            <th>Aksi Keuangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if (mysqli_num_rows($resultPO) > 0) {
                            while ($row = mysqli_fetch_assoc($resultPO)) { 
                                // Cek status dari database
                                $status = $row['status_po'] ?? $row['status'] ?? 'Menunggu Pembayaran';
                        ?>
                        <tr>
                            <td class="fw-bold text-secondary">PO-<?= $row['idPO']; ?></td>
                            <td><?= $row['tanggal'] ?? $row['tanggalPO'] ?? '-'; ?></td>
                            <td><?= $row['supplier'] ?? $row['namaSupplier'] ?? 'Supplier A'; ?></td>
                            
                            <!-- BAGIAN STATUS & HASIL INVOICE -->
                            <td>
                                <!-- Menampilkan Badge Status -->
                                <?php if ($status == 'Dibayar Lunas') { ?>
                                    <span class="badge bg-primary p-2"><i class="bi bi-truck"></i> Lunas - Menunggu Gudang</span>
                                <?php } elseif ($status == 'Selesai' || $status == 'Diterima Gudang') { ?>
                                    <span class="badge bg-success p-2"><i class="bi bi-check-all"></i> Selesai (Barang Diterima)</span>
                                <?php } else { ?>
                                    <span class="badge bg-warning text-dark p-2"><i class="bi bi-hourglass-split"></i> Belum Dibayar</span>
                                <?php } ?>

                                <!-- Menampilkan Tombol Lihat Invoice jika sudah diupload -->
                                <?php if (!empty($row['bukti_bayar'])) { ?>
                                    <br>
                                    <a href="uploads/<?= $row['bukti_bayar']; ?>" target="_blank" class="btn btn-sm btn-outline-info mt-2">
                                        <i class="bi bi-file-earmark-text"></i> Lihat Bukti
                                    </a>
                                <?php } ?>
                            </td>

                            <!-- BAGIAN AKSI KEUANGAN -->
                            <td>
                                <?php if ($status == 'Selesai' || $status == 'Diterima Gudang') { ?>
                                    <span class="text-success fw-bold small"><i class="bi bi-patch-check-fill"></i> Transaksi Tuntas</span>
                                <?php } elseif ($status == 'Dibayar Lunas') { ?>
                                    <span class="text-primary fw-bold small"><i class="bi bi-box-seam"></i> Menunggu Gudang</span>
                                <?php } else { ?>
                                    
                                    <!-- Logika Pembatasan Hak Akses Tombol Upload -->
                                    <?php if ($_SESSION['role'] == 'Staf Keuangan') { ?>
                                        <!-- Tombol Buka Modal Upload (Hanya untuk Staf Keuangan) -->
                                        <button class="btn btn-sm btn-primary fw-bold" data-bs-toggle="modal" data-bs-target="#modalBayar<?= $row['idPO']; ?>">
                                            <i class="bi bi-cloud-upload"></i> Upload Invoice
                                        </button>

                                        <!-- Modal Upload Invoice -->
                                        <div class="modal fade text-start" id="modalBayar<?= $row['idPO']; ?>" tabindex="-1">
                                          <div class="modal-dialog">
                                            <div class="modal-content">
                                              <div class="modal-header bg-primary text-white">
                                                <h5 class="modal-title">Upload Bukti Pembayaran PO-<?= $row['idPO']; ?></h5>
                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                              </div>
                                              <form action="" method="POST" enctype="multipart/form-data">
                                                  <div class="modal-body">
                                                      <input type="hidden" name="idPO" value="<?= $row['idPO']; ?>">
                                                      <div class="alert alert-info small">
                                                          Pastikan Anda telah melakukan transfer ke Supplier sebelum mengupload bukti.
                                                      </div>
                                                      <div class="mb-3">
                                                          <label class="form-label fw-bold">Pilih File Bukti Transfer / Invoice</label>
                                                          <input type="file" name="bukti_bayar" class="form-control" accept=".jpg,.jpeg,.png,.pdf" required>
                                                          <small class="text-muted">Format: JPG, PNG, atau PDF</small>
                                                      </div>
                                                  </div>
                                                  <div class="modal-footer">
                                                      <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                      <button type="submit" name="upload_bukti" class="btn btn-primary"><i class="bi bi-send-check"></i> Simpan & Teruskan ke Gudang</button>
                                                  </div>
                                              </form>
                                            </div>
                                          </div>
                                        </div>
                                        <!-- End Modal -->
                                    <?php } else { ?>
                                        <!-- Tampilan untuk Manajer yang memantau -->
                                        <span class="text-muted small"><i class="bi bi-hourglass"></i> Menunggu Aksi Keuangan</span>
                                    <?php } ?>

                                <?php } ?>
                            </td>
                        </tr>
                        <?php 
                            } 
                        } else {
                            echo "<tr><td colspan='5' class='text-center'>Belum ada tagihan PO.</td></tr>";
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