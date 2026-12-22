-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 22, 2026 at 01:04 PM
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
-- Database: `simca`
--

-- --------------------------------------------------------

--
-- Table structure for table `bahan_baku`
--

CREATE TABLE `bahan_baku` (
  `id_bahan` int NOT NULL,
  `nama_bahan` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `satuan_dasar` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `stok_saat_ini` decimal(12,3) NOT NULL DEFAULT '0.000',
  `stok_minimum` decimal(12,3) NOT NULL DEFAULT '0.000',
  `metode_pencatatan` enum('FIFO','FEFO','rata-rata') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'FIFO'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `kategori_menu`
--

CREATE TABLE `kategori_menu` (
  `id_kategori` int NOT NULL,
  `nama_kategori` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `keterangan` text COLLATE utf8mb4_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kategori_menu`
--

INSERT INTO `kategori_menu` (`id_kategori`, `nama_kategori`, `keterangan`) VALUES
(1, 'Kopi', 'Minuman berbasis kopi'),
(2, 'Non-Kopi', 'Minuman tanpa kopi'),
(3, 'Cemilan', 'Makanan ringan');

-- --------------------------------------------------------

--
-- Table structure for table `kelompok_stok`
--

CREATE TABLE `kelompok_stok` (
  `id_kelompok` int NOT NULL,
  `id_bahan` int NOT NULL,
  `kode_kelompok` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sisa_jumlah` decimal(12,3) NOT NULL DEFAULT '0.000',
  `biaya_satuan` int NOT NULL DEFAULT '0',
  `tanggal_kedaluwarsa` date DEFAULT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'tersedia'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `menu`
--

CREATE TABLE `menu` (
  `id_menu` int NOT NULL,
  `id_kategori` int NOT NULL,
  `nama_menu` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `harga_jual` int NOT NULL DEFAULT '0',
  `hpp_menu` int NOT NULL DEFAULT '0',
  `foto_menu` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status_ketersediaan` enum('tersedia','habis') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'tersedia'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `menu`
--

INSERT INTO `menu` (`id_menu`, `id_kategori`, `nama_menu`, `harga_jual`, `hpp_menu`, `foto_menu`, `status_ketersediaan`) VALUES
(1, 1, 'Kopi Susu Soe', 13000, 0, '/SIMCAKASIR/assets/images/kopsossoe.png', 'tersedia'),
(2, 1, 'Kopi Susu Doet (Strong)', 15000, 0, '/SIMCAKASIR/assets/images/kopsosdoe.png', 'tersedia'),
(3, 1, 'Kopi Susu Aren', 15000, 0, '/SIMCAKASIR/assets/images/kopsosaren.png', 'tersedia'),
(4, 1, 'Kopi Susu Karamel', 15000, 0, '/SIMCAKASIR/assets/images/kopsoscaramel.png', 'tersedia'),
(5, 1, 'Kopi Susu Butterscooth', 15000, 0, NULL, 'tersedia'),
(6, 1, 'Americano', 10000, 0, NULL, 'tersedia'),
(7, 2, 'Choco Latte', 13000, 0, '/SIMCAKASIR/assets/images/chocolatte.png', 'tersedia'),
(8, 2, 'Matcha Latte', 15000, 0, '/SIMCAKASIR/assets/images/matchalatte.png', 'tersedia'),
(9, 3, 'Kentang Goreng', 10000, 0, '/SIMCAKASIR/assets/images/kentang.png', 'tersedia'),
(10, 3, 'Mix Platter', 18000, 0, '/SIMCAKASIR/assets/images/mix_platter.JPG', 'tersedia'),
(11, 3, 'Nugget Goreng', 12000, 0, '/SIMCAKASIR/assets/images/nugget.png', 'tersedia'),
(12, 3, 'Sosis Goreng', 10000, 0, '/SIMCAKASIR/assets/images/sosis.png', 'tersedia');

-- --------------------------------------------------------

--
-- Table structure for table `menu_potongan_harga`
--

CREATE TABLE `menu_potongan_harga` (
  `id_menu_potongan` int NOT NULL,
  `id_potongan` int NOT NULL,
  `id_menu` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pemeriksaan_kedaluwarsa`
--

CREATE TABLE `pemeriksaan_kedaluwarsa` (
  `id_pemeriksaan` int NOT NULL,
  `id_bahan` int NOT NULL,
  `jumlah_kedaluwarsa` decimal(12,3) NOT NULL DEFAULT '0.000',
  `jumlah_dibuang` decimal(12,3) NOT NULL DEFAULT '0.000',
  `tanggal_periksa` date NOT NULL,
  `status_tindakan` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'belum ditindak'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pengguna`
--

CREATE TABLE `pengguna` (
  `id_pengguna` int NOT NULL,
  `nama_pengguna` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kata_sandi_terenkripsi` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tingkat_pengguna` enum('admin','kasir') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'kasir',
  `status_akun` enum('aktif','nonaktif') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aktif',
  `login_terakhir` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pengguna`
--

INSERT INTO `pengguna` (`id_pengguna`, `nama_pengguna`, `kata_sandi_terenkripsi`, `tingkat_pengguna`, `status_akun`, `login_terakhir`) VALUES
(1, 'admin', 'GANTI_DENGAN_HASH', 'admin', 'aktif', NULL),
(2, 'Kasir', '$2y$10$x.WeBfkQV6MEXgZreAu9ZOf63gqP2bytxvbjTS8NDxnsfz3DKYzxG', 'kasir', 'aktif', '2026-12-22 20:01:46');

-- --------------------------------------------------------

--
-- Table structure for table `pergerakan_stok`
--

CREATE TABLE `pergerakan_stok` (
  `id_pergerakan` int NOT NULL,
  `id_bahan` int NOT NULL,
  `id_kelompok` int DEFAULT NULL,
  `jenis_pergerakan` enum('masuk','keluar','penyesuaian') COLLATE utf8mb4_unicode_ci NOT NULL,
  `jumlah` decimal(12,3) NOT NULL,
  `nomor_referensi` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pencatat_id` int DEFAULT NULL,
  `tanggal_pergerakan` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `potongan_harga`
--

CREATE TABLE `potongan_harga` (
  `id_potongan` int NOT NULL,
  `nama_potongan` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jenis_potongan` enum('persen','nominal') COLLATE utf8mb4_unicode_ci NOT NULL,
  `nilai_potongan` int NOT NULL DEFAULT '0',
  `tanggal_mulai` date NOT NULL,
  `tanggal_akhir` date NOT NULL,
  `status` enum('aktif','nonaktif') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aktif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `profil_kafe`
--

CREATE TABLE `profil_kafe` (
  `id_profil` int NOT NULL,
  `nama_kafe` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `alamat_lengkap` text COLLATE utf8mb4_unicode_ci,
  `telepon` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `logo_kafe` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `jam_operasional` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `profil_kafe`
--

INSERT INTO `profil_kafe` (`id_profil`, `nama_kafe`, `alamat_lengkap`, `telepon`, `logo_kafe`, `email`, `jam_operasional`) VALUES
(1, 'Nama Kafe Anda', 'Alamat kafe', '08xxxxxxxxxx', NULL, 'email@kafe.com', '08.00 - 22.00');

-- --------------------------------------------------------

--
-- Table structure for table `rekap_pemakaian_harian`
--

CREATE TABLE `rekap_pemakaian_harian` (
  `id_rekap` int NOT NULL,
  `id_bahan` int NOT NULL,
  `tanggal_rekap` date NOT NULL,
  `pemakaian_aktual` decimal(12,3) NOT NULL DEFAULT '0.000',
  `jumlah_terbuang` decimal(12,3) NOT NULL DEFAULT '0.000',
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `pemeriksa_id` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `resep`
--

CREATE TABLE `resep` (
  `id_resep` int NOT NULL,
  `id_menu` int NOT NULL,
  `nama_resep` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_biaya_resep` int NOT NULL DEFAULT '0',
  `status` enum('aktif','nonaktif') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aktif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `rincian_resep`
--

CREATE TABLE `rincian_resep` (
  `id_rincian_resep` int NOT NULL,
  `id_resep` int NOT NULL,
  `id_bahan` int NOT NULL,
  `jumlah_kebutuhan` decimal(12,3) NOT NULL,
  `satuan` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `biaya_per_takaran` int NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `rincian_transaksi`
--

CREATE TABLE `rincian_transaksi` (
  `id_rincian` int NOT NULL,
  `id_transaksi` int NOT NULL,
  `id_menu` int NOT NULL,
  `jumlah` int NOT NULL DEFAULT '1',
  `harga_saat_transaksi` int NOT NULL DEFAULT '0',
  `subtotal` int NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `rincian_transaksi`
--

INSERT INTO `rincian_transaksi` (`id_rincian`, `id_transaksi`, `id_menu`, `jumlah`, `harga_saat_transaksi`, `subtotal`) VALUES
(1, 9, 6, 1, 10000, 10000),
(2, 10, 6, 1, 10000, 10000),
(3, 11, 7, 1, 13000, 13000),
(4, 12, 7, 1, 13000, 13000),
(5, 13, 9, 1, 10000, 10000),
(6, 14, 7, 1, 13000, 13000),
(7, 15, 2, 1, 15000, 15000),
(8, 16, 7, 1, 13000, 13000),
(9, 17, 7, 1, 13000, 13000);

-- --------------------------------------------------------

--
-- Table structure for table `transaksi`
--

CREATE TABLE `transaksi` (
  `id_transaksi` int NOT NULL,
  `id_kasir` int NOT NULL,
  `tanggal_transaksi` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `nama_pelanggan` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `jenis_pesanan` enum('dine-in','take-away') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'dine-in',
  `total_tagihan` int NOT NULL DEFAULT '0',
  `potongan_diskon` int NOT NULL DEFAULT '0',
  `total_akhir` int NOT NULL DEFAULT '0',
  `metode_pembayaran` enum('tunai','QRIS','debit') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'tunai',
  `uang_diterima` int NOT NULL DEFAULT '0',
  `kembalian` int NOT NULL DEFAULT '0',
  `status_transaksi` enum('selesai','batal') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'selesai'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `transaksi`
--

INSERT INTO `transaksi` (`id_transaksi`, `id_kasir`, `tanggal_transaksi`, `nama_pelanggan`, `jenis_pesanan`, `total_tagihan`, `potongan_diskon`, `total_akhir`, `metode_pembayaran`, `uang_diterima`, `kembalian`, `status_transaksi`) VALUES
(9, 2, '2026-12-21 21:46:26', '', 'dine-in', 10000, 0, 10000, 'tunai', 10000, 0, 'selesai'),
(10, 2, '2026-12-21 21:52:55', '', 'dine-in', 10000, 0, 10000, 'QRIS', 10000, 0, 'selesai'),
(11, 2, '2026-12-22 00:06:21', '', 'dine-in', 13000, 0, 13000, 'tunai', 20000, 7000, 'selesai'),
(12, 2, '2026-12-22 07:42:35', '', 'dine-in', 13000, 0, 13000, 'tunai', 13000, 0, 'selesai'),
(13, 2, '2026-12-22 07:44:51', '', 'dine-in', 10000, 0, 10000, 'tunai', 10000, 0, 'selesai'),
(14, 2, '2026-12-22 07:47:47', '', 'dine-in', 13000, 0, 13000, 'tunai', 13000, 0, 'selesai'),
(15, 2, '2026-12-22 07:49:25', '', 'dine-in', 15000, 0, 15000, 'tunai', 15000, 0, 'selesai'),
(16, 2, '2026-12-22 07:52:04', '', 'dine-in', 13000, 0, 13000, 'tunai', 13000, 0, 'selesai'),
(17, 2, '2026-12-22 10:31:39', '', 'dine-in', 13000, 0, 13000, 'tunai', 13000, 0, 'selesai');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bahan_baku`
--
ALTER TABLE `bahan_baku`
  ADD PRIMARY KEY (`id_bahan`);

--
-- Indexes for table `kategori_menu`
--
ALTER TABLE `kategori_menu`
  ADD PRIMARY KEY (`id_kategori`);

--
-- Indexes for table `kelompok_stok`
--
ALTER TABLE `kelompok_stok`
  ADD PRIMARY KEY (`id_kelompok`),
  ADD KEY `fk_kelompok_bahan` (`id_bahan`);

--
-- Indexes for table `menu`
--
ALTER TABLE `menu`
  ADD PRIMARY KEY (`id_menu`),
  ADD KEY `fk_menu_kategori` (`id_kategori`);

--
-- Indexes for table `menu_potongan_harga`
--
ALTER TABLE `menu_potongan_harga`
  ADD PRIMARY KEY (`id_menu_potongan`),
  ADD KEY `fk_mp_potongan` (`id_potongan`),
  ADD KEY `fk_mp_menu` (`id_menu`);

--
-- Indexes for table `pemeriksaan_kedaluwarsa`
--
ALTER TABLE `pemeriksaan_kedaluwarsa`
  ADD PRIMARY KEY (`id_pemeriksaan`),
  ADD KEY `fk_periksa_bahan` (`id_bahan`);

--
-- Indexes for table `pengguna`
--
ALTER TABLE `pengguna`
  ADD PRIMARY KEY (`id_pengguna`),
  ADD UNIQUE KEY `nama_pengguna` (`nama_pengguna`);

--
-- Indexes for table `pergerakan_stok`
--
ALTER TABLE `pergerakan_stok`
  ADD PRIMARY KEY (`id_pergerakan`),
  ADD KEY `fk_pergerakan_bahan` (`id_bahan`),
  ADD KEY `fk_pergerakan_kelompok` (`id_kelompok`),
  ADD KEY `fk_pergerakan_pencatat` (`pencatat_id`);

--
-- Indexes for table `potongan_harga`
--
ALTER TABLE `potongan_harga`
  ADD PRIMARY KEY (`id_potongan`);

--
-- Indexes for table `profil_kafe`
--
ALTER TABLE `profil_kafe`
  ADD PRIMARY KEY (`id_profil`);

--
-- Indexes for table `rekap_pemakaian_harian`
--
ALTER TABLE `rekap_pemakaian_harian`
  ADD PRIMARY KEY (`id_rekap`),
  ADD KEY `fk_rekap_bahan` (`id_bahan`),
  ADD KEY `fk_rekap_pemeriksa` (`pemeriksa_id`);

--
-- Indexes for table `resep`
--
ALTER TABLE `resep`
  ADD PRIMARY KEY (`id_resep`),
  ADD KEY `fk_resep_menu` (`id_menu`);

--
-- Indexes for table `rincian_resep`
--
ALTER TABLE `rincian_resep`
  ADD PRIMARY KEY (`id_rincian_resep`),
  ADD KEY `fk_rincianresep_resep` (`id_resep`),
  ADD KEY `fk_rincianresep_bahan` (`id_bahan`);

--
-- Indexes for table `rincian_transaksi`
--
ALTER TABLE `rincian_transaksi`
  ADD PRIMARY KEY (`id_rincian`),
  ADD KEY `fk_rinciantrx_transaksi` (`id_transaksi`),
  ADD KEY `fk_rinciantrx_menu` (`id_menu`);

--
-- Indexes for table `transaksi`
--
ALTER TABLE `transaksi`
  ADD PRIMARY KEY (`id_transaksi`),
  ADD KEY `fk_transaksi_kasir` (`id_kasir`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bahan_baku`
--
ALTER TABLE `bahan_baku`
  MODIFY `id_bahan` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `kategori_menu`
--
ALTER TABLE `kategori_menu`
  MODIFY `id_kategori` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `kelompok_stok`
--
ALTER TABLE `kelompok_stok`
  MODIFY `id_kelompok` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `menu`
--
ALTER TABLE `menu`
  MODIFY `id_menu` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `menu_potongan_harga`
--
ALTER TABLE `menu_potongan_harga`
  MODIFY `id_menu_potongan` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pemeriksaan_kedaluwarsa`
--
ALTER TABLE `pemeriksaan_kedaluwarsa`
  MODIFY `id_pemeriksaan` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pengguna`
--
ALTER TABLE `pengguna`
  MODIFY `id_pengguna` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `pergerakan_stok`
--
ALTER TABLE `pergerakan_stok`
  MODIFY `id_pergerakan` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `potongan_harga`
--
ALTER TABLE `potongan_harga`
  MODIFY `id_potongan` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `profil_kafe`
--
ALTER TABLE `profil_kafe`
  MODIFY `id_profil` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `rekap_pemakaian_harian`
--
ALTER TABLE `rekap_pemakaian_harian`
  MODIFY `id_rekap` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `resep`
--
ALTER TABLE `resep`
  MODIFY `id_resep` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `rincian_resep`
--
ALTER TABLE `rincian_resep`
  MODIFY `id_rincian_resep` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `rincian_transaksi`
--
ALTER TABLE `rincian_transaksi`
  MODIFY `id_rincian` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `transaksi`
--
ALTER TABLE `transaksi`
  MODIFY `id_transaksi` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `kelompok_stok`
--
ALTER TABLE `kelompok_stok`
  ADD CONSTRAINT `fk_kelompok_bahan` FOREIGN KEY (`id_bahan`) REFERENCES `bahan_baku` (`id_bahan`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `menu`
--
ALTER TABLE `menu`
  ADD CONSTRAINT `fk_menu_kategori` FOREIGN KEY (`id_kategori`) REFERENCES `kategori_menu` (`id_kategori`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `menu_potongan_harga`
--
ALTER TABLE `menu_potongan_harga`
  ADD CONSTRAINT `fk_mp_menu` FOREIGN KEY (`id_menu`) REFERENCES `menu` (`id_menu`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_mp_potongan` FOREIGN KEY (`id_potongan`) REFERENCES `potongan_harga` (`id_potongan`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `pemeriksaan_kedaluwarsa`
--
ALTER TABLE `pemeriksaan_kedaluwarsa`
  ADD CONSTRAINT `fk_periksa_bahan` FOREIGN KEY (`id_bahan`) REFERENCES `bahan_baku` (`id_bahan`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `pergerakan_stok`
--
ALTER TABLE `pergerakan_stok`
  ADD CONSTRAINT `fk_pergerakan_bahan` FOREIGN KEY (`id_bahan`) REFERENCES `bahan_baku` (`id_bahan`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pergerakan_kelompok` FOREIGN KEY (`id_kelompok`) REFERENCES `kelompok_stok` (`id_kelompok`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pergerakan_pencatat` FOREIGN KEY (`pencatat_id`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `rekap_pemakaian_harian`
--
ALTER TABLE `rekap_pemakaian_harian`
  ADD CONSTRAINT `fk_rekap_bahan` FOREIGN KEY (`id_bahan`) REFERENCES `bahan_baku` (`id_bahan`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_rekap_pemeriksa` FOREIGN KEY (`pemeriksa_id`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `resep`
--
ALTER TABLE `resep`
  ADD CONSTRAINT `fk_resep_menu` FOREIGN KEY (`id_menu`) REFERENCES `menu` (`id_menu`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `rincian_resep`
--
ALTER TABLE `rincian_resep`
  ADD CONSTRAINT `fk_rincianresep_bahan` FOREIGN KEY (`id_bahan`) REFERENCES `bahan_baku` (`id_bahan`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_rincianresep_resep` FOREIGN KEY (`id_resep`) REFERENCES `resep` (`id_resep`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `rincian_transaksi`
--
ALTER TABLE `rincian_transaksi`
  ADD CONSTRAINT `fk_rinciantrx_menu` FOREIGN KEY (`id_menu`) REFERENCES `menu` (`id_menu`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_rinciantrx_transaksi` FOREIGN KEY (`id_transaksi`) REFERENCES `transaksi` (`id_transaksi`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `transaksi`
--
ALTER TABLE `transaksi`
  ADD CONSTRAINT `fk_transaksi_kasir` FOREIGN KEY (`id_kasir`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE RESTRICT ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
