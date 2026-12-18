-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 18, 2026 at 05:41 AM
-- Server version: 8.0.30
-- PHP Version: 8.1.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_bromelia`
--

-- --------------------------------------------------------

--
-- Table structure for table `barang`
--

CREATE TABLE `barang` (
  `idBarang` int NOT NULL,
  `namaBarang` varchar(50) NOT NULL,
  `kategori` varchar(30) NOT NULL,
  `stok` int NOT NULL,
  `asalBarang` varchar(50) NOT NULL,
  `batas_rop` int DEFAULT '20',
  `penjualan_rata` int DEFAULT '0',
  `penjualan_maks` int DEFAULT '0',
  `lead_time_rata` int DEFAULT '0',
  `lead_time_maks` int DEFAULT '0',
  `satuan` varchar(20) DEFAULT 'Unit'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `barang`
--

INSERT INTO `barang` (`idBarang`, `namaBarang`, `kategori`, `stok`, `asalBarang`, `batas_rop`, `penjualan_rata`, `penjualan_maks`, `lead_time_rata`, `lead_time_maks`, `satuan`) VALUES
(1, 'Lily Oriental', 'Tanaman Hias', 24, 'Supplier Flora Indah', 80, 40, 70, 1, 2, 'Unit'),
(2, 'Lisianthus', 'Tanaman Hias', 42, 'Supplier Flora Indah', 70, 35, 49, 1, 2, 'Unit'),
(4, 'Rose (Mawar)', 'Tanaman Hias', 68, 'CV. Bunga Nusantara', 100, 60, 80, 1, 2, 'Unit'),
(9, 'Gerbera', 'Tanaman Hias', 32, 'Supplier Flora Indah', 60, 55, 68, 1, 2, 'Unit');

-- --------------------------------------------------------

--
-- Table structure for table `laporan`
--

CREATE TABLE `laporan` (
  `idLaporan` int NOT NULL,
  `jenis` varchar(30) NOT NULL,
  `periodeAwal` date NOT NULL,
  `periodeAkhir` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `laporan`
--

INSERT INTO `laporan` (`idLaporan`, `jenis`, `periodeAwal`, `periodeAkhir`) VALUES
(4, 'Laporan Transaksi Pesanan', '2026-07-25', '2026-07-26'),
(5, 'Laporan Transaksi Pesanan', '2026-08-01', '2026-08-01'),
(7, 'Laporan Transaksi Pesanan', '2026-08-04', '2026-08-04'),
(8, 'Laporan Transaksi Pesanan', '2026-08-04', '2026-08-04'),
(9, 'Laporan Transaksi Pesanan', '2026-07-25', '2026-08-04'),
(15, 'Laporan Pengadaan PO', '2026-07-25', '2026-08-04'),
(16, 'Laporan Persediaan Barang', '2026-07-25', '2026-08-04'),
(17, 'Laporan Pengadaan PO', '2026-07-20', '2026-07-30'),
(18, 'Laporan Transaksi Pesanan', '2026-07-20', '2026-07-30'),
(19, 'Laporan Transaksi Pesanan', '2026-07-20', '2026-07-30'),
(20, 'Laporan Transaksi Pesanan', '2026-07-20', '2026-07-30'),
(22, 'Laporan Transaksi Pesanan', '2026-07-20', '2026-07-30'),
(23, 'Laporan Transaksi Pesanan', '2026-07-20', '2026-07-30'),
(24, 'Laporan Transaksi Pesanan', '2026-07-20', '2026-07-30'),
(25, 'Laporan Transaksi Pesanan', '2026-07-20', '2026-07-30');

-- --------------------------------------------------------

--
-- Table structure for table `manajer`
--

CREATE TABLE `manajer` (
  `idManajer` int NOT NULL,
  `namaManajer` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `manajer`
--

INSERT INTO `manajer` (`idManajer`, `namaManajer`, `username`, `password`) VALUES
(1, 'Andi Manajer', 'manajer2', '12345'),
(2, 'Siti Direktur', 'direktur1', 'rahasia123');

-- --------------------------------------------------------

--
-- Table structure for table `marketing`
--

CREATE TABLE `marketing` (
  `idMarketing` int NOT NULL,
  `namaMarketing` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `marketing`
--

INSERT INTO `marketing` (`idMarketing`, `namaMarketing`, `username`, `password`) VALUES
(1, 'fulan21', 'fulan21', '12345');

-- --------------------------------------------------------

--
-- Table structure for table `notifikasi`
--

CREATE TABLE `notifikasi` (
  `idNotif` int NOT NULL,
  `role_tujuan` varchar(50) NOT NULL,
  `pesan` text NOT NULL,
  `tanggal` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status_baca` enum('Belum','Sudah') DEFAULT 'Belum'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `notifikasi`
--

INSERT INTO `notifikasi` (`idNotif`, `role_tujuan`, `pesan`, `tanggal`, `status_baca`) VALUES
(1, 'Marketing', 'Staf Gudang mengajukan PO Otomatis untuk barang <strong>Rose (Mawar)</strong> sebanyak <strong>471</strong> unit karena stok telah mencapai titik kritis (ROP).', '2026-08-04 18:23:39', 'Sudah'),
(2, 'Marketing', 'Staf Gudang mengajukan PO Otomatis untuk barang <strong>Lisianthus</strong> sebanyak <strong>295</strong> unit karena stok telah mencapai titik kritis (ROP).', '2026-08-04 18:23:44', 'Sudah'),
(3, 'Marketing', 'Staf Gudang mengajukan PO Otomatis untuk barang <strong>Lily Oriental</strong> sebanyak <strong>334</strong> unit karena stok telah mencapai titik kritis (ROP).', '2026-08-04 18:23:49', 'Sudah'),
(4, 'Marketing', 'Staf Gudang mengajukan PO Otomatis untuk barang <strong>Lily Oriental</strong> sebanyak <strong>152</strong> unit karena stok telah mencapai titik kritis (ROP).', '2026-08-06 20:56:40', 'Sudah'),
(5, 'Marketing', 'Staf Gudang mengajukan PO Otomatis untuk barang <strong>Rose (Mawar)</strong> sebanyak <strong>189</strong> unit karena stok telah mencapai titik kritis (ROP).', '2026-08-06 21:02:56', 'Sudah'),
(6, 'Marketing', 'Staf Gudang mengajukan PO Otomatis untuk barang <strong>Rose (Mawar)</strong> sebanyak <strong>189</strong> unit karena stok telah mencapai titik kritis (ROP).', '2026-08-06 21:09:50', 'Sudah'),
(7, 'Marketing', '<strong>INFO GUDANG:</strong> Stok <strong>Rose (Mawar)</strong> telah kritis. Mohon Marketing segera menerbitkan PO sebanyak <strong>189</strong> unit.', '2026-08-06 21:13:19', 'Sudah'),
(8, 'Marketing', '<strong>INFO GUDANG:</strong> Stok <strong>Gerbera</strong> telah kritis. Mohon Marketing segera menerbitkan PO sebanyak <strong>95</strong> unit.', '2026-08-08 11:53:34', 'Sudah'),
(9, 'Marketing', '<strong>INFO GUDANG:</strong> Stok <strong>Rose (Mawar)</strong> telah kritis. Mohon Marketing segera menerbitkan PO sebanyak <strong>120</strong> unit.', '2026-08-08 15:44:49', 'Sudah'),
(10, 'Marketing', '<strong>INFO GUDANG:</strong> Stok <strong>Lisianthus</strong> telah kritis. Mohon Marketing segera menerbitkan PO sebanyak <strong>90</strong> unit.', '2026-08-08 18:13:12', 'Sudah'),
(11, 'Marketing', '<strong>INFO GUDANG:</strong> Stok <strong>Rose (Mawar)</strong> telah kritis. Mohon Marketing segera menerbitkan PO sebanyak <strong>120</strong> unit.', '2026-08-08 18:16:26', 'Sudah'),
(12, 'Marketing', '<strong>INFO GUDANG:</strong> Stok <strong>Gerbera</strong> telah kritis. Mohon Marketing segera menerbitkan PO sebanyak <strong>38</strong> unit.', '2026-08-08 18:23:33', 'Sudah'),
(13, 'Marketing', '<strong>INFO GUDANG:</strong> Stok <strong>Gerbera</strong> telah kritis. Mohon Marketing segera menerbitkan PO sebanyak <strong>38</strong> unit.', '2026-08-20 14:56:46', 'Sudah');

-- --------------------------------------------------------

--
-- Table structure for table `pesanan`
--

CREATE TABLE `pesanan` (
  `idPesanan` int NOT NULL,
  `idMarketing` int DEFAULT NULL,
  `idBarang` int DEFAULT NULL,
  `Tanggal` date NOT NULL,
  `Jumlah` int NOT NULL,
  `Status` varchar(20) NOT NULL,
  `nama_kastamer` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `pesanan`
--

INSERT INTO `pesanan` (`idPesanan`, `idMarketing`, `idBarang`, `Tanggal`, `Jumlah`, `Status`, `nama_kastamer`) VALUES
(1, 1, 1, '2026-07-20', 40, 'Diproses', 'pelanggan1'),
(2, 1, 4, '2026-07-21', 50, 'Diproses', 'pelanggan2'),
(3, 1, 4, '2026-07-22', 40, 'Diproses', 'pelanggan1.1'),
(4, 1, 4, '2026-07-23', 30, 'Diproses', 'pelanggan1.3'),
(5, 1, 1, '2026-07-24', 20, 'Diproses', 'pelanggan2.2'),
(6, 1, 1, '2026-07-25', 25, 'Diproses', 'pelanggan2.3'),
(7, 1, 9, '2026-07-26', 20, 'Diproses', 'kastamer1'),
(8, 1, 9, '2026-07-27', 30, 'Diproses', 'kastamer2'),
(9, 1, 9, '2026-07-28', 25, 'Diproses', 'kastamer3'),
(10, 1, 2, '2026-07-29', 35, 'Diproses', 'kastamer4'),
(11, 1, 2, '2026-07-30', 25, 'Diproses', 'kastamer5'),
(12, 1, 2, '2026-07-30', 15, 'Diproses', 'kastamer');

-- --------------------------------------------------------

--
-- Table structure for table `purchaseorder`
--

CREATE TABLE `purchaseorder` (
  `idPO` int NOT NULL,
  `idBarang` int DEFAULT NULL,
  `idMarketing` int DEFAULT NULL,
  `tanggalPO` date NOT NULL,
  `jumlah` int NOT NULL,
  `namaSupplier` varchar(100) NOT NULL,
  `status` varchar(50) DEFAULT 'Pending',
  `status_po` varchar(50) DEFAULT 'Menunggu Pembayaran',
  `bukti_bayar` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `staffgudang`
--

CREATE TABLE `staffgudang` (
  `idStaff` int NOT NULL,
  `namaStaff` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `staffgudang`
--

INSERT INTO `staffgudang` (`idStaff`, `namaStaff`, `username`, `password`) VALUES
(1, 'fulan', 'fulan23', '12345');

-- --------------------------------------------------------

--
-- Table structure for table `staffkeuangan`
--

CREATE TABLE `staffkeuangan` (
  `idUser` int NOT NULL,
  `nama` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(5) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `staffkeuangan`
--

INSERT INTO `staffkeuangan` (`idUser`, `nama`, `username`, `password`) VALUES
(1, 'fulan13', 'keuangan1', '12345');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `barang`
--
ALTER TABLE `barang`
  ADD PRIMARY KEY (`idBarang`);

--
-- Indexes for table `laporan`
--
ALTER TABLE `laporan`
  ADD PRIMARY KEY (`idLaporan`);

--
-- Indexes for table `manajer`
--
ALTER TABLE `manajer`
  ADD PRIMARY KEY (`idManajer`);

--
-- Indexes for table `marketing`
--
ALTER TABLE `marketing`
  ADD PRIMARY KEY (`idMarketing`);

--
-- Indexes for table `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD PRIMARY KEY (`idNotif`);

--
-- Indexes for table `pesanan`
--
ALTER TABLE `pesanan`
  ADD PRIMARY KEY (`idPesanan`),
  ADD KEY `idMarketing` (`idMarketing`),
  ADD KEY `idBarang` (`idBarang`);

--
-- Indexes for table `purchaseorder`
--
ALTER TABLE `purchaseorder`
  ADD PRIMARY KEY (`idPO`),
  ADD KEY `idBarang` (`idBarang`),
  ADD KEY `idMarketing` (`idMarketing`);

--
-- Indexes for table `staffgudang`
--
ALTER TABLE `staffgudang`
  ADD PRIMARY KEY (`idStaff`);

--
-- Indexes for table `staffkeuangan`
--
ALTER TABLE `staffkeuangan`
  ADD PRIMARY KEY (`idUser`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `barang`
--
ALTER TABLE `barang`
  MODIFY `idBarang` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `laporan`
--
ALTER TABLE `laporan`
  MODIFY `idLaporan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `manajer`
--
ALTER TABLE `manajer`
  MODIFY `idManajer` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `marketing`
--
ALTER TABLE `marketing`
  MODIFY `idMarketing` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `notifikasi`
--
ALTER TABLE `notifikasi`
  MODIFY `idNotif` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `pesanan`
--
ALTER TABLE `pesanan`
  MODIFY `idPesanan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `purchaseorder`
--
ALTER TABLE `purchaseorder`
  MODIFY `idPO` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `staffgudang`
--
ALTER TABLE `staffgudang`
  MODIFY `idStaff` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `staffkeuangan`
--
ALTER TABLE `staffkeuangan`
  MODIFY `idUser` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `pesanan`
--
ALTER TABLE `pesanan`
  ADD CONSTRAINT `pesanan_ibfk_1` FOREIGN KEY (`idMarketing`) REFERENCES `marketing` (`idMarketing`) ON DELETE SET NULL,
  ADD CONSTRAINT `pesanan_ibfk_2` FOREIGN KEY (`idBarang`) REFERENCES `barang` (`idBarang`) ON DELETE CASCADE;

--
-- Constraints for table `purchaseorder`
--
ALTER TABLE `purchaseorder`
  ADD CONSTRAINT `purchaseorder_ibfk_1` FOREIGN KEY (`idBarang`) REFERENCES `barang` (`idBarang`) ON DELETE CASCADE,
  ADD CONSTRAINT `purchaseorder_ibfk_2` FOREIGN KEY (`idMarketing`) REFERENCES `marketing` (`idMarketing`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
