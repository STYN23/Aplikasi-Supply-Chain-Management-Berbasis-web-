<?php
session_start();
if (!isset($_SESSION['role']) || ($_SESSION['role'] != 'Staf Gudang' && $_SESSION['role'] != 'Manajer')) {
    echo "<script>alert('Akses Ditolak!'); window.location='index.php';</script>";
    exit;
}

require __DIR__ . '/koneksi.php';

// ==========================================
// LOGIKA SIMPAN BARANG BARU
// ==========================================
if (isset($_POST['simpan_barang'])) {
    $namaBarang = mysqli_real_escape_string($koneksi, $_POST['namaBarang'] ?? '');
    $kategori   = mysqli_real_escape_string($koneksi, $_POST['kategori'] ?? '');
    $asalBarang = mysqli_real_escape_string($koneksi, $_POST['asalBarang'] ?? '-'); 
    $stok       = $_POST['stok'] ?? 0;
    $satuan     = mysqli_real_escape_string($koneksi, $_POST['satuan'] ?? 'Unit');

    $penjualan_rata = $_POST['penjualan_rata'] ?? 0;
    $penjualan_maks = $_POST['penjualan_maks'] ?? 0;
    $lead_time_rata = $_POST['lead_time_rata'] ?? 0;
    $lead_time_maks = $_POST['lead_time_maks'] ?? 0;

    $queryInsert = "INSERT INTO Barang (namaBarang, kategori, asalBarang, stok, batas_rop, penjualan_rata, penjualan_maks, lead_time_rata, lead_time_maks, satuan) 
                    VALUES ('$namaBarang', '$kategori', '$asalBarang', '$stok', 0, '$penjualan_rata', '$penjualan_maks', '$lead_time_rata', '$lead_time_maks', '$satuan')";
    
    if (mysqli_query($koneksi, $queryInsert)) {
        echo "<script>alert('Produk baru berhasil ditambahkan!'); window.location='stok_barang.php';</script>";
    }
}

// ======================================================================
// MENGAMBIL DATA LAPORAN SEBELUMNYA
// ======================================================================
$queryLaporan = mysqli_query($koneksi, "SELECT * FROM Laporan WHERE jenis = 'Laporan Transaksi Pesanan' ORDER BY idLaporan DESC LIMIT 1");
$dataLaporan = mysqli_fetch_assoc($queryLaporan);

if ($dataLaporan) {
    $periodeAwal = $dataLaporan['periodeAwal'];
    $periodeAkhir = $dataLaporan['periodeAkhir'];
    
    $selisih_detik = strtotime($periodeAkhir) - strtotime($periodeAwal);
    $total_hari_laporan = floor($selisih_detik / (60 * 60 * 24)) + 1;
    
    $infoLaporan = "Berdasarkan Laporan (" . date('d M Y', strtotime($periodeAwal)) . " s/d " . date('d M Y', strtotime($periodeAkhir)) . ")";
} else {
    $periodeAwal = date('Y-m-d', strtotime('-30 days'));
    $periodeAkhir = date('Y-m-d');
    $total_hari_laporan = 30;
    $infoLaporan = "Berdasarkan Transaksi 30 Hari Terakhir";
}

// ======================================================================
// AMBIL SEMUA DATA BARANG KE DALAM ARRAY 
// ======================================================================
$query = "SELECT * FROM Barang ORDER BY idBarang DESC";
$result = mysqli_query($koneksi, $query);

$daftarBarang = [];
if (mysqli_num_rows($result) > 0) {
    while ($r = mysqli_fetch_assoc($result)) {
        $daftarBarang[] = $r;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Stok & ROP Laporan - PT. Bromelia Indah</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style> body { background-color: #f4f6f9; } </style>
</head>
<body>

<nav class="navbar navbar-dark bg-success mb-4 shadow-sm">
  <div class="container">
    <a class="navbar-brand fw-bold" href="index.php"><i class="bi bi-box-seam me-2"></i>SCM Bromelia - Stok Gudang</a>
    <a href="index.php" class="btn btn-outline-light btn-sm">Dashboard</a>
  </div>
</nav>

<div class="container-fluid px-4">
    
    <div class="alert alert-info border-0 shadow-sm mb-4">
        <i class="bi bi-file-earmark-check-fill me-2"></i> <strong>Sistem Terintegrasi Laporan:</strong> 
        Perhitungan ROP dan Safety Stock ditarik otomatis <strong>berdasarkan Rata-rata per Pesanan</strong> dari data <?= $infoLaporan; ?>.
    </div>

    <div class="card shadow-sm border-0 border-top border-success border-4 mb-5">
        <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
            <h5 class="mb-0 text-success fw-bold">Data Persediaan & Analisis Rumus ROP</h5>
        </div>
        
        <div class="card-body">
            
            <!-- ========================================== -->
            <!-- INFO RUMUS ROP & SAFETY STOCK YANG BARU -->
            <!-- ========================================== -->
            <div class="alert alert-secondary border-0 mb-4 shadow-sm">
                <h6 class="fw-bold mb-2 text-dark"><i class="bi bi-journal-text me-2"></i>Rumus SCM yang Digunakan Sistem:</h6>
                <ul class="mb-0 small text-dark">
                    <li><strong>Safety Stock (SS)</strong> = (Penjualan Maksimum - Penjualan Rata-rata) × Lead Time</li>
                    <li><strong>Reorder Point (ROP)</strong> = (Penjualan Rata-rata × Lead Time) + Safety Stock</li>
                    <li><em class="text-danger">*Sesuai dengan cetak laporan, Lead Time (LT) dikunci 2 hari pada perhitungan ini.</em></li>
                </ul>
            </div>
            <!-- ========================================== -->

            <!-- DROPDOWN BOX UNTUK FILTER BARANG -->
            <div class="row mb-4">
                <div class="col-md-5">
                    <label class="form-label fw-bold text-success"><i class="bi bi-funnel-fill"></i> Cek Analisis Spesifik per Barang:</label>
                    <select id="filterBarang" class="form-select form-select-lg shadow-sm border-success fw-bold text-dark">
                        <option value="ALL" selected>-- Tampilkan Semua Barang --</option>
                        <?php foreach ($daftarBarang as $brg) { ?>
                            <option value="<?= $brg['idBarang']; ?>">BRG-<?= $brg['idBarang']; ?> : <?= $brg['namaBarang']; ?></option>
                        <?php } ?>
                    </select>
                    <small class="text-muted mt-1 d-block">*Pilih barang pada dropdown di atas untuk fokus melihat nilai ROP & Safety Stock 1 barang saja.</small>
                </div>
            </div>
            <hr>

            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle text-center" id="tabelBarang">
                    <thead class="table-success">
                        <tr>
                            <th>Kode & Barang</th>
                            <th class="text-start">Variabel Jual (Basis Laporan)</th>
                            <th class="text-start">Perhitungan ROP & SS</th>
                            <th>Stok Fisik & Status</th>
                            <th>Aksi Gudang</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if (!empty($daftarBarang)) {
                            foreach ($daftarBarang as $row) { 
                                $idBarang  = $row['idBarang'];
                                $stokFisik = $row['stok'];
                                $satuan    = $row['satuan'];
                                
                                // AMBIL TRANSAKSI
                                $qTotal = mysqli_query($koneksi, "SELECT SUM(Jumlah) as total_terjual, COUNT(*) as jumlah_pesanan FROM Pesanan WHERE idBarang = '$idBarang' AND Tanggal BETWEEN '$periodeAwal' AND '$periodeAkhir'");
                                $dataLap = mysqli_fetch_assoc($qTotal);
                                
                                $total_terjual = $dataLap['total_terjual'] ?? 0;
                                $jumlah_pesanan = $dataLap['jumlah_pesanan'] ?? 0;

                                $qMax = mysqli_query($koneksi, "SELECT MAX(Jumlah) as maks_pesanan FROM Pesanan WHERE idBarang = '$idBarang' AND Tanggal BETWEEN '$periodeAwal' AND '$periodeAkhir'");
                                $max_terjual = mysqli_fetch_assoc($qMax)['maks_pesanan'] ?? 0;

                                // Hitung Rata-Rata
                                if ($jumlah_pesanan > 0) {
                                    $rata_rata_laporan = round($total_terjual / $jumlah_pesanan, 2);
                                } else {
                                    $rata_rata_laporan = 0;
                                }

                                $avg_sale = $jumlah_pesanan > 0 ? $rata_rata_laporan : $row['penjualan_rata'];
                                $max_sale = $max_terjual > 0 ? $max_terjual : $row['penjualan_maks'];
                                $label_data = $jumlah_pesanan > 0 ? "<span class='badge bg-info mt-1'>Data Laporan</span>" : "<span class='badge bg-secondary mt-1'>Data Awal</span>";

                                // ==========================================
                                // PERHITUNGAN BARU SESUAI LAPORAN (LT = 2)
                                // ==========================================
                                $lt = 2; // Lead Time 2 hari
                                
                                // 1. SS = (Max - Avg) * LT
                                $safety_stock = ($max_sale - $avg_sale) * $lt;
                                $safety_stock = $safety_stock < 0 ? 0 : round($safety_stock, 2); 
                                
                                // 2. ROP = (Avg * LT) + SS
                                $kebutuhan_normal = $avg_sale * $lt;
                                $rop = round($kebutuhan_normal + $safety_stock, 2);
                                
                                // 3. REKOMENDASI PO (SESUAI DENGAN FORM MARKETING)
                                // Rumus: (ROP + SS) - Stok Fisik
                                $target_maksimal_gudang = $rop + $safety_stock;
                                $rekomendasi_pesan = ceil($target_maksimal_gudang - $stokFisik);
                                if ($rekomendasi_pesan < 1) {
                                    $rekomendasi_pesan = 1; // Minimal notif order 1 jika sudah kritis
                                }

                                // Update DB dengan ROP terbaru
                                mysqli_query($koneksi, "UPDATE Barang SET batas_rop = '$rop' WHERE idBarang = '$idBarang'");

                                $isRopTerlewati = ($stokFisik <= $rop);
                                $warnaStok = $isRopTerlewati ? 'text-danger fw-bold fs-4' : 'text-success fw-bold fs-4';
                                $badgeClass = $isRopTerlewati ? 'bg-danger' : 'bg-success';
                                $statusTeks = $isRopTerlewati ? '<i class="bi bi-exclamation-triangle-fill"></i> Kritis (Butuh PO)' : '<i class="bi bi-check-circle-fill"></i> Aman';
                                
                                // Merubah titik ke koma untuk tampilan
                                $avg_sale_indo = str_replace('.', ',', $avg_sale);
                                $ss_indo = str_replace('.', ',', $safety_stock);
                                $rop_indo = str_replace('.', ',', $rop);
                        ?>
                        <tr class="baris-barang" data-id="<?= $idBarang; ?>">
                            <td class="text-start">
                                <span class="fw-bold text-secondary">BRG-<?= $idBarang; ?></span><br>
                                <span class="fw-bold"><?= htmlspecialchars($row['namaBarang']); ?></span><br>
                                <small class="text-muted"><?= htmlspecialchars($row['kategori']); ?></small>
                            </td>
                            
                            <td class="text-start small text-muted" style="min-width: 220px;">
                                <div class="mb-1 text-dark fw-bold border-bottom pb-1"><i class="bi bi-calculator"></i> Data Transaksi</div>
                                Jml Pesanan : <b><?= $jumlah_pesanan; ?></b> trx<br>
                                Tot Terjual : <b><?= $total_terjual; ?></b><br>
                                
                                <?php if($jumlah_pesanan > 0) { ?>
                                    Rata-rata : <?= $total_terjual; ?> ÷ <?= $jumlah_pesanan; ?> = <b><?= $avg_sale_indo; ?></b><br>
                                <?php } else { ?>
                                    Rata-rata : <b><?= $avg_sale_indo; ?></b> (Default)<br>
                                <?php } ?>
                                
                                Max Jual : <b><?= $max_sale; ?></b><br>
                                <?= $label_data; ?>
                            </td>
                            
                            <td class="text-start bg-light" style="min-width: 220px;">
                                <div class="small text-muted mb-1">
                                    Lead Time (LT) : <strong><?= $lt; ?> Hari</strong>
                                </div>
                                <div class="d-flex justify-content-between small text-success mb-1 border-top pt-1">
                                    <span><i class="bi bi-shield-check"></i> Safety Stock (SS)</span>
                                    <strong><?= $ss_indo; ?></strong>
                                </div>
                                <div class="d-flex justify-content-between fw-bold text-primary border-top border-secondary mt-1 pt-1 fs-6">
                                    <span>Titik ROP</span>
                                    <span><?= $rop_indo; ?></span>
                                </div>
                            </td>
                            
                            <td class="bg-white" style="min-width: 150px;">
                                <div class="d-flex flex-column align-items-center justify-content-center">
                                    <span class="<?= $warnaStok; ?>"><?= $stokFisik; ?> <small class="fs-6 fw-normal text-muted"><?= $satuan; ?></small></span>
                                    <small class="text-secondary fw-bold mb-1">Batas ROP: <?= $rop_indo; ?></small>
                                    <span class="badge <?= $badgeClass; ?> p-2 mt-1 shadow-sm w-100"><?= $statusTeks; ?></span>
                                </div>
                            </td>
                            
                            <td>
                                <?php if ($isRopTerlewati && $_SESSION['role'] == 'Staf Gudang') { ?>
                                    <form action="po.php" method="POST">
                                        <input type="hidden" name="idBarang" value="<?= $idBarang; ?>">
                                        <!-- MENGIRIM JUMLAH REKOMENDASI YANG SUDAH DIKURANGI STOK FISIK -->
                                        <input type="hidden" name="rekomendasi_jumlah" value="<?= $rekomendasi_pesan; ?>">
                                        <button type="submit" name="ajukan_restock_otomatis" class="btn btn-sm btn-danger fw-bold shadow-sm" onclick="return confirm('Kirim notifikasi stok kritis ke Marketing sebesar <?= $rekomendasi_pesan; ?> unit?');">
                                            <i class="bi bi-bell-fill"></i> Notif Marketing
                                        </button>
                                    </form>
                                <?php } else { ?>
                                    <span class="text-muted small">-</span>
                                <?php } ?>
                            </td>
                        </tr>
                        <?php 
                            } 
                        } else {
                            echo "<tr><td colspan='5' class='text-center py-4'>Belum ada data barang di gudang.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Form Tambah Barang -->
<div class="modal fade" id="modalTambahBarang" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header bg-success text-white">
          <h5 class="modal-title fw-bold">Tambah Data Barang Baru</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <form action="" method="POST">
          <div class="modal-body text-start bg-light">
              <h6 class="fw-bold text-success mb-3 border-bottom pb-2">Informasi Dasar</h6>
              <div class="row">
                  <div class="col-md-6 mb-3">
                      <label class="form-label fw-bold">Nama Barang</label>
                      <input type="text" name="namaBarang" class="form-control" placeholder="Masukkan nama barang" required>
                  </div>
                  <div class="col-md-6 mb-3">
                      <label class="form-label fw-bold">Kategori</label>
                      <input type="text" name="kategori" class="form-control" placeholder="Misal: Pupuk, Tanaman, Alat" required>
                  </div>
              </div>
              <div class="row">
                  <div class="col-md-12 mb-3">
                      <label class="form-label fw-bold">Asal Barang (Nama Supplier)</label>
                      <input type="text" name="asalBarang" class="form-control" placeholder="Contoh: CV. Flora Indah" required>
                  </div>
              </div>
              <div class="row">
                  <div class="col-md-6 mb-3">
                      <label class="form-label fw-bold">Stok Awal Fisik</label>
                      <input type="number" name="stok" class="form-control" placeholder="0" min="0" required>
                  </div>
                  <div class="col-md-6 mb-3">
                      <label class="form-label fw-bold">Satuan</label>
                      <input type="text" name="satuan" class="form-control" value="Unit" required>
                  </div>
              </div>

              <h6 class="fw-bold text-success mt-3 mb-3 border-bottom pb-2">Parameter Perhitungan ROP (Default)</h6>
              <div class="row">
                  <div class="col-md-6 mb-3">
                      <label class="form-label fw-bold">Penjualan Rata-rata / Trx</label>
                      <input type="number" name="penjualan_rata" class="form-control" placeholder="0" min="0" required>
                  </div>
                  <div class="col-md-6 mb-3">
                      <label class="form-label fw-bold">Penjualan Maksimum / Trx</label>
                      <input type="number" name="penjualan_maks" class="form-control" placeholder="0" min="0" required>
                  </div>
              </div>
          </div>
          <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
              <button type="submit" name="simpan_barang" class="btn btn-success fw-bold"><i class="bi bi-save me-1"></i> Simpan Barang</button>
          </div>
      </form>
      </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> 

<!-- SCRIPT JAVASCRIPT UNTUK FUNGSI FILTER -->
<script>
    document.getElementById('filterBarang').addEventListener('change', function() {
        let selectedId = this.value; 
        let barisTabel = document.querySelectorAll('.baris-barang'); 
        
        barisTabel.forEach(function(baris) {
            if (selectedId === 'ALL') {
                baris.classList.remove('d-none');
            } else {
                if (baris.getAttribute('data-id') === selectedId) {
                    baris.classList.remove('d-none');
                } else {
                    baris.classList.add('d-none');
                }
            }
        });
    });
</script>

</body>
</html>