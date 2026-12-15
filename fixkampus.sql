-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 15, 2026 at 04:11 AM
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
-- Database: `fixkampus`
--

-- --------------------------------------------------------

--
-- Table structure for table `foto_pengaduan`
--

CREATE TABLE `foto_pengaduan` (
  `id_foto` int UNSIGNED NOT NULL,
  `id_pengaduan` int UNSIGNED NOT NULL,
  `nama_file` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `lokasi_file` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `uploaded_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pengaduan`
--

CREATE TABLE `pengaduan` (
  `id_pengaduan` int UNSIGNED NOT NULL,
  `nomor_laporan` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_pengguna` int UNSIGNED NOT NULL,
  `id_petugas` int UNSIGNED DEFAULT NULL,
  `tanggal` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `kategori` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `lokasi` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `deskripsi` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('Dikirim','Menunggu Verifikasi','Diproses','Selesai','Ditolak') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Menunggu Verifikasi',
  `alasan_tolak` text COLLATE utf8mb4_unicode_ci,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pengaduan`
--

INSERT INTO `pengaduan` (`id_pengaduan`, `nomor_laporan`, `id_pengguna`, `id_petugas`, `tanggal`, `kategori`, `lokasi`, `deskripsi`, `status`, `alasan_tolak`, `updated_at`) VALUES
(1, 'FK-20261210-0001', 4, 1, '2026-12-10 08:30:00', 'Kelistrikan', 'Gedung A - Ruang Kelas A.203', 'Lampu utama ruang kelas mati total sebanyak 2 buah di sisi depan dekat papan tulis sehingga ruangan cukup gelap saat perkuliahan.', 'Selesai', NULL, '2026-12-13 23:55:31'),
(2, 'FK-20261211-0002', 6, 1, '2026-12-11 10:15:00', 'Pendingin Ruangan (AC)', 'Gedung B - Lab Komputer 2', 'AC unit sebelah kanan hanya mengeluarkan angin dan tidak dingin, suhu ruangan menjadi panas saat praktikum.', 'Selesai', NULL, '2026-12-14 13:05:46'),
(3, 'FK-20261212-0003', 5, NULL, '2026-12-12 13:45:00', 'Meja & Kursi', 'Gedung A - Ruang Kelas A.105', 'Terdapat 3 kursi kuliah yang sandarannya patah dan bautnya longgar di baris belakang.', 'Menunggu Verifikasi', NULL, '2026-12-13 23:55:31'),
(4, 'FK-20261213-0004', 4, NULL, '2026-12-13 09:20:00', 'Toilet & Sanitasi', 'Gedung C - Lantai 1', 'Keran air rusak.', 'Menunggu Verifikasi', NULL, '2026-12-14 13:07:05');

-- --------------------------------------------------------

--
-- Table structure for table `pengguna`
--

CREATE TABLE `pengguna` (
  `id_pengguna` int UNSIGNED NOT NULL,
  `nama` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('pelapor','admin','petugas') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pelapor',
  `sub_role` enum('mahasiswa','dosen') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `identitas` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'NIM / NIDN / NIP',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pengguna`
--

INSERT INTO `pengguna` (`id_pengguna`, `nama`, `email`, `password`, `role`, `sub_role`, `identitas`, `created_at`) VALUES
(1, 'Admin Sarpras Kampus', 'admin@fixkampus.ac.id', '$2y$12$8Sw9MTej8fdz3gHM7QDNQuQ7fxnJzabPMMR/CIBRNEVUbq3XyOiXq', 'admin', NULL, 'ADM-001', '2026-12-13 23:55:31'),
(2, 'Budi Santoso', 'budi.petugas@fixkampus.ac.id', '$2y$12$bMwcqeepXIQ/ABCKTWGp5eXrqXZoWFVCeymuZDdC.JsZUUKetK/yq', 'petugas', NULL, 'PTG-001', '2026-12-13 23:55:31'),
(3, 'Andi Pratama', 'andi.petugas@fixkampus.ac.id', '$2y$12$bMwcqeepXIQ/ABCKTWGp5eXrqXZoWFVCeymuZDdC.JsZUUKetK/yq', 'petugas', NULL, 'PTG-002', '2026-12-13 23:55:31'),
(4, 'Reinhard Christ Andara', 'reinhard@student.undipa.ac.id', '$2y$12$P2IclteMdeeyEpiZSFeRceVtSI1T24OCI7gvoR//94jbnaRg3RP.u', 'pelapor', 'mahasiswa', '252186', '2026-12-13 23:55:31'),
(5, 'Alikha Putri Kirana', 'alikha@student.undipa.ac.id', '$2y$12$P2IclteMdeeyEpiZSFeRceVtSI1T24OCI7gvoR//94jbnaRg3RP.u', 'pelapor', 'mahasiswa', '252158', '2026-12-13 23:55:31'),
(6, 'Ir. Hendra Wijaya, M.Kom.', 'hendra.dosen@undipa.ac.id', '$2y$12$P2IclteMdeeyEpiZSFeRceVtSI1T24OCI7gvoR//94jbnaRg3RP.u', 'pelapor', 'dosen', '0912048801', '2026-12-13 23:55:31');

-- --------------------------------------------------------

--
-- Table structure for table `petugas`
--

CREATE TABLE `petugas` (
  `id_petugas` int UNSIGNED NOT NULL,
  `id_pengguna` int UNSIGNED NOT NULL,
  `nama` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kontak` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `spesialisasi` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status_aktif` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `petugas`
--

INSERT INTO `petugas` (`id_petugas`, `id_pengguna`, `nama`, `kontak`, `spesialisasi`, `status_aktif`, `created_at`) VALUES
(1, 2, 'Budi Santoso', '0812-4100-1101', 'Kelistrikan & Pendingin Ruangan (AC)', 1, '2026-12-13 23:55:31'),
(2, 3, 'Andi Pratama', '0813-4200-2202', 'Meja/Kursi, Komputer & Sanitasi', 1, '2026-12-13 23:55:31');

-- --------------------------------------------------------

--
-- Table structure for table `riwayat_status`
--

CREATE TABLE `riwayat_status` (
  `id_riwayat` int UNSIGNED NOT NULL,
  `id_pengaduan` int UNSIGNED NOT NULL,
  `id_aktor` int UNSIGNED DEFAULT NULL,
  `status` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tanggal` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `catatan` text COLLATE utf8mb4_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `riwayat_status`
--

INSERT INTO `riwayat_status` (`id_riwayat`, `id_pengaduan`, `id_aktor`, `status`, `tanggal`, `catatan`) VALUES
(1, 1, 4, 'Dikirim', '2026-12-10 08:30:00', 'Laporan berhasil dikirim oleh pelapor.'),
(2, 1, 4, 'Menunggu Verifikasi', '2026-12-10 08:30:01', 'Menunggu pemeriksaan dan verifikasi admin.'),
(3, 1, 1, 'Diproses', '2026-12-10 09:10:00', 'Laporan valid. Ditugaskan kepada petugas Budi Santoso.'),
(4, 1, 2, 'Selesai', '2026-12-10 14:20:00', '2 buah lampu LED TL 18W telah diganti dan menyala normal.'),
(5, 2, 6, 'Dikirim', '2026-12-11 10:15:00', 'Laporan berhasil dikirim oleh pelapor.'),
(6, 2, 6, 'Menunggu Verifikasi', '2026-12-11 10:15:01', 'Menunggu pemeriksaan dan verifikasi admin.'),
(7, 2, 1, 'Diproses', '2026-12-11 11:00:00', 'Laporan valid. Ditugaskan kepada petugas Budi Santoso.'),
(8, 2, 2, 'Diproses', '2026-12-12 09:30:00', 'Sedang dilakukan pengecekan freon dan pembersihan filter AC.'),
(9, 3, 5, 'Dikirim', '2026-12-12 13:45:00', 'Laporan berhasil dikirim oleh pelapor.'),
(10, 3, 5, 'Menunggu Verifikasi', '2026-12-12 13:45:01', 'Menunggu pemeriksaan dan verifikasi admin.'),
(11, 4, 4, 'Dikirim', '2026-12-13 09:20:00', 'Laporan berhasil dikirim oleh pelapor.'),
(12, 4, 4, 'Menunggu Verifikasi', '2026-12-13 09:20:01', 'Menunggu pemeriksaan dan verifikasi admin.'),
(13, 4, 1, 'Ditolak', '2026-12-13 10:05:00', 'Lokasi dan detail kerusakan kurang spesifik. Mohon sebutkan toilet pria/wanita dan bilik nomor berapa, serta lampirkan foto bila memungkinkan.'),
(23, 2, 2, 'Selesai', '2026-12-14 13:05:46', 'tugas telah diselesaikan'),
(24, 4, 4, 'Dikirim', '2026-12-14 13:07:05', 'Laporan diperbaiki dan dikirim ulang oleh pelapor.'),
(25, 4, 4, 'Menunggu Verifikasi', '2026-12-14 13:07:06', 'Menunggu pemeriksaan ulang dari admin.');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `foto_pengaduan`
--
ALTER TABLE `foto_pengaduan`
  ADD PRIMARY KEY (`id_foto`),
  ADD KEY `idx_foto_pengaduan` (`id_pengaduan`);

--
-- Indexes for table `pengaduan`
--
ALTER TABLE `pengaduan`
  ADD PRIMARY KEY (`id_pengaduan`),
  ADD UNIQUE KEY `uq_pengaduan_nomor` (`nomor_laporan`),
  ADD KEY `idx_pengaduan_status` (`status`),
  ADD KEY `idx_pengaduan_pengguna` (`id_pengguna`),
  ADD KEY `idx_pengaduan_petugas` (`id_petugas`);

--
-- Indexes for table `pengguna`
--
ALTER TABLE `pengguna`
  ADD PRIMARY KEY (`id_pengguna`),
  ADD UNIQUE KEY `uq_pengguna_email` (`email`);

--
-- Indexes for table `petugas`
--
ALTER TABLE `petugas`
  ADD PRIMARY KEY (`id_petugas`),
  ADD UNIQUE KEY `uq_petugas_pengguna` (`id_pengguna`);

--
-- Indexes for table `riwayat_status`
--
ALTER TABLE `riwayat_status`
  ADD PRIMARY KEY (`id_riwayat`),
  ADD KEY `idx_riwayat_pengaduan` (`id_pengaduan`),
  ADD KEY `fk_riwayat_aktor` (`id_aktor`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `foto_pengaduan`
--
ALTER TABLE `foto_pengaduan`
  MODIFY `id_foto` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `pengaduan`
--
ALTER TABLE `pengaduan`
  MODIFY `id_pengaduan` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `pengguna`
--
ALTER TABLE `pengguna`
  MODIFY `id_pengguna` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `petugas`
--
ALTER TABLE `petugas`
  MODIFY `id_petugas` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `riwayat_status`
--
ALTER TABLE `riwayat_status`
  MODIFY `id_riwayat` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `foto_pengaduan`
--
ALTER TABLE `foto_pengaduan`
  ADD CONSTRAINT `fk_foto_pengaduan` FOREIGN KEY (`id_pengaduan`) REFERENCES `pengaduan` (`id_pengaduan`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `pengaduan`
--
ALTER TABLE `pengaduan`
  ADD CONSTRAINT `fk_pengaduan_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pengaduan_petugas` FOREIGN KEY (`id_petugas`) REFERENCES `petugas` (`id_petugas`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `petugas`
--
ALTER TABLE `petugas`
  ADD CONSTRAINT `fk_petugas_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `riwayat_status`
--
ALTER TABLE `riwayat_status`
  ADD CONSTRAINT `fk_riwayat_aktor` FOREIGN KEY (`id_aktor`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_riwayat_pengaduan` FOREIGN KEY (`id_pengaduan`) REFERENCES `pengaduan` (`id_pengaduan`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
