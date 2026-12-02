-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 02, 2026 at 05:38 PM
-- Server version: 10.11.16-MariaDB
-- PHP Version: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `tubes_pwd`
--
CREATE DATABASE IF NOT EXISTS `tubes_pwd` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `tubes_pwd`;

-- --------------------------------------------------------

--
-- Table structure for table `keranjang`
--

DROP TABLE IF EXISTS `keranjang`;
CREATE TABLE `keranjang` (
  `id_keranjang` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `id_produk` int(11) NOT NULL,
  `tanggal_tambah` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `keranjang`
--

INSERT INTO `keranjang` (`id_keranjang`, `id_user`, `id_produk`, `tanggal_tambah`) VALUES
(1, 4, 4, '2026-11-28 08:12:18'),
(2, 2, 6, '2026-11-28 12:22:01');

-- --------------------------------------------------------

--
-- Table structure for table `permintaan`
--

DROP TABLE IF EXISTS `permintaan`;
CREATE TABLE `permintaan` (
  `id_permintaan` int(11) NOT NULL,
  `id_produk` int(11) NOT NULL,
  `id_pembeli` int(11) NOT NULL,
  `id_penjual` int(11) NOT NULL,
  `pesan` varchar(1000) NOT NULL DEFAULT '',
  `status` enum('Diajukan','Disetujui','Ditolak','Dibatalkan','Selesai') NOT NULL DEFAULT 'Diajukan',
  `tanggal_ajukan` datetime NOT NULL DEFAULT current_timestamp(),
  `tanggal_update` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `permintaan`
--

INSERT INTO `permintaan` (`id_permintaan`, `id_produk`, `id_pembeli`, `id_penjual`, `pesan`, `status`, `tanggal_ajukan`, `tanggal_update`) VALUES
(1, 6, 2, 4, 'daad', 'Selesai', '2026-11-28 20:10:43', '2026-11-28 20:46:23'),
(2, 6, 2, 4, 'aku mau beli', 'Dibatalkan', '2026-11-28 22:21:04', '2026-11-28 22:28:19'),
(3, 6, 2, 4, 'saya mau beli', 'Selesai', '2026-11-28 22:30:01', '2026-11-28 22:31:34'),
(4, 6, 2, 4, 'a', 'Dibatalkan', '2026-12-02 22:31:37', '2026-12-02 23:11:56');

-- --------------------------------------------------------

--
-- Table structure for table `pesan`
--

DROP TABLE IF EXISTS `pesan`;
CREATE TABLE `pesan` (
  `id_pesan` int(10) UNSIGNED NOT NULL,
  `id_produk` int(10) UNSIGNED NOT NULL,
  `id_pengirim` int(10) UNSIGNED NOT NULL,
  `id_penerima` int(10) UNSIGNED NOT NULL,
  `isi_pesan` text NOT NULL,
  `tanggal_kirim` datetime NOT NULL DEFAULT current_timestamp(),
  `media` varchar(255) DEFAULT NULL,
  `tipe_media` varchar(10) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pesan`
--

INSERT INTO `pesan` (`id_pesan`, `id_produk`, `id_pengirim`, `id_penerima`, `isi_pesan`, `tanggal_kirim`, `media`, `tipe_media`) VALUES
(1, 5, 4, 2, 'alo mas', '2026-11-28 15:19:28', NULL, NULL),
(2, 5, 2, 4, 'ya napa mas', '2026-11-28 15:20:07', NULL, NULL),
(3, 5, 4, 2, 'ddd', '2026-11-28 15:20:51', NULL, NULL),
(4, 5, 4, 2, 'ddd', '2026-11-28 15:20:54', NULL, NULL),
(5, 5, 4, 2, 'ddd', '2026-11-28 15:20:55', NULL, NULL),
(6, 5, 4, 2, 'daaad', '2026-11-28 15:27:07', NULL, NULL),
(7, 5, 5, 2, 'alooo', '2026-11-28 19:10:13', NULL, NULL),
(8, 6, 2, 4, 'daad', '2026-11-28 20:10:43', NULL, NULL),
(9, 6, 2, 4, 'halo kak', '2026-11-28 22:16:50', NULL, NULL),
(10, 6, 2, 4, 'aku mau beli', '2026-11-28 22:21:04', NULL, NULL),
(11, 6, 2, 4, 'saya mau beli', '2026-11-28 22:30:01', NULL, NULL),
(12, 6, 2, 4, 'tes', '2026-11-28 22:30:59', NULL, NULL),
(13, 6, 2, 4, 'a', '2026-12-02 22:31:37', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `produk`
--

DROP TABLE IF EXISTS `produk`;
CREATE TABLE `produk` (
  `id_produk` int(10) UNSIGNED NOT NULL,
  `id_user` int(10) UNSIGNED NOT NULL,
  `nama_barang` varchar(150) NOT NULL,
  `kategori` varchar(30) NOT NULL,
  `harga` int(10) UNSIGNED NOT NULL,
  `stok` int(11) NOT NULL DEFAULT 1,
  `deskripsi` text NOT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `status` enum('Tersedia','Terjual') NOT NULL DEFAULT 'Tersedia',
  `tanggal_upload` datetime NOT NULL DEFAULT current_timestamp(),
  `diskon` tinyint(3) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `produk`
--

INSERT INTO `produk` (`id_produk`, `id_user`, `nama_barang`, `kategori`, `harga`, `stok`, `deskripsi`, `foto`, `status`, `tanggal_upload`, `diskon`) VALUES
(4, 2, 'Gigi', 'Aksesoris', 10000, 1, 'adaa', '1429331352e18ae1.png', 'Tersedia', '2026-11-28 13:48:48', 4),
(5, 2, 'Laptop', 'Elektronik', 2500000, 1, 'da', 'ab76a201cbf60a84.jpg', 'Tersedia', '2026-11-28 14:25:28', 85),
(6, 4, 'Shanj', 'Buku', 25000, 96, 'ada', 'a96b9a24344fb2c2.jpg', 'Tersedia', '2026-11-28 15:40:16', 34),
(7, 2, 'Shanj1', 'Fashion', 25000, 1, 'ada', 'f8afaba89b652231.jpg', 'Tersedia', '2026-11-28 22:20:33', 90),
(8, 2, 'Shanj1', 'Fashion', 25000, 1, 'ada', 'dd3b9042590290e2.jpg', 'Tersedia', '2026-11-28 22:30:31', 90);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `nama` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `tanggal_daftar` datetime NOT NULL DEFAULT current_timestamp(),
  `fakultas` varchar(100) DEFAULT NULL,
  `role` enum('user','admin') NOT NULL DEFAULT 'user',
  `npm` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `nama`, `username`, `email`, `password`, `foto`, `tanggal_daftar`, `fakultas`, `role`, `npm`) VALUES
(2, 'jovan', 'jov', 'jovangrwendy12@gmail.com', '$2y$12$hv3k40w4rpmk16HEqlCr0Oo029jdShEsyH.aBQGRNZJX71R0wh9QS', '6b0a808d87851.jpg', '2026-11-28 12:08:34', 'Fakultas Teknik', 'user', NULL),
(4, 'dd', 'pelanggan', 'jovangrwendy1@gmail.com', '$2y$12$MRrCzNTEfdx0t4121DJibOhCW4SV9ojirKdIrUHMBxyaT3iZ3cWS2', '6b0a92667254c.jpg', '2026-11-28 14:53:37', 'Fakultas Teknik', 'user', NULL),
(5, 'asd', 'asa', 'jovan1@gmail.com', '$2y$12$yKpAuMlqGkEoR5wUBX4a1.w6yOCmO6E0Sq8P20qS1Oxa0TMRif32C', NULL, '2026-11-28 19:09:51', 'Fakultas Teknik', 'user', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `keranjang`
--
ALTER TABLE `keranjang`
  ADD PRIMARY KEY (`id_keranjang`),
  ADD UNIQUE KEY `unik_user_produk` (`id_user`,`id_produk`);

--
-- Indexes for table `permintaan`
--
ALTER TABLE `permintaan`
  ADD PRIMARY KEY (`id_permintaan`),
  ADD KEY `idx_pembeli` (`id_pembeli`,`status`),
  ADD KEY `idx_penjual` (`id_penjual`,`status`),
  ADD KEY `idx_produk` (`id_produk`,`status`);

--
-- Indexes for table `pesan`
--
ALTER TABLE `pesan`
  ADD PRIMARY KEY (`id_pesan`),
  ADD KEY `idx_pesan_produk` (`id_produk`),
  ADD KEY `idx_pesan_pengirim` (`id_pengirim`),
  ADD KEY `idx_pesan_penerima` (`id_penerima`);

--
-- Indexes for table `produk`
--
ALTER TABLE `produk`
  ADD PRIMARY KEY (`id_produk`),
  ADD KEY `idx_produk_user` (`id_user`),
  ADD KEY `idx_produk_kategori` (`kategori`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_username` (`username`),
  ADD UNIQUE KEY `uq_email` (`email`),
  ADD UNIQUE KEY `uq_users_username` (`username`),
  ADD UNIQUE KEY `uq_users_email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `keranjang`
--
ALTER TABLE `keranjang`
  MODIFY `id_keranjang` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `permintaan`
--
ALTER TABLE `permintaan`
  MODIFY `id_permintaan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `pesan`
--
ALTER TABLE `pesan`
  MODIFY `id_pesan` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `produk`
--
ALTER TABLE `produk`
  MODIFY `id_produk` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `pesan`
--
ALTER TABLE `pesan`
  ADD CONSTRAINT `fk_pesan_penerima` FOREIGN KEY (`id_penerima`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_pesan_pengirim` FOREIGN KEY (`id_pengirim`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_pesan_produk` FOREIGN KEY (`id_produk`) REFERENCES `produk` (`id_produk`) ON DELETE CASCADE;

--
-- Constraints for table `produk`
--
ALTER TABLE `produk`
  ADD CONSTRAINT `fk_produk_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
