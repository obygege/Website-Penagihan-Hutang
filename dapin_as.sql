-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Aug 29, 2025 at 01:59 PM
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
-- Database: `dapin_as`
--

-- --------------------------------------------------------

--
-- Table structure for table `pengajuan_pinjaman`
--

CREATE TABLE `pengajuan_pinjaman` (
  `id` int UNSIGNED NOT NULL,
  `user_id` int UNSIGNED NOT NULL,
  `nama_lengkap` varchar(255) NOT NULL,
  `alamat` text NOT NULL,
  `nilai_pinjaman` decimal(10,2) NOT NULL,
  `jatuh_tempo` date DEFAULT NULL,
  `denda` decimal(10,2) DEFAULT '0.00',
  `foto_ktp_path` varchar(255) NOT NULL,
  `foto_selfie_path` varchar(255) NOT NULL,
  `foto_rumah_path` varchar(255) NOT NULL,
  `video_perjanjian_path` varchar(255) NOT NULL,
  `tanda_tangan_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `no_hp` varchar(20) NOT NULL,
  `status` enum('pending','disetujui','belum lunas','lunas') NOT NULL DEFAULT 'pending',
  `tanggal_pengajuan` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `pengajuan_pinjaman`
--

INSERT INTO `pengajuan_pinjaman` (`id`, `user_id`, `nama_lengkap`, `alamat`, `nilai_pinjaman`, `jatuh_tempo`, `denda`, `foto_ktp_path`, `foto_selfie_path`, `foto_rumah_path`, `video_perjanjian_path`, `tanda_tangan_path`, `latitude`, `longitude`, `no_hp`, `status`, `tanggal_pengajuan`) VALUES
(6, 6, 'Roby Akshay', 'Jl. Selarai', '400000.00', '2025-09-03', '0.00', '6_foto_ktp_1756268851.jpg', '6_foto_selfie_1756268851.jpg', '6_foto_rumah_1756268851.jpg', '6_video_perjanjian_1756268851.mp4', NULL, '-2.89482163', '103.84766901', '12312312312313', 'lunas', '2025-08-27 04:27:31'),
(7, 6, 'Roby Akshay', 'Jl. Selarai', '12312312.00', '2025-09-03', '0.00', '6_foto_ktp_1756269499.png', '6_foto_selfie_1756269499.png', '6_foto_rumah_1756269499.jpeg', '6_video_perjanjian_1756269499.mp4', NULL, '-2.89486414', '103.84766086', '083178505503', 'pending', '2025-08-27 04:38:19');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int UNSIGNED NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `role` enum('admin','user') NOT NULL DEFAULT 'admin'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `created_at`, `role`) VALUES
(4, 'admin', 'admin@gmail.com', '$2y$10$d42avs1UPGAR2mPqH0B4iu3GzyC73ZLsZXsovNVkHGDE8mEvBCHYe', '2025-08-24 02:29:47', 'admin'),
(6, 'anggi', 'anggi@gmail.com', '$2y$10$JxRK6TcEdKKsrlznU0K/l.8nFRAY9yD9hLQY.ARS7aCAlBVxxQsMC', '2025-08-24 03:17:38', 'user');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `pengajuan_pinjaman`
--
ALTER TABLE `pengajuan_pinjaman`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `pengajuan_pinjaman`
--
ALTER TABLE `pengajuan_pinjaman`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `pengajuan_pinjaman`
--
ALTER TABLE `pengajuan_pinjaman`
  ADD CONSTRAINT `pengajuan_pinjaman_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
