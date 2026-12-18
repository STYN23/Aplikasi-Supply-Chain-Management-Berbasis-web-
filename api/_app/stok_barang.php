<?php
require_once __DIR__ . '/koneksi.php';

if (!isset($_SESSION['role']) || ($_SESSION['role'] != 'Staf Gudang' && $_SESSION['role'] != 'Manajer')) {
    echo "<script>alert('Akses Ditolak!'); window.location='index.php';</script>";
    exit;
}

// ==========================================
// LOGIKA SIMPAN BARANG BARU
// ==========================================
if (isset($_POST['simpan_barang'])) {
    $namaBarang = trim($_POST['namaBarang'] ?? '');
    $kategori   = trim($_POST['kategori'] ?? '');
    $asalBarang = trim($_POST['asalBarang'] ?? '-');
    $stok       = (int) ($_POST['stok'] ?? 0);
    $satuan     = trim($_POST['satuan'] ?? 'Unit');

    $penjualan_rata = (float) ($_POST['penjualan_rata'] ?? 0);
    $penjualan_maks = (float) ($_POST['penjualan_maks'] ?? 0);

    $dummyDb['barang'][] = [
        'idBarang'       => scmbrom_next_id($dummyDb['barang'], 'idBarang'),
        'namaBarang'     => $namaBarang,
        'kategori'       => $kategori,
        'asalBarang'     => $asalBarang,
        'stok'           => $stok,
        'batas_rop'      => 0,
        'penjualan_rata' => $penjualan_rata,
        'penjualan_maks' => $penjualan_maks,
        'lead_time_rata' => 1,
        'lead_time_maks' => 2,
        'satuan'         => $satuan,
    ];

    if (scmbrom_db_save($dummyDb)) {
        echo "<script>alert('Produk baru berhasil ditambahkan!'); window.location='stok_barang.php';</script>";
    }
}

// ======================================================================
// MENGAMBIL DATA LAPORAN SEBELUMNYA
// ======================================================================
$dataLaporan = null;
$laporanDesc = $dummyDb['laporan'];
usort($laporanDesc, fn($a, $b) => $b['idLaporan'] <=> $a['idLaporan']);
foreach ($laporanDesc as $lap) {
    if ($lap['jenis'] === 'Laporan Transaksi Pesanan') {
        $dataLaporan = $lap;
        break;
    }
}

if ($dataLaporan) {
    $periodeAwal  = $dataLaporan['periodeAwal'];
    $periodeAkhir = $dataLaporan['periodeAkhir'];
    $infoLaporan  = "Berdasarkan Laporan (" . date('d M Y', strtotime($periodeAwal)) . " s/d " . date('d M Y', strtotime($periodeAkhir)) . ")";
} else {
    $periodeAwal  = date('Y-m-d', strtotime('-30 days'));
    $periodeAkhir = date('Y-m-d');
    $infoLaporan  = "Berdasarkan Transaksi 30 Hari Terakhir";
}

// AMBIL SEMUA DATA BARANG (DESC)
$daftarBarang = $dummyDb['barang'];
usort($daftarBarang, fn($a, $b) => $b['idBarang'] <=> $a['idBarang']);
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
            <?php if ($_SESSION['role'] == 'Staf Gudang') { ?>
                <button class="btn btn-success btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#modalTambahBarang">
                    <i class="bi bi-plus-circle me-1"></i> Tambah Barang
                </button>
            <?php } ?>
        </div>
        
        <div class="card-body">
            
            <div class="alert alert-secondary border-0 mb-4 shadow-sm">
                <h6 class="fw-bold mb-2 text-dark"><i class="bi bi-journal-text me-2"></i>Rumus SCM yang Digunakan Sistem:</h6>
                <ul class="mb-0 small text-dark">
                    <li><strong>Safety Stock (SS)</strong> = (Penjualan Maksimum - Penjualan Rata-rata) × Lead Time</li>
                    <li><strong>Reorder Point (ROP)</strong> = (Penjualan Rata-rata × Lead Time) + Safety Stock</li>
                    <li><em class="text-danger">*Sesuai dengan cetak laporan, Lead Time (LT) dikunci 2 hari pada perhitungan ini.</em></li>
                </ul>
            </div>

            <div class="row mb-4">
                <div class="col-md-5">
                    <label class="form-label fw-bold text-success"><i class="bi bi-funnel-fill"></i> Cek Analisis Spesifik per Barang:</label>
                    <select id="filterBarang" class="form-select form-select-lg shadow-sm border-success fw-bold text-dark">
                        <option value="ALL" selected>-- Tampilkan Semua Barang --</option>
                        <?php foreach ($daftarBarang as $brg) { ?>
                            <option value="<?= $brg['idBarang']; ?>">BRG-<?= $brg['idBarang']; ?> : <?= htmlspecialchars($brg['namaBarang']); ?></option>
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
                        $ropUpdated = false;
                        if (!empty($daftarBarang)) {
                            foreach ($daftarBarang as $row) { 
                                $idBarang  = $row['idBarang'];
                                $stokFisik = $row['stok'];
                                $satuan    = $row['satuan'];
                                
                                $total_terjual  = 0;
                                $jumlah_pesanan = 0;
                                $max_terjual    = 0;
                                foreach ($dummyDb['pesanan'] as $psn) {
                                    if ($psn['idBarang'] == $idBarang && $psn['Tanggal'] >= $periodeAwal && $psn['Tanggal'] <= $periodeAkhir) {
                                        $total_terjual += $psn['Jumlah'];
                                        $jumlah_pesanan++;
                                        if ($psn['Jumlah'] > $max_terjual) {
                                            $max_terjual = $psn['Jumlah'];
                                        }
                                    }
                                }

                                $rata_rata_laporan = $jumlah_pesanan > 0 ? round($total_terjual / $jumlah_pesanan, 2) : 0;
                                $avg_sale   = $jumlah_pesanan > 0 ? $rata_rata_laporan : $row['penjualan_rata'];
                                $max_sale   = $max_terjual > 0 ? $max_terjual : $row['penjualan_maks'];
                                $label_data = $jumlah_pesanan > 0 ? "<span class='badge bg-info mt-1'>Data Laporan</span>" : "<span class='badge bg-secondary mt-1'>Data Awal</span>";

                                $lt = 2;
                                $safety_stock = ($max_sale - $avg_sale) * $lt;
                                $safety_stock = $safety_stock < 0 ? 0 : round($safety_stock, 2);
                                $kebutuhan_normal = $avg_sale * $lt;
                                $rop = round($kebutuhan_normal + $safety_stock, 2);

                                $target_maksimal_gudang = $rop + $safety_stock;
                                $rekomendasi_pesan = ceil($target_maksimal_gudang - $stokFisik);
                                if ($rekomendasi_pesan < 1) {
                                    $rekomendasi_pesan = 1;
                                }

                                foreach ($dummyDb['barang'] as &$bRef) {
                                    if ($bRef['idBarang'] == $idBarang && $bRef['batas_rop'] != $rop) {
                                        $bRef['batas_rop'] = $rop;
                                        $ropUpdated = true;
                                    }
                                }
                                unset($bRef);

                                $isRopTerlewati = ($stokFisik <= $rop);
                                $warnaStok  = $isRopTerlewati ? 'text-danger fw-bold fs-4' : 'text-success fw-bold fs-4';
                                $badgeClass = $isRopTerlewati ? 'bg-danger' : 'bg-success';
                                $statusTeks = $isRopTerlewati ? '<i class="bi bi-exclamation-triangle-fill"></i> Kritis (Butuh PO)' : '<i class="bi bi-check-circle-fill"></i> Aman';
                                
                                $avg_sale_indo = str_replace('.', ',', $avg_sale);
                                $ss_indo       = str_replace('.', ',', $safety_stock);
                                $rop_indo      = str_replace('.', ',', $rop);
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
                                    <span class="<?= $warnaStok; ?>"><?= $stokFisik; ?> <small class="fs-6 fw-normal text-muted"><?= htmlspecialchars($satuan); ?></small></span>
                                    <small class="text-secondary fw-bold mb-1">Batas ROP: <?= $rop_indo; ?></small>
                                    <span class="badge <?= $badgeClass; ?> p-2 mt-1 shadow-sm w-100"><?= $statusTeks; ?></span>
                                </div>
                            </td>
                            
                            <td>
                                <?php if ($isRopTerlewati && $_SESSION['role'] == 'Staf Gudang') { ?>
                                    <form action="po.php" method="POST">
                                        <input type="hidden" name="idBarang" value="<?= $idBarang; ?>">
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
                            if ($ropUpdated) {
                                scmbrom_db_save($dummyDb);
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
<script>
    document.getElementById('filterBarang').addEventListener('change', function() {
        let selectedId = this.value; 
        let barisTabel = document.querySelectorAll('.baris-barang'); 
        
        barisTabel.forEach(function(baris) {
            if (selectedId === 'ALL' || baris.getAttribute('data-id') === selectedId) {
                baris.classList.remove('d-none');
            } else {
                baris.classList.add('d-none');
            }
        });
    });
</script>

</body>
</html>
