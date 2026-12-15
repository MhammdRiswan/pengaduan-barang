-- ==========================================================
-- Database: fixkampus
-- Aplikasi Pengaduan Kerusakan Fasilitas Kampus (FixKampus)
-- Berdasarkan Perancangan UML Team FixKampus (RPL)
-- ==========================================================

CREATE DATABASE IF NOT EXISTS `fixkampus`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `fixkampus`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `riwayat_status`;
DROP TABLE IF EXISTS `foto_pengaduan`;
DROP TABLE IF EXISTS `pengaduan`;
DROP TABLE IF EXISTS `petugas`;
DROP TABLE IF EXISTS `pengguna`;
SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------
-- 1. Tabel pengguna (Class: Pengguna)
--    Atribut UML: idPengguna, nama, email, password, role
-- ----------------------------------------------------------
CREATE TABLE `pengguna` (
  `id_pengguna` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(100) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('pelapor', 'admin', 'petugas') NOT NULL DEFAULT 'pelapor',
  `sub_role` ENUM('mahasiswa', 'dosen') NULL DEFAULT NULL,
  `identitas` VARCHAR(50) NULL DEFAULT NULL COMMENT 'NIM / NIDN / NIP',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_pengguna`),
  UNIQUE KEY `uq_pengguna_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- 2. Tabel petugas (Class: Petugas)
--    Atribut UML: idPetugas, nama, kontak
--    Terhubung ke akun pengguna (role = 'petugas') agar dapat login
-- ----------------------------------------------------------
CREATE TABLE `petugas` (
  `id_petugas` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_pengguna` INT UNSIGNED NOT NULL,
  `nama` VARCHAR(100) NOT NULL,
  `kontak` VARCHAR(50) NOT NULL,
  `spesialisasi` VARCHAR(100) NULL DEFAULT NULL,
  `status_aktif` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_petugas`),
  UNIQUE KEY `uq_petugas_pengguna` (`id_pengguna`),
  CONSTRAINT `fk_petugas_pengguna`
    FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- 3. Tabel pengaduan (Class: Pengaduan)
--    Atribut UML: idPengaduan, tanggal, kategori, lokasi, deskripsi, status
--    Alur Status: Dikirim, Menunggu Verifikasi, Diproses, Selesai, Ditolak
-- ----------------------------------------------------------
CREATE TABLE `pengaduan` (
  `id_pengaduan` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nomor_laporan` VARCHAR(30) NOT NULL,
  `id_pengguna` INT UNSIGNED NOT NULL,
  `id_petugas` INT UNSIGNED NULL DEFAULT NULL,
  `tanggal` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `kategori` VARCHAR(80) NOT NULL,
  `lokasi` VARCHAR(150) NOT NULL,
  `deskripsi` TEXT NOT NULL,
  `status` ENUM('Dikirim', 'Menunggu Verifikasi', 'Diproses', 'Selesai', 'Ditolak') NOT NULL DEFAULT 'Menunggu Verifikasi',
  `alasan_tolak` TEXT NULL DEFAULT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_pengaduan`),
  UNIQUE KEY `uq_pengaduan_nomor` (`nomor_laporan`),
  KEY `idx_pengaduan_status` (`status`),
  KEY `idx_pengaduan_pengguna` (`id_pengguna`),
  KEY `idx_pengaduan_petugas` (`id_petugas`),
  CONSTRAINT `fk_pengaduan_pengguna`
    FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_pengaduan_petugas`
    FOREIGN KEY (`id_petugas`) REFERENCES `petugas` (`id_petugas`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- 4. Tabel foto_pengaduan (Class: FotoPengaduan)
--    Atribut UML: idFoto, namaFile, lokasiFile
-- ----------------------------------------------------------
CREATE TABLE `foto_pengaduan` (
  `id_foto` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_pengaduan` INT UNSIGNED NOT NULL,
  `nama_file` VARCHAR(255) NOT NULL,
  `lokasi_file` VARCHAR(255) NOT NULL,
  `uploaded_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_foto`),
  KEY `idx_foto_pengaduan` (`id_pengaduan`),
  CONSTRAINT `fk_foto_pengaduan`
    FOREIGN KEY (`id_pengaduan`) REFERENCES `pengaduan` (`id_pengaduan`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- 5. Tabel riwayat_status (Class: RiwayatStatus)
--    Atribut UML: idRiwayat, status, tanggal, catatan
-- ----------------------------------------------------------
CREATE TABLE `riwayat_status` (
  `id_riwayat` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_pengaduan` INT UNSIGNED NOT NULL,
  `id_aktor` INT UNSIGNED NULL DEFAULT NULL,
  `status` VARCHAR(40) NOT NULL,
  `tanggal` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `catatan` TEXT NULL DEFAULT NULL,
  PRIMARY KEY (`id_riwayat`),
  KEY `idx_riwayat_pengaduan` (`id_pengaduan`),
  CONSTRAINT `fk_riwayat_pengaduan`
    FOREIGN KEY (`id_pengaduan`) REFERENCES `pengaduan` (`id_pengaduan`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_riwayat_aktor`
    FOREIGN KEY (`id_aktor`) REFERENCES `pengguna` (`id_pengguna`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================================
-- SEED DATA AWAL
-- Password default:
--   Admin   : admin123
--   Petugas : petugas123
--   Pelapor : pelapor123
-- ==========================================================

INSERT INTO `pengguna` (`id_pengguna`, `nama`, `email`, `password`, `role`, `sub_role`, `identitas`) VALUES
(1, 'Admin Sarpras Kampus', 'admin@fixkampus.ac.id', '$2y$12$8Sw9MTej8fdz3gHM7QDNQuQ7fxnJzabPMMR/CIBRNEVUbq3XyOiXq', 'admin', NULL, 'ADM-001'),
(2, 'Budi Santoso', 'budi.petugas@fixkampus.ac.id', '$2y$12$bMwcqeepXIQ/ABCKTWGp5eXrqXZoWFVCeymuZDdC.JsZUUKetK/yq', 'petugas', NULL, 'PTG-001'),
(3, 'Andi Pratama', 'andi.petugas@fixkampus.ac.id', '$2y$12$bMwcqeepXIQ/ABCKTWGp5eXrqXZoWFVCeymuZDdC.JsZUUKetK/yq', 'petugas', NULL, 'PTG-002'),
(4, 'Reinhard Christ Andara', 'reinhard@student.undipa.ac.id', '$2y$12$P2IclteMdeeyEpiZSFeRceVtSI1T24OCI7gvoR//94jbnaRg3RP.u', 'pelapor', 'mahasiswa', '252186'),
(5, 'Alikha Putri Kirana', 'alikha@student.undipa.ac.id', '$2y$12$P2IclteMdeeyEpiZSFeRceVtSI1T24OCI7gvoR//94jbnaRg3RP.u', 'pelapor', 'mahasiswa', '252158'),
(6, 'Ir. Hendra Wijaya, M.Kom.', 'hendra.dosen@undipa.ac.id', '$2y$12$P2IclteMdeeyEpiZSFeRceVtSI1T24OCI7gvoR//94jbnaRg3RP.u', 'pelapor', 'dosen', '0912048801');

INSERT INTO `petugas` (`id_petugas`, `id_pengguna`, `nama`, `kontak`, `spesialisasi`, `status_aktif`) VALUES
(1, 2, 'Budi Santoso', '0812-4100-1101', 'Kelistrikan & Pendingin Ruangan (AC)', 1),
(2, 3, 'Andi Pratama', '0813-4200-2202', 'Meja/Kursi, Komputer & Sanitasi', 1);

INSERT INTO `pengaduan` (`id_pengaduan`, `nomor_laporan`, `id_pengguna`, `id_petugas`, `tanggal`, `kategori`, `lokasi`, `deskripsi`, `status`, `alasan_tolak`) VALUES
(1, 'FK-20261210-0001', 4, 1, '2026-12-10 08:30:00', 'Kelistrikan', 'Gedung A - Ruang Kelas A.203', 'Lampu utama ruang kelas mati total sebanyak 2 buah di sisi depan dekat papan tulis sehingga ruangan cukup gelap saat perkuliahan.', 'Selesai', NULL),
(2, 'FK-20261211-0002', 6, 1, '2026-12-11 10:15:00', 'Pendingin Ruangan (AC)', 'Gedung B - Lab Komputer 2', 'AC unit sebelah kanan hanya mengeluarkan angin dan tidak dingin, suhu ruangan menjadi panas saat praktikum.', 'Diproses', NULL),
(3, 'FK-20261212-0003', 5, NULL, '2026-12-12 13:45:00', 'Meja & Kursi', 'Gedung A - Ruang Kelas A.105', 'Terdapat 3 kursi kuliah yang sandarannya patah dan bautnya longgar di baris belakang.', 'Menunggu Verifikasi', NULL),
(4, 'FK-20261213-0004', 4, NULL, '2026-12-13 09:20:00', 'Toilet & Sanitasi', 'Gedung C - Lantai 1', 'Keran air rusak.', 'Ditolak', 'Lokasi dan detail kerusakan kurang spesifik. Mohon sebutkan toilet pria/wanita dan bilik nomor berapa, serta lampirkan foto bila memungkinkan.');

INSERT INTO `riwayat_status` (`id_pengaduan`, `id_aktor`, `status`, `tanggal`, `catatan`) VALUES
(1, 4, 'Dikirim', '2026-12-10 08:30:00', 'Laporan berhasil dikirim oleh pelapor.'),
(1, 4, 'Menunggu Verifikasi', '2026-12-10 08:30:01', 'Menunggu pemeriksaan dan verifikasi admin.'),
(1, 1, 'Diproses', '2026-12-10 09:10:00', 'Laporan valid. Ditugaskan kepada petugas Budi Santoso.'),
(1, 2, 'Selesai', '2026-12-10 14:20:00', '2 buah lampu LED TL 18W telah diganti dan menyala normal.'),

(2, 6, 'Dikirim', '2026-12-11 10:15:00', 'Laporan berhasil dikirim oleh pelapor.'),
(2, 6, 'Menunggu Verifikasi', '2026-12-11 10:15:01', 'Menunggu pemeriksaan dan verifikasi admin.'),
(2, 1, 'Diproses', '2026-12-11 11:00:00', 'Laporan valid. Ditugaskan kepada petugas Budi Santoso.'),
(2, 2, 'Diproses', '2026-12-12 09:30:00', 'Sedang dilakukan pengecekan freon dan pembersihan filter AC.'),

(3, 5, 'Dikirim', '2026-12-12 13:45:00', 'Laporan berhasil dikirim oleh pelapor.'),
(3, 5, 'Menunggu Verifikasi', '2026-12-12 13:45:01', 'Menunggu pemeriksaan dan verifikasi admin.'),

(4, 4, 'Dikirim', '2026-12-13 09:20:00', 'Laporan berhasil dikirim oleh pelapor.'),
(4, 4, 'Menunggu Verifikasi', '2026-12-13 09:20:01', 'Menunggu pemeriksaan dan verifikasi admin.'),
(4, 1, 'Ditolak', '2026-12-13 10:05:00', 'Lokasi dan detail kerusakan kurang spesifik. Mohon sebutkan toilet pria/wanita dan bilik nomor berapa, serta lampirkan foto bila memungkinkan.');
