<?php
session_start();
// Validasi Hak Akses (Marketing, Manajer, Staf Gudang)
if (!isset($_SESSION['role']) || ($_SESSION['role'] != 'Marketing' && $_SESSION['role'] != 'Manajer' && $_SESSION['role'] != 'Staf Gudang')) {
    echo "<script>alert('Akses Ditolak!'); window.location='index.php';</script>";
    exit;
}

require __DIR__ . '/koneksi.php';

// =====================================================================
// [AUTO-CREATE] BUAT TABEL NOTIFIKASI JIKA BELUM ADA DI DATABASE
// =====================================================================
$buatTabelNotif = "CREATE TABLE IF NOT EXISTS `notifikasi` (
  `idNotif` int(11) NOT NULL AUTO_INCREMENT,
  `role_tujuan` varchar(50) NOT NULL,
  `pesan` text NOT NULL,
  `tanggal` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status_baca` enum('Belum','Sudah') DEFAULT 'Belum',
  PRIMARY KEY (`idNotif`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
mysqli_query($koneksi, $buatTabelNotif);
// =====================================================================

// ==========================================
// TANDAI NOTIFIKASI DIBACA
// ==========================================
if (isset($_GET['baca_notif'])) {
    $idNotif = $_GET['baca_notif'];
    mysqli_query($koneksi, "UPDATE notifikasi SET status_baca = 'Sudah' WHERE idNotif = '$idNotif'");
    echo "<script>window.location='po.php';</script>";
    exit;
}

// ==========================================
// [GUDANG] HANYA MENGIRIM NOTIFIKASI KE MARKETING (TIDAK BUAT PO)
// ==========================================
if (isset($_POST['ajukan_restock_otomatis'])) {
    $idBarang = $_POST['idBarang'];
    $jumlah = $_POST['rekomendasi_jumlah']; 
    
    $queryBarang = mysqli_query($koneksi, "SELECT namaBarang FROM barang WHERE idBarang='$idBarang'");
    $dataBarang = mysqli_fetch_assoc($queryBarang);
    $namaBarangNotif = $dataBarang['namaBarang'];

    // HANYA INSERT KE TABEL NOTIFIKASI
    $pesanNotif = "<strong>INFO GUDANG:</strong> Stok <strong>$namaBarangNotif</strong> telah kritis. Mohon Marketing segera menerbitkan PO sebanyak <strong>$jumlah</strong> unit.";
    
    $queryNotif = "INSERT INTO notifikasi (role_tujuan, pesan, status_baca) VALUES ('Marketing', '$pesanNotif', 'Belum')";
    
    if (mysqli_query($koneksi, $queryNotif)) {
        echo "<script>alert('Berhasil! Pemberitahuan stok kritis telah dikirim ke Marketing.'); window.location='stok_barang.php';</script>";
    } else {
        echo "<script>alert('Gagal mengirim pemberitahuan.'); window.location='stok_barang.php';</script>";
    }
    exit; 
}

// ==========================================
// [MARKETING] LOGIKA MENYIMPAN PO BARU (HANYA MARKETING)
// ==========================================
if (isset($_POST['simpan_po'])) {
    if ($_SESSION['role'] != 'Marketing') {
        echo "<script>alert('Akses Ditolak! Hanya Marketing yang dapat menerbitkan PO.'); window.location='po.php';</script>";
        exit;
    }

    $idBarang = $_POST['idBarang'];
    $jumlah = $_POST['jumlah']; 
    $idMarketing = $_SESSION['id_user'] ?? 1; 
    $tanggal = date('Y-m-d'); 
    
    $querySupplier = mysqli_query($koneksi, "SELECT asalBarang FROM barang WHERE idBarang='$idBarang'");
    $dataSupplier = mysqli_fetch_assoc($querySupplier);
    $namaSupplier = $dataSupplier['asalBarang'] ?? 'Supplier Umum';

    $status = "Pending";

    // DI SINI PO BARU BENAR-BENAR DIBUAT
    $queryInsert = "INSERT INTO purchaseorder (idBarang, idMarketing, tanggalPO, jumlah, namaSupplier, status, status_po) 
                    VALUES ('$idBarang', '$idMarketing', '$tanggal', '$jumlah', '$namaSupplier', '$status', '$status')";
    
    if (mysqli_query($koneksi, $queryInsert)) {
        echo "<script>alert('Berhasil! PO diterbitkan oleh Marketing. Menunggu persetujuan Manajer.'); window.location='po.php';</script>";
    } else {
        echo "<script>alert('Gagal menyimpan PO.');</script>";
    }
}

// ==========================================
// [MANAJER] LOGIKA MENYETUJUI PO (HANYA MANAJER)
// ==========================================
if (isset($_POST['setujui_po'])) {
    if ($_SESSION['role'] != 'Manajer') {
        echo "<script>alert('Akses Ditolak! Hanya Manajer yang dapat memvalidasi PO.'); window.location='po.php';</script>";
        exit;
    }

    $idPO = $_POST['id_po'];
    $querySetuju = "UPDATE purchaseorder SET status = 'Menunggu Pembayaran', status_po = 'Menunggu Pembayaran' WHERE idPO = '$idPO'";
    
    if (mysqli_query($koneksi, $querySetuju)) {
        echo "<script>alert('PO Disetujui! Data diteruskan ke Keuangan untuk proses pembayaran.'); window.location='po.php';</script>";
    }
}

// Mengambil data PO
$query = "SELECT po.idPO, po.tanggalPO, po.jumlah, po.namaSupplier, po.status, b.namaBarang, m.namaMarketing 
          FROM purchaseorder po
          LEFT JOIN barang b ON po.idBarang = b.idBarang
          LEFT JOIN marketing m ON po.idMarketing = m.idMarketing
          ORDER BY po.idPO DESC";
$result = mysqli_query($koneksi, $query);

// Mengambil data barang (diperlukan untuk modal Marketing)
$queryBarang = mysqli_query($koneksi, "SELECT idBarang, namaBarang, asalBarang, stok, penjualan_rata, penjualan_maks, lead_time_rata, lead_time_maks, satuan FROM barang");

// Cek Notifikasi Untuk Marketing
$jumlahNotif = 0;
$qNotif = null;
if ($_SESSION['role'] == 'Marketing') {
    $qNotif = mysqli_query($koneksi, "SELECT * FROM notifikasi WHERE role_tujuan='Marketing' AND status_baca='Belum' ORDER BY idNotif DESC");
    $jumlahNotif = mysqli_num_rows($qNotif);
}

// AMBIL DATA LAPORAN UNTUK SINKRONISASI REKOMENDASI (SAMA DENGAN DI GUDANG)
$queryLaporan = mysqli_query($koneksi, "SELECT * FROM laporan WHERE jenis = 'Laporan Transaksi Pesanan' ORDER BY idLaporan DESC LIMIT 1");
$dataLaporan = mysqli_fetch_assoc($queryLaporan);
if ($dataLaporan) {
    $periodeAwal = $dataLaporan['periodeAwal'];
    $periodeAkhir = $dataLaporan['periodeAkhir'];
    $selisih_detik = strtotime($periodeAkhir) - strtotime($periodeAwal);
    $total_hari_laporan = floor($selisih_detik / (60 * 60 * 24)) + 1;
} else {
    $periodeAwal = date('Y-m-d', strtotime('-30 days'));
    $periodeAkhir = date('Y-m-d');
    $total_hari_laporan = 30;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Purchase Order (PO) - PT. Bromelia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style> body { background-color: #f4f6f9; } </style>
</head>
<body>

<nav class="navbar navbar-dark bg-secondary mb-4 shadow-sm">
  <div class="container">
    <a class="navbar-brand text-white fw-bold" href="index.php"><i class="bi bi-file-earmark-text-fill me-2"></i>Modul Pengadaan (PO)</a>
    <a href="index.php" class="btn btn-outline-light btn-sm fw-bold">Kembali ke Dashboard</a>
  </div>
</nav>

<div class="container">
    
    <!-- TAMPILAN NOTIFIKASI KHUSUS MARKETING -->
    <?php if ($_SESSION['role'] == 'Marketing' && $jumlahNotif > 0) { ?>
        <div class="alert alert-warning shadow-sm border-0 mb-4">
            <h6 class="fw-bold mb-3"><i class="bi bi-bell-fill text-danger me-2"></i> Pemberitahuan dari Gudang (<?= $jumlahNotif; ?> Belum dibaca)</h6>
            <div class="list-group">
                <?php while ($notif = mysqli_fetch_assoc($qNotif)) { ?>
                    <div class="list-group-item list-group-item-warning d-flex justify-content-between align-items-center">
                        <span class="small"><?= $notif['pesan']; ?> <span class="text-muted ms-2">(<?= $notif['tanggal']; ?>)</span></span>
                        <a href="po.php?baca_notif=<?= $notif['idNotif']; ?>" class="btn btn-sm btn-outline-dark rounded-pill" style="font-size:0.8rem;">Tandai Selesai</a>
                    </div>
                <?php } ?>
            </div>
        </div>
    <?php } ?>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
            <h5 class="mb-0 text-secondary fw-bold">
                Daftar Purchase Order ke Supplier 
                <?php if ($_SESSION['role'] == 'Manajer') { ?>
                    <span class="badge bg-info text-dark fs-6 ms-2">Mode: View & Validasi Only</span>
                <?php } ?>
            </h5>
            
            <!-- TOMBOL TERBITKAN PO HANYA MUNCUL UNTUK MARKETING -->
            <?php if ($_SESSION['role'] == 'Marketing') { ?>
                <button class="btn btn-secondary btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#modalTambahPO">
                    <i class="bi bi-plus-circle me-1"></i> Terbitkan PO Baru
                </button>
            <?php } ?>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>No. PO</th>
                            <th>Tanggal</th>
                            <th>Dibuat Oleh</th>
                            <th>Barang & Supplier</th>
                            <th>Jumlah</th>
                            <th>Status</th>
                            <th>Aksi / Validasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if (mysqli_num_rows($result) > 0) {
                            while ($row = mysqli_fetch_assoc($result)) { 
                                $warnaStatus = 'bg-secondary';
                                if ($row['status'] == 'Menunggu Pembayaran') $warnaStatus = 'bg-warning text-dark';
                                if ($row['status'] == 'Dibayar Lunas') $warnaStatus = 'bg-primary';
                                if ($row['status'] == 'Diterima Gudang' || $row['status'] == 'Selesai') $warnaStatus = 'bg-success';
                        ?>
                        <tr>
                            <td class="fw-bold">PO-00<?= $row['idPO']; ?></td>
                            <td><?= $row['tanggalPO']; ?></td>
                            <td>
                                <i class="bi bi-person me-1"></i> 
                                <?= $row['namaMarketing'] ? $row['namaMarketing'] : '<span class="text-secondary fw-bold">Staf Gudang / Sistem</span>'; ?>
                            </td>
                            <td>
                                <span class="fw-bold d-block"><?= $row['namaBarang']; ?></span>
                                <small class="text-muted"><i class="bi bi-truck"></i> <?= $row['namaSupplier']; ?></small>
                            </td>
                            <td class="fw-bold fs-5 text-primary"><?= $row['jumlah']; ?></td>
                            <td><span class="badge <?= $warnaStatus; ?>"><?= $row['status']; ?></span></td>
                            <td>
                                <?php if ($_SESSION['role'] == 'Manajer' && $row['status'] == 'Pending') { ?>
                                    <form action="po.php" method="POST">
                                        <input type="hidden" name="id_po" value="<?= $row['idPO']; ?>">
                                        <button type="submit" name="setujui_po" class="btn btn-sm btn-primary fw-bold shadow-sm" onclick="return confirm('Setujui PO ini dan kirim ke Keuangan?');">
                                            <i class="bi bi-check-circle"></i> Validasi PO
                                        </button>
                                    </form>
                                <?php } elseif ($row['status'] == 'Pending') { ?>
                                    <span class="text-muted small"><i class="bi bi-hourglass-split"></i> Menunggu Validasi Manajer</span>
                                <?php } elseif ($row['status'] == 'Menunggu Pembayaran') { ?>
                                    <span class="text-warning text-dark small fw-bold"><i class="bi bi-wallet2"></i> Diproses Keuangan</span>
                                <?php } elseif ($row['status'] == 'Dibayar Lunas') { ?>
                                    <span class="text-primary small fw-bold"><i class="bi bi-box-seam"></i> Menunggu Gudang</span>
                                <?php } else { ?>
                                    <span class="text-success small fw-bold"><i class="bi bi-check2-all"></i> Selesai</span>
                                <?php } ?>
                            </td>
                        </tr>
                        <?php } } else { echo "<tr><td colspan='7' class='text-center'>Belum ada data Purchase Order.</td></tr>"; } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- MODAL TERBITKAN PO OLEH MARKETING -->
<?php if ($_SESSION['role'] == 'Marketing') { ?>
<div class="modal fade" id="modalTambahPO" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header bg-secondary text-white">
        <h5 class="modal-title fw-bold"><i class="bi bi-file-earmark-plus"></i> Form Terbit PO (Marketing)</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form action="po.php" method="POST">
          <div class="modal-body bg-light">
              <div class="alert alert-info border-0 small">
                  <i class="bi bi-info-circle-fill me-1"></i> Silakan pilih barang. Sistem akan otomatis menampilkan jumlah pesanan yang disarankan (dengan mengalkulasi ROP, Safety Stock, <strong>dan telah dikurangi Stok Fisik gudang saat ini</strong>).
              </div>
              
              <div class="mb-3">
                  <label class="form-label fw-bold">Pilih Barang</label>
                  <select name="idBarang" id="pilihBarang" class="form-select" required>
                      <option value="" selected disabled>-- Pilih Tanaman --</option>
                      <?php 
                      while ($brg = mysqli_fetch_assoc($queryBarang)) { 
                          $idB = $brg['idBarang'];
                          $stokFisik = $brg['stok'];
                          
                          // ============================================================
                          // AMBIL DATA TRANSAKSI SAMA PERSIS SEPERTI DI GUDANG (BARU)
                          // ============================================================
                          $qT = mysqli_query($koneksi, "SELECT SUM(Jumlah) as tot, COUNT(*) as jml FROM pesanan WHERE idBarang = '$idB' AND Tanggal BETWEEN '$periodeAwal' AND '$periodeAkhir'");
                          $lap = mysqli_fetch_assoc($qT);
                          $totJual = $lap['tot'] ?? 0;
                          $jmlPesanan = $lap['jml'] ?? 0;

                          $qM = mysqli_query($koneksi, "SELECT MAX(Jumlah) as maks FROM pesanan WHERE idBarang = '$idB' AND Tanggal BETWEEN '$periodeAwal' AND '$periodeAkhir'");
                          $maxJualLap = mysqli_fetch_assoc($qM)['maks'] ?? 0;
                          
                          if ($jmlPesanan > 0) {
                              $avg_sale = round($totJual / $jmlPesanan, 2);
                              $max_sale = $maxJualLap;
                          } else {
                              $avg_sale = round($brg['penjualan_rata'], 2);
                              $max_sale = $brg['penjualan_maks'];
                          }
                          
                          // 1. LEAD TIME DIKUNCI 2 HARI
                          $lt = 2; 

                          // 2. HITUNG SAFETY STOCK (SS)
                          $safety_stock = ($max_sale - $avg_sale) * $lt;
                          $safety_stock = $safety_stock < 0 ? 0 : round($safety_stock, 2); 
                          
                          // 3. HITUNG ROP
                          $rop = round(($avg_sale * $lt) + $safety_stock, 2);
                          
                          // 4. HITUNG JUMLAH PO AGAR MENCAPAI BATAS ROP
                          // Rumus: ROP - Stok Fisik
                          $rekomendasi_pesan = ceil($rop - $stokFisik); 

                          // Jika hasil kurang dari 1 (artinya stok masih di atas ROP), default ke 0
                          if ($rekomendasi_pesan < 1) {
                              $rekomendasi_pesan = 0;
                          }
                          // ============================================================
                      ?>
                          <option value="<?= $brg['idBarang']; ?>" data-supplier="<?= htmlspecialchars($brg['asalBarang']); ?>" data-jumlah="<?= $rekomendasi_pesan; ?>" data-satuan="<?= htmlspecialchars($brg['satuan']); ?>">
                              <?= $brg['namaBarang']; ?> (Stok Tersisa: <?= $stokFisik; ?>)
                          </option>
                      <?php } ?>
                  </select>
              </div>

              <div class="mb-3">
                  <label class="form-label fw-bold">Supplier Tujuan</label>
                  <input type="text" id="infoSupplier" class="form-control bg-white text-dark fw-bold" value="-- Otomatis terpilih dari barang --" readonly>
              </div>
              
              <div class="mb-3">
                  <label class="form-label fw-bold">Jumlah Pesanan (PO)</label>
                  <input type="number" name="jumlah" id="jumlahPesanan" class="form-control fw-bold text-primary fs-5" placeholder="0" min="1" required>
                  
                  <div class="mt-2">
                      <span id="badgeRekomendasi" class="badge bg-success py-2 px-3 fs-6 d-none">
                          <i class="bi bi-calculator"></i> Batas Pemesanan (PO): <strong id="angkaRekomendasi">0</strong>
                      </span>
                      <small class="text-muted d-block mt-1">*Angka di atas adalah hasil <strong>Batas ROP dikurangi Stok Fisik</strong> agar stok kembali ke batas aman.</small>
                  </div>
              </div>
          </div>
          <div class="modal-footer">
              <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
              <button type="submit" name="simpan_po" class="btn btn-secondary fw-bold">Terbitkan PO</button>
          </div>
      </form>
    </div>
  </div>
</div>

<script>
document.getElementById('pilihBarang').addEventListener('change', function() {
    var selectedOption = this.options[this.selectedIndex];
    var namaSupplier = selectedOption.getAttribute('data-supplier');
    var jumlahRekomendasi = parseInt(selectedOption.getAttribute('data-jumlah'));
    
    document.getElementById('infoSupplier').value = namaSupplier ? namaSupplier : 'Tidak ada supplier terdaftar';
    
    // Set nilai form input persis dengan angka notifikasi gudang
    // Jika jumlahRekomendasi = 0 (karena stok berlimpah), ubah input jadi 1 sebagai default minimal form
    document.getElementById('jumlahPesanan').value = jumlahRekomendasi > 0 ? jumlahRekomendasi : 1;
    
    // Tampilkan lencana info rekomendasi
    var badge = document.getElementById('badgeRekomendasi');
    badge.classList.remove('d-none'); 
    
    if (jumlahRekomendasi > 0) {
        badge.classList.replace('bg-secondary', 'bg-success');
        // KATA 'Unit' DIGANTI MENJADI 'Tangkai'
        document.getElementById('angkaRekomendasi').innerText = jumlahRekomendasi + ' Tangkai';
    } else {
        // Warning jika stok ternyata masih cukup
        badge.classList.replace('bg-success', 'bg-secondary');
        document.getElementById('angkaRekomendasi').innerText = '0 (Stok masih mencukupi / aman)';
    }
});
</script>
<?php } ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>