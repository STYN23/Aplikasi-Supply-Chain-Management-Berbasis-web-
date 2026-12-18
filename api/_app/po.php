<?php
require_once __DIR__ . '/koneksi.php';

if (!isset($_SESSION['role']) || ($_SESSION['role'] != 'Marketing' && $_SESSION['role'] != 'Manajer' && $_SESSION['role'] != 'Staf Gudang')) {
    echo "<script>alert('Akses Ditolak!'); window.location='index.php';</script>";
    exit;
}

// ==========================================
// TANDAI NOTIFIKASI DIBACA
// ==========================================
if (isset($_GET['baca_notif'])) {
    $idNotif = (int) $_GET['baca_notif'];
    foreach ($dummyDb['notifikasi'] as &$n) {
        if ((int) $n['idNotif'] === $idNotif) {
            $n['status_baca'] = 'Sudah';
        }
    }
    unset($n);
    scmbrom_db_save($dummyDb);
    echo "<script>window.location='po.php';</script>";
    exit;
}

// ==========================================
// [GUDANG] HANYA MENGIRIM NOTIFIKASI KE MARKETING (TIDAK BUAT PO)
// ==========================================
if (isset($_POST['ajukan_restock_otomatis'])) {
    $idBarang = (int) ($_POST['idBarang'] ?? 0);
    $jumlah   = (int) ($_POST['rekomendasi_jumlah'] ?? 1);

    $dataBarang     = scmbrom_find_by_id($dummyDb['barang'], 'idBarang', $idBarang);
    $namaBarangNotif = $dataBarang['namaBarang'] ?? 'Barang';

    $pesanNotif = "<strong>INFO GUDANG:</strong> Stok <strong>" . htmlspecialchars($namaBarangNotif) . "</strong> telah kritis. Mohon Marketing segera menerbitkan PO sebanyak <strong>$jumlah</strong> unit.";

    $dummyDb['notifikasi'][] = [
        'idNotif'     => scmbrom_next_id($dummyDb['notifikasi'], 'idNotif'),
        'role_tujuan' => 'Marketing',
        'pesan'       => $pesanNotif,
        'tanggal'     => date('Y-m-d H:i:s'),
        'status_baca' => 'Belum',
    ];

    if (scmbrom_db_save($dummyDb)) {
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

    $idBarang    = (int) ($_POST['idBarang'] ?? 0);
    $jumlah      = (int) ($_POST['jumlah'] ?? 1);
    $idMarketing = $_SESSION['id_user'] ?? 1;
    $tanggal     = date('Y-m-d');

    $dataSupplier = scmbrom_find_by_id($dummyDb['barang'], 'idBarang', $idBarang);
    $namaSupplier = $dataSupplier['asalBarang'] ?? 'Supplier Umum';
    $status       = "Pending";

    $dummyDb['purchaseorder'][] = [
        'idPO'         => scmbrom_next_id($dummyDb['purchaseorder'], 'idPO'),
        'idBarang'     => $idBarang,
        'idMarketing'  => $idMarketing,
        'tanggalPO'    => $tanggal,
        'jumlah'       => $jumlah,
        'namaSupplier' => $namaSupplier,
        'status'       => $status,
        'status_po'    => $status,
        'bukti_bayar'  => null,
    ];

    if (scmbrom_db_save($dummyDb)) {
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

    $idPO = (int) ($_POST['id_po'] ?? 0);
    foreach ($dummyDb['purchaseorder'] as &$po) {
        if ((int) $po['idPO'] === $idPO) {
            $po['status']    = 'Menunggu Pembayaran';
            $po['status_po'] = 'Menunggu Pembayaran';
        }
    }
    unset($po);

    if (scmbrom_db_save($dummyDb)) {
        echo "<script>alert('PO Disetujui! Data diteruskan ke Keuangan untuk proses pembayaran.'); window.location='po.php';</script>";
    }
}

$daftarPO = $dummyDb['purchaseorder'];
usort($daftarPO, fn($a, $b) => $b['idPO'] <=> $a['idPO']);

$daftarBarang = $dummyDb['barang'];

$notifMarketing = [];
if ($_SESSION['role'] == 'Marketing') {
    $notifMarketing = array_values(array_filter($dummyDb['notifikasi'], fn($n) => $n['role_tujuan'] === 'Marketing' && $n['status_baca'] === 'Belum'));
    usort($notifMarketing, fn($a, $b) => $b['idNotif'] <=> $a['idNotif']);
}
$jumlahNotif = count($notifMarketing);

// AMBIL DATA LAPORAN UNTUK SINKRONISASI REKOMENDASI
$dataLaporan = null;
$lapDesc = $dummyDb['laporan'];
usort($lapDesc, fn($a, $b) => $b['idLaporan'] <=> $a['idLaporan']);
foreach ($lapDesc as $lap) {
    if ($lap['jenis'] === 'Laporan Transaksi Pesanan') {
        $dataLaporan = $lap;
        break;
    }
}
if ($dataLaporan) {
    $periodeAwal  = $dataLaporan['periodeAwal'];
    $periodeAkhir = $dataLaporan['periodeAkhir'];
} else {
    $periodeAwal  = date('Y-m-d', strtotime('-30 days'));
    $periodeAkhir = date('Y-m-d');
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
    
    <?php if ($_SESSION['role'] == 'Marketing' && $jumlahNotif > 0) { ?>
        <div class="alert alert-warning shadow-sm border-0 mb-4">
            <h6 class="fw-bold mb-3"><i class="bi bi-bell-fill text-danger me-2"></i> Pemberitahuan dari Gudang (<?= $jumlahNotif; ?> Belum dibaca)</h6>
            <div class="list-group">
                <?php foreach ($notifMarketing as $notif) { ?>
                    <div class="list-group-item list-group-item-warning d-flex justify-content-between align-items-center">
                        <span class="small"><?= $notif['pesan']; ?> <span class="text-muted ms-2">(<?= htmlspecialchars($notif['tanggal']); ?>)</span></span>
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
                        if (count($daftarPO) > 0) {
                            foreach ($daftarPO as $row) { 
                                $brg = scmbrom_find_by_id($dummyDb['barang'], 'idBarang', $row['idBarang']);
                                $mkt = scmbrom_find_by_id($dummyDb['marketing'], 'idMarketing', $row['idMarketing']);

                                $warnaStatus = 'bg-secondary';
                                if ($row['status'] == 'Menunggu Pembayaran') $warnaStatus = 'bg-warning text-dark';
                                if ($row['status'] == 'Dibayar Lunas') $warnaStatus = 'bg-primary';
                                if ($row['status'] == 'Diterima Gudang' || $row['status'] == 'Selesai') $warnaStatus = 'bg-success';
                        ?>
                        <tr>
                            <td class="fw-bold">PO-00<?= $row['idPO']; ?></td>
                            <td><?= htmlspecialchars($row['tanggalPO']); ?></td>
                            <td>
                                <i class="bi bi-person me-1"></i> 
                                <?= !empty($mkt['namaMarketing']) ? htmlspecialchars($mkt['namaMarketing']) : '<span class="text-secondary fw-bold">Staf Gudang / Sistem</span>'; ?>
                            </td>
                            <td>
                                <span class="fw-bold d-block"><?= htmlspecialchars($brg['namaBarang'] ?? '-'); ?></span>
                                <small class="text-muted"><i class="bi bi-truck"></i> <?= htmlspecialchars($row['namaSupplier']); ?></small>
                            </td>
                            <td class="fw-bold fs-5 text-primary"><?= $row['jumlah']; ?></td>
                            <td><span class="badge <?= $warnaStatus; ?>"><?= htmlspecialchars($row['status']); ?></span></td>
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
                      foreach ($daftarBarang as $brg) { 
                          $idB = $brg['idBarang'];
                          $stokFisik = $brg['stok'];

                          $totJual    = 0;
                          $jmlPesanan = 0;
                          $maxJualLap = 0;
                          foreach ($dummyDb['pesanan'] as $psn) {
                              if ($psn['idBarang'] == $idB && $psn['Tanggal'] >= $periodeAwal && $psn['Tanggal'] <= $periodeAkhir) {
                                  $totJual += $psn['Jumlah'];
                                  $jmlPesanan++;
                                  if ($psn['Jumlah'] > $maxJualLap) {
                                      $maxJualLap = $psn['Jumlah'];
                                  }
                              }
                          }
                          
                          if ($jmlPesanan > 0) {
                              $avg_sale = round($totJual / $jmlPesanan, 2);
                              $max_sale = $maxJualLap;
                          } else {
                              $avg_sale = round($brg['penjualan_rata'], 2);
                              $max_sale = $brg['penjualan_maks'];
                          }
                          
                          $lt = 2;
                          $safety_stock = ($max_sale - $avg_sale) * $lt;
                          $safety_stock = $safety_stock < 0 ? 0 : round($safety_stock, 2);
                          $rop = round(($avg_sale * $lt) + $safety_stock, 2);
                          $rekomendasi_pesan = ceil($rop - $stokFisik);
                          if ($rekomendasi_pesan < 1) {
                              $rekomendasi_pesan = 0;
                          }
                      ?>
                          <option value="<?= $brg['idBarang']; ?>" data-supplier="<?= htmlspecialchars($brg['asalBarang']); ?>" data-jumlah="<?= $rekomendasi_pesan; ?>" data-satuan="<?= htmlspecialchars($brg['satuan']); ?>">
                              <?= htmlspecialchars($brg['namaBarang']); ?> (Stok Tersisa: <?= $stokFisik; ?>)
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
    document.getElementById('jumlahPesanan').value = jumlahRekomendasi > 0 ? jumlahRekomendasi : 1;
    
    var badge = document.getElementById('badgeRekomendasi');
    badge.classList.remove('d-none'); 
    
    if (jumlahRekomendasi > 0) {
        badge.classList.replace('bg-secondary', 'bg-success');
        document.getElementById('angkaRekomendasi').innerText = jumlahRekomendasi + ' Tangkai';
    } else {
        badge.classList.replace('bg-success', 'bg-secondary');
        document.getElementById('angkaRekomendasi').innerText = '0 (Stok masih mencukupi / aman)';
    }
});
</script>
<?php } ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
