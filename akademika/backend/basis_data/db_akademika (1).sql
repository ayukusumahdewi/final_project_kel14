-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Waktu pembuatan: 27 Des 2026 pada 08.13
-- Versi server: 8.4.3
-- Versi PHP: 8.6.0

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Basis data: `db_akademika`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `bobot_kkm`
--

CREATE TABLE `bobot_kkm` (
  `id` int NOT NULL,
  `bobot_tugas` int NOT NULL DEFAULT '20',
  `bobot_uh` int NOT NULL DEFAULT '20',
  `bobot_uts` int NOT NULL DEFAULT '30',
  `bobot_uas` int NOT NULL DEFAULT '30',
  `kkm` int NOT NULL DEFAULT '75',
  `diperbarui_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data untuk tabel `bobot_kkm`
--

INSERT INTO `bobot_kkm` (`id`, `bobot_tugas`, `bobot_uh`, `bobot_uts`, `bobot_uas`, `kkm`, `diperbarui_pada`) VALUES
(1, 20, 20, 30, 30, 70, '2026-12-23 14:43:35');

-- --------------------------------------------------------

--
-- Struktur dari tabel `guru`
--

CREATE TABLE `guru` (
  `id` int UNSIGNED NOT NULL,
  `user_id` int UNSIGNED DEFAULT NULL,
  `nip` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_guru` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kelas_id` int DEFAULT NULL,
  `mata_pelajaran` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `jenis_kelamin` enum('L','P') COLLATE utf8mb4_unicode_ci NOT NULL,
  `no_hp` varchar(25) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `alamat` text COLLATE utf8mb4_unicode_ci,
  `status_aktif` tinyint(1) NOT NULL DEFAULT '1',
  `dibuat_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `guru`
--

INSERT INTO `guru` (`id`, `user_id`, `nip`, `nama_guru`, `kelas_id`, `mata_pelajaran`, `jenis_kelamin`, `no_hp`, `alamat`, `status_aktif`, `dibuat_pada`) VALUES
(14, 62, 'G001', 'ayy', 4, 'bahasa indonesia', 'P', '', '', 1, '2026-12-26 17:44:17');

-- --------------------------------------------------------

--
-- Struktur dari tabel `kelas`
--

CREATE TABLE `kelas` (
  `id` int UNSIGNED NOT NULL,
  `kode_kelas` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_kelas` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tingkat` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `keterangan` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dibuat_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `wali_kelas_id` int DEFAULT NULL,
  `wali_kelas` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `kelas`
--

INSERT INTO `kelas` (`id`, `kode_kelas`, `nama_kelas`, `tingkat`, `keterangan`, `dibuat_pada`, `wali_kelas_id`, `wali_kelas`) VALUES
(4, 'KLS-1A', '1A', '1', 'Kelas 1 Rombel A', '2026-12-20 03:32:20', 14, 'ayy'),
(5, 'KLS-1B', '1B', '1', 'Kelas 1 Rombel B', '2026-12-20 03:32:20', NULL, NULL),
(6, 'KLS-1C', '1C', '1', 'Kelas 1 Rombel C', '2026-12-20 03:32:20', NULL, NULL),
(7, 'KLS-2A', '2A', '2', 'Kelas 2 Rombel A', '2026-12-20 03:32:20', 10, 'yulia iqlima'),
(8, 'KLS-2B', '2B', '2', 'Kelas 2 Rombel B', '2026-12-20 03:32:20', NULL, NULL),
(9, 'KLS-2C', '2C', '2', 'Kelas 2 Rombel C', '2026-12-20 03:32:20', NULL, NULL),
(10, 'KLS-3A', '3A', '3', 'Kelas 3 Rombel A', '2026-12-20 03:32:20', NULL, NULL),
(11, 'KLS-3B', '3B', '3', 'Kelas 3 Rombel B', '2026-12-20 03:32:20', NULL, NULL),
(12, 'KLS-3C', '3C', '3', 'Kelas 3 Rombel C', '2026-12-20 03:32:20', NULL, NULL),
(13, 'KLS-4A', '4A', '4', 'Kelas 4 Rombel A', '2026-12-20 03:32:20', NULL, NULL),
(14, 'KLS-4B', '4B', '4', 'Kelas 4 Rombel B', '2026-12-20 03:32:20', NULL, NULL),
(15, 'KLS-4C', '4C', '4', 'Kelas 4 Rombel C', '2026-12-20 03:32:20', NULL, NULL),
(16, 'KLS-5A', '5A', '5', 'Kelas 5 Rombel A', '2026-12-20 03:32:20', NULL, NULL),
(17, 'KLS-5B', '5B', '5', 'Kelas 5 Rombel B', '2026-12-20 03:32:20', NULL, NULL),
(18, 'KLS-5C', '5C', '5', 'Kelas 5 Rombel C', '2026-12-20 03:32:20', NULL, NULL),
(19, 'KLS-6A', '6A', '6', 'Kelas 6 Rombel A', '2026-12-20 03:32:20', NULL, NULL),
(20, 'KLS-6B', '6B', '6', 'Kelas 6 Rombel B', '2026-12-20 03:32:20', NULL, NULL),
(21, 'KLS-6C', '6C', '6', 'Kelas 6 Rombel C', '2026-12-20 03:32:20', 7, 'Maheza');

-- --------------------------------------------------------

--
-- Struktur dari tabel `log_aktivitas`
--

CREATE TABLE `log_aktivitas` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` int UNSIGNED DEFAULT NULL,
  `nama_pengguna` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role_aktif` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jenis_aktivitas` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `deskripsi` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `data_terkait` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `waktu_aktivitas` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `log_aktivitas`
--

INSERT INTO `log_aktivitas` (`id`, `user_id`, `nama_pengguna`, `role_aktif`, `jenis_aktivitas`, `deskripsi`, `data_terkait`, `waktu_aktivitas`) VALUES
(1, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-16 16:49:35'),
(2, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-16 17:41:02'),
(3, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-16 17:46:11'),
(4, NULL, 'admin', 'tamu', 'LOGIN_GAGAL', 'Percobaan login gagal untuk username: admin', 'admin', '2026-12-16 17:47:07'),
(5, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-16 17:47:21'),
(6, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-16 17:47:36'),
(7, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-16 17:49:16'),
(8, NULL, 'guru', 'tamu', 'LOGIN_GAGAL', 'Percobaan login gagal untuk username: guru', 'guru', '2026-12-16 18:23:47'),
(9, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-16 18:33:03'),
(10, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-16 18:59:04'),
(11, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-16 21:15:18'),
(12, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-16 21:26:48'),
(13, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-17 15:48:22'),
(14, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-17 16:01:04'),
(15, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-17 16:37:04'),
(16, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-18 20:11:48'),
(17, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-18 21:08:17'),
(18, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-18 21:28:10'),
(19, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-18 22:11:13'),
(20, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-18 22:31:27'),
(21, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-18 22:47:36'),
(22, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-18 23:18:02'),
(23, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-18 23:33:52'),
(24, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-18 23:52:55'),
(25, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-19 00:04:55'),
(26, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-19 00:22:12'),
(27, NULL, '00123', 'tamu', 'LOGIN_GAGAL', 'Percobaan login gagal untuk username: 00123', '00123', '2026-12-19 00:23:14'),
(28, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-19 00:24:55'),
(29, NULL, 'Laila hafidz', 'wali_murid', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: wali_murid', '00123', '2026-12-19 00:29:23'),
(30, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-19 00:34:57'),
(31, NULL, 'Laila hafidz', 'wali_murid', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: wali_murid', '00123', '2026-12-19 00:35:39'),
(32, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-19 00:36:38'),
(33, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-20 10:05:02'),
(34, 1, 'Administrator AKADEMIKA', 'admin', 'TAMBAH_SISWA', 'Menambahkan data siswa baru: Catryna (NIS: 004)', 'siswa_id:1', '2026-12-20 10:17:20'),
(35, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-20 10:21:46'),
(36, 1, 'Administrator AKADEMIKA', 'admin', 'TAMBAH_SISWA', 'Menambahkan data siswa baru: Catryna (NIS: 005)', 'siswa_id:3', '2026-12-20 10:23:31'),
(37, 1, 'Administrator AKADEMIKA', 'admin', 'TAMBAH_SISWA', 'Menambahkan data siswa baru: Ayuu (NIS: 006)', 'siswa_id:4', '2026-12-20 10:27:53'),
(38, 1, 'Administrator AKADEMIKA', 'admin', 'EDIT_SISWA', 'Memperbarui data siswa: Ayuu (NIS: 006)', 'siswa_id:4', '2026-12-20 10:37:45'),
(39, 1, 'Administrator AKADEMIKA', 'admin', 'EDIT_SISWA', 'Memperbarui data siswa: Catryna (NIS: 005)', 'siswa_id:3', '2026-12-20 10:37:58'),
(40, 1, 'Administrator AKADEMIKA', 'admin', 'EDIT_SISWA', 'Memperbarui data siswa: Catryna (NIS: 004)', 'siswa_id:1', '2026-12-20 10:38:13'),
(41, 1, 'Administrator AKADEMIKA', 'admin', 'TAMBAH_GURU', 'Menambahkan data guru baru: Alika (NIP: 111234)', 'guru_id:1', '2026-12-20 11:01:40'),
(42, 1, 'Administrator AKADEMIKA', 'admin', 'EDIT_GURU', 'Memperbarui data guru: Alika (NIP: 111234)', 'guru_id:1', '2026-12-20 11:01:56'),
(43, 1, 'Administrator AKADEMIKA', 'admin', 'TAMBAH_GURU', 'Menambahkan data guru baru: Afifah (NIP: 1123456)', 'guru_id:2', '2026-12-20 11:19:57'),
(44, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-20 11:47:28'),
(45, 1, 'Administrator AKADEMIKA', 'admin', 'TAMBAH_WALI_MURID', 'Menambahkan data wali murid baru: Adil Zulhidan', 'wali_murid_id:1', '2026-12-20 11:48:28'),
(46, 1, 'Administrator AKADEMIKA', 'admin', 'EDIT_WALI_MURID', 'Memperbarui data wali murid: Adil Zulhidan', 'wali_murid_id:1', '2026-12-20 11:51:59'),
(47, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-20 12:01:52'),
(48, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-20 12:16:34'),
(49, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-20 13:05:28'),
(50, 1, 'Administrator AKADEMIKA', 'admin', 'TAMBAH_GURU', 'Menambahkan data guru baru: Firda (NIP: 111234)', 'guru_id:3', '2026-12-20 13:10:51'),
(51, 1, 'Administrator AKADEMIKA', 'admin', 'HAPUS_GURU', 'Menghapus data guru: Firda', 'guru_id:3', '2026-12-20 13:11:17'),
(52, 1, 'Administrator AKADEMIKA', 'admin', 'TAMBAH_GURU', 'Menambahkan data guru baru: Yulia (NIP: 111234)', 'guru_id:4', '2026-12-20 13:12:10'),
(53, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-20 13:28:03'),
(54, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-20 13:45:16'),
(55, 1, 'Administrator AKADEMIKA', 'admin', 'EDIT_AKUN', 'Memperbarui akun pengguna ID 19 (111234_1)', '111234_1', '2026-12-20 13:52:50'),
(56, NULL, 'Laila', 'guru', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: guru', '111234_1', '2026-12-20 13:53:20'),
(57, NULL, 'Laila', 'guru', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: guru', '111234_1', '2026-12-20 14:03:43'),
(58, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-20 14:05:14'),
(59, NULL, 'Laila', 'guru', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: guru', '111234_1', '2026-12-20 14:07:27'),
(60, NULL, 'Laila', 'guru', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: guru', '111234_1', '2026-12-20 14:39:16'),
(61, NULL, 'Laila', 'guru', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: guru', '111234_1', '2026-12-20 14:52:19'),
(62, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-20 14:56:31'),
(63, 1, 'Administrator AKADEMIKA', 'admin', 'HAPUS_SISWA', 'Menghapus data siswa: Catryna', 'siswa_id:3', '2026-12-20 14:57:51'),
(64, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-20 15:08:05'),
(65, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-20 15:16:15'),
(66, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-20 18:47:40'),
(67, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-20 19:42:45'),
(68, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-20 21:03:33'),
(69, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-20 23:28:07'),
(70, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-20 23:53:47'),
(71, NULL, '004', 'tamu', 'LOGIN_GAGAL', 'Percobaan login gagal untuk username: 004', '004', '2026-12-20 23:55:22'),
(72, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-20 23:55:43'),
(73, NULL, 'Adil Zulhidan', 'wali_murid', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: wali_murid', '004', '2026-12-21 00:12:01'),
(74, NULL, 'Laila', 'guru', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: guru', '111234_1', '2026-12-21 00:31:47'),
(75, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-21 00:54:35'),
(76, NULL, 'Laila', 'guru', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: guru', '111234_1', '2026-12-21 01:31:43'),
(77, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-21 01:32:15'),
(78, NULL, 'Laila', 'guru', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: guru', '111234_1', '2026-12-21 01:33:14'),
(79, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-21 01:53:32'),
(80, NULL, 'Adill', 'kepala_sekolah', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: kepala_sekolah', 'kepala_sekolah', '2026-12-21 02:04:45'),
(81, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-21 02:13:31'),
(82, NULL, 'Adill', 'kepala_sekolah', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: kepala_sekolah', 'kepala_sekolah', '2026-12-21 16:59:10'),
(83, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-21 17:09:53'),
(84, NULL, 'Laila', 'guru', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: guru', '111234_1', '2026-12-21 17:38:01'),
(85, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-23 08:37:55'),
(86, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-23 09:24:04'),
(87, NULL, 'admin', 'tamu', 'LOGIN_GAGAL', 'Percobaan login gagal untuk username: admin', 'admin', '2026-12-23 09:25:00'),
(88, NULL, 'admin', 'tamu', 'LOGIN_GAGAL', 'Percobaan login gagal untuk username: admin', 'admin', '2026-12-23 09:26:53'),
(89, NULL, 'admin', 'tamu', 'LOGIN_GAGAL', 'Percobaan login gagal untuk username: admin', 'admin', '2026-12-23 09:27:04'),
(90, NULL, 'admin', 'tamu', 'LOGIN_GAGAL', 'Percobaan login gagal untuk username: admin', 'admin', '2026-12-23 09:29:00'),
(91, NULL, 'admin', 'tamu', 'LOGIN_GAGAL', 'Percobaan login gagal untuk username: admin', 'admin', '2026-12-23 09:31:17'),
(92, NULL, 'admin', 'tamu', 'LOGIN_GAGAL', 'Percobaan login gagal untuk username: admin', 'admin', '2026-12-23 09:32:28'),
(93, NULL, 'admin', 'tamu', 'LOGIN_GAGAL', 'Percobaan login gagal untuk username: admin', 'admin', '2026-12-23 09:34:47'),
(94, NULL, 'admin', 'tamu', 'LOGIN_GAGAL', 'Percobaan login gagal untuk username: admin', 'admin', '2026-12-23 09:35:51'),
(95, NULL, 'admin', 'tamu', 'LOGIN_GAGAL', 'Percobaan login gagal untuk username: admin', 'admin', '2026-12-23 09:35:59'),
(96, NULL, 'admin', 'tamu', 'LOGIN_GAGAL', 'Percobaan login gagal untuk username: admin', 'admin', '2026-12-23 09:36:18'),
(97, NULL, 'admin', 'tamu', 'LOGIN_GAGAL', 'Percobaan login gagal untuk username: admin', 'admin', '2026-12-23 10:05:58'),
(98, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-23 10:06:18'),
(99, NULL, 'admin', 'tamu', 'LOGIN_GAGAL', 'Percobaan login gagal untuk username: admin', 'admin', '2026-12-23 10:15:49'),
(100, NULL, 'admin', 'tamu', 'LOGIN_GAGAL', 'Percobaan login gagal untuk username: admin', 'admin', '2026-12-23 10:16:04'),
(101, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-23 10:16:17'),
(102, NULL, 'admin', 'tamu', 'LOGIN_GAGAL', 'Percobaan login gagal untuk username: admin', 'admin', '2026-12-23 10:16:50'),
(103, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-23 10:16:58'),
(104, NULL, 'admin', 'tamu', 'LOGIN_GAGAL', 'Percobaan login gagal untuk username: admin', 'admin', '2026-12-23 11:02:47'),
(105, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-23 11:02:55'),
(106, NULL, 'admin', 'tamu', 'LOGIN_GAGAL', 'Percobaan login gagal untuk username: admin', 'admin', '2026-12-23 11:03:31'),
(107, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-23 11:03:57'),
(108, NULL, 'admin', 'tamu', 'LOGIN_GAGAL', 'Percobaan login gagal untuk username: admin', 'admin', '2026-12-23 11:17:44'),
(109, NULL, 'admin', 'tamu', 'LOGIN_GAGAL', 'Percobaan login gagal untuk username: admin', 'admin', '2026-12-23 11:17:58'),
(110, NULL, 'admin', 'tamu', 'LOGIN_GAGAL', 'Percobaan login gagal untuk username: admin', 'admin', '2026-12-23 11:18:08'),
(111, NULL, 'admin', 'tamu', 'LOGIN_GAGAL', 'Percobaan login gagal untuk username: admin', 'admin', '2026-12-23 11:18:18'),
(112, NULL, 'admin', 'tamu', 'LOGIN_GAGAL', 'Percobaan login gagal untuk username: admin', 'admin', '2026-12-23 11:18:26'),
(113, NULL, 'Laila', 'guru', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: guru', '111234_1', '2026-12-23 11:19:36'),
(114, NULL, 'Laila', 'guru', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: guru', '111234_1', '2026-12-23 11:21:50'),
(115, NULL, '111234_1', 'tamu', 'LOGIN_GAGAL', 'Percobaan login gagal untuk username: 111234_1', '111234_1', '2026-12-23 11:22:07'),
(116, NULL, 'admin', 'tamu', 'LOGIN_GAGAL', 'Percobaan login gagal untuk username: admin', 'admin', '2026-12-23 11:26:14'),
(117, NULL, 'admin', 'tamu', 'LOGIN_GAGAL', 'Percobaan login gagal untuk username: admin', 'admin', '2026-12-23 11:33:42'),
(118, NULL, 'admin', 'tamu', 'LOGIN_GAGAL', 'Percobaan login gagal untuk username: admin', 'admin', '2026-12-23 11:33:56'),
(119, NULL, 'admin', 'tamu', 'LOGIN_GAGAL', 'Percobaan login gagal untuk username: admin', 'admin', '2026-12-23 11:34:28'),
(120, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-23 11:36:26'),
(121, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-23 12:08:04'),
(122, NULL, 'admin', 'tamu', 'LOGIN_GAGAL', 'Percobaan login gagal untuk username: admin', 'admin', '2026-12-23 12:13:53'),
(123, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-23 12:14:04'),
(124, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-23 12:18:01'),
(125, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-23 12:57:24'),
(126, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-23 17:49:37'),
(127, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-23 17:57:34'),
(128, NULL, 'admin', 'tamu', 'LOGIN_GAGAL', 'Percobaan login gagal untuk username: admin', 'admin', '2026-12-23 17:58:26'),
(129, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-23 17:58:35'),
(130, 1, 'Administrator AKADEMIKA', 'admin', 'TAMBAH_SISWA', 'Menambahkan data siswa baru: dilaa (NIS: 007)', 'siswa_id:6', '2026-12-23 18:30:32'),
(131, 1, 'Administrator AKADEMIKA', 'admin', 'EDIT_SISWA', 'Memperbarui data siswa: Catryna (NIS: 004)', 'siswa_id:1', '2026-12-23 18:39:21'),
(132, 1, 'Administrator AKADEMIKA', 'admin', 'EDIT_SISWA', 'Memperbarui data siswa: catrynn (NIS: 004)', 'siswa_id:1', '2026-12-23 18:42:14'),
(133, 1, 'Administrator AKADEMIKA', 'admin', 'EDIT_SISWA', 'Memperbarui data siswa: ayuu (NIS: 006)', 'siswa_id:4', '2026-12-23 18:45:39'),
(134, 1, 'Administrator AKADEMIKA', 'admin', 'EDIT_SISWA', 'Memperbarui data siswa: ayuu kusumah (NIS: 006)', 'siswa_id:4', '2026-12-23 18:47:32'),
(135, 1, 'Administrator AKADEMIKA', 'admin', 'HAPUS_SISWA', 'Menghapus data siswa: dilaa', 'siswa_id:6', '2026-12-23 18:58:06'),
(136, 1, 'Administrator AKADEMIKA', 'admin', 'HAPUS_SISWA', 'Menghapus data siswa: ayuu kusumah', 'siswa_id:4', '2026-12-23 18:58:09'),
(137, 1, 'Administrator AKADEMIKA', 'admin', 'HAPUS_SISWA', 'Menghapus data siswa: catrynn', 'siswa_id:1', '2026-12-23 18:58:11'),
(138, 1, 'Administrator AKADEMIKA', 'admin', 'TAMBAH_SISWA', 'Menambahkan data siswa baru: dilaa (NIS: NIS-001)', 'siswa_id:8', '2026-12-23 19:00:06'),
(139, 1, 'Administrator AKADEMIKA', 'admin', 'EDIT_SISWA', 'Memperbarui data siswa: dilaa (NIS: NIS-001)', 'siswa_id:8', '2026-12-23 19:00:57'),
(140, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-24 15:08:06'),
(141, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-24 16:01:39'),
(142, 1, 'Administrator AKADEMIKA', 'admin', 'EDIT_AKUN', 'Memperbarui akun pengguna ID 34 (G001)', 'G001', '2026-12-24 16:21:32'),
(143, 1, 'Administrator AKADEMIKA', 'admin', 'EDIT_AKUN', 'Memperbarui akun pengguna ID 36 (NIS-001)', 'NIS-001', '2026-12-24 16:22:40'),
(144, 1, 'Administrator AKADEMIKA', 'admin', 'EDIT_AKUN', 'Memperbarui akun pengguna ID 37 (kepala_sekolah)', 'kepala_sekolah', '2026-12-24 16:22:53'),
(145, 1, 'Administrator AKADEMIKA', 'admin', 'EDIT_AKUN', 'Memperbarui akun pengguna ID 37 (kepala_sekolah)', 'kepala_sekolah', '2026-12-24 16:23:13'),
(146, 1, 'Administrator AKADEMIKA', 'admin', 'EDIT_AKUN', 'Memperbarui akun pengguna ID 34 (G001)', 'G001', '2026-12-24 16:24:48'),
(147, 1, 'Administrator AKADEMIKA', 'admin', 'EDIT_AKUN', 'Memperbarui akun pengguna ID 34 (G001)', 'G001', '2026-12-24 16:24:54'),
(148, 1, 'Administrator AKADEMIKA', 'admin', 'EDIT_AKUN', 'Memperbarui akun pengguna ID 39 (W1001)', 'W1001', '2026-12-24 16:45:48'),
(149, 1, 'Administrator AKADEMIKA', 'admin', 'EDIT_AKUN', 'Memperbarui akun pengguna ID 39 (W1001)', 'W1001', '2026-12-24 16:52:58'),
(150, 1, 'Administrator AKADEMIKA', 'admin', 'EDIT_AKUN', 'Memperbarui akun pengguna ID 40 (W1001)', 'W1001', '2026-12-24 16:56:09'),
(151, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-24 17:28:04'),
(152, NULL, 'Intan Fadhilah', 'wali_murid', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: wali_murid', 'W1001', '2026-12-24 17:30:31'),
(153, NULL, 'Adil Zulhidan', 'kepala_sekolah', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: kepala_sekolah', 'kepala_sekolah', '2026-12-24 17:43:16'),
(154, NULL, 'Intan Fadhilah', 'wali_murid', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: wali_murid', 'W1001', '2026-12-24 17:44:03'),
(155, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-24 19:03:16'),
(156, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-25 15:07:57'),
(157, NULL, 'root', 'tamu', 'LOGIN_GAGAL', 'Percobaan login gagal untuk username: root', 'root', '2026-12-25 16:28:29'),
(158, NULL, 'root', 'tamu', 'LOGIN_GAGAL', 'Percobaan login gagal untuk username: root', 'root', '2026-12-25 16:28:41'),
(159, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-25 16:29:03'),
(160, 1, 'Administrator AKADEMIKA', 'admin', 'TAMBAH_SISWA', 'Menambahkan data siswa baru: hamzah (NIS: NIS-003)', 'siswa_id:9', '2026-12-25 17:25:27'),
(161, NULL, 'Laila hafidz', 'guru', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: guru', 'G001', '2026-12-25 17:31:14'),
(162, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-25 17:33:07'),
(163, NULL, 'Laila hafidz', 'guru', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: guru', 'G001', '2026-12-25 17:34:30'),
(164, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-25 18:06:09'),
(165, NULL, 'Laila hafidz', 'guru', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: guru', 'G001', '2026-12-25 18:12:12'),
(166, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-25 19:47:17'),
(167, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-25 20:16:30'),
(168, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-25 21:19:55'),
(169, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-25 21:27:06'),
(170, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-25 21:30:17'),
(171, 1, 'Administrator AKADEMIKA', 'admin', 'TAMBAH_SISWA', 'Menambahkan data siswa baru: catrynaa (NIS: NIS-002)', 'siswa_id:10', '2026-12-25 21:35:40'),
(172, 1, 'Administrator AKADEMIKA', 'admin', 'EDIT_SISWA', 'Memperbarui data siswa: catrynaa (NIS: NIS-002)', 'siswa_id:10', '2026-12-25 21:36:04'),
(173, 1, 'Administrator AKADEMIKA', 'admin', 'EDIT_SISWA', 'Memperbarui data siswa: hamzah a (NIS: NIS-003)', 'siswa_id:9', '2026-12-25 21:36:44'),
(174, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-25 21:50:28'),
(175, 1, 'Administrator AKADEMIKA', 'admin', 'EDIT_SISWA', 'Memperbarui data siswa: hamzah a (NIS: NIS-003)', 'siswa_id:9', '2026-12-25 21:59:27'),
(176, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-25 22:17:47'),
(177, NULL, 'Laila hafidz', 'guru', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: guru', 'G001', '2026-12-25 22:19:45'),
(178, NULL, 'Laila hafidz', 'guru', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: guru', 'G001', '2026-12-25 22:36:08'),
(179, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-25 22:39:44'),
(180, NULL, 'Adil Zulhidan', 'kepala_sekolah', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: kepala_sekolah', 'kepala_sekolah', '2026-12-25 22:41:28'),
(181, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-25 22:45:21'),
(182, NULL, 'yulia iqlima', 'guru', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: guru', 'G002', '2026-12-25 22:48:31'),
(183, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-25 22:49:52'),
(184, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-25 23:14:42'),
(185, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-25 23:25:49'),
(186, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-25 23:38:50'),
(187, NULL, 'Laila hafidz', 'guru', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: guru', 'G001', '2026-12-25 23:44:14'),
(188, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-25 23:44:28'),
(189, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-26 00:07:15'),
(190, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-26 00:12:16'),
(191, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-26 00:26:18'),
(192, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-26 00:28:52'),
(193, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-26 00:33:36'),
(194, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-26 00:39:11'),
(195, NULL, 'admin', 'tamu', 'LOGIN_GAGAL', 'Percobaan login gagal untuk username: admin', 'admin', '2026-12-26 00:39:48'),
(196, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-26 00:39:56'),
(197, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-26 00:44:01'),
(198, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-26 00:57:39'),
(199, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-26 09:01:07'),
(200, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-26 09:06:55'),
(201, 1, 'Administrator AKADEMIKA', 'admin', 'EDIT_SISWA', 'Memperbarui data siswa: keonho (NIS: NIS-003)', 'siswa_id:9', '2026-12-26 09:33:42'),
(202, NULL, 'Ayu Kusumah Dewi', 'wali_murid', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: wali_murid', 'WM1001', '2026-12-26 09:36:05'),
(203, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-26 09:43:36'),
(204, 1, 'Administrator AKADEMIKA', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-26 09:53:31'),
(205, NULL, 'Maheza', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'A001', '2026-12-26 09:57:37'),
(206, 1, 'Admin Akademika', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-26 09:57:54'),
(207, NULL, 'admin', 'tamu', 'LOGIN_GAGAL', 'Percobaan login gagal untuk identitas: admin', 'admin', '2026-12-26 10:16:19'),
(208, NULL, 'admin', 'tamu', 'LOGIN_GAGAL', 'Percobaan login gagal untuk identitas: admin', 'admin', '2026-12-26 10:16:28'),
(209, 1, 'ayuu', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-26 10:16:35'),
(210, 1, 'Admin Akademika', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-26 10:17:23'),
(211, NULL, 'admin', 'tamu', 'LOGIN_GAGAL', 'Percobaan login gagal untuk identitas: admin', 'admin', '2026-12-26 10:19:14'),
(212, 1, 'Admin Akademika', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-26 10:19:24'),
(213, 1, 'Admin Akademika', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-26 12:44:32'),
(214, NULL, 'G001', 'tamu', 'LOGIN_GAGAL', 'Percobaan login gagal untuk identitas: G001', 'G001', '2026-12-26 13:25:04'),
(215, NULL, 'G001', 'tamu', 'LOGIN_GAGAL', 'Percobaan login gagal untuk identitas: G001', 'G001', '2026-12-26 13:25:19'),
(216, NULL, 'G001', 'tamu', 'LOGIN_GAGAL', 'Percobaan login gagal untuk identitas: G001', 'G001', '2026-12-26 13:25:53'),
(217, 1, 'Admin Akademika', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-26 13:27:04'),
(218, 1, 'Admin Akademika', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-26 15:24:26'),
(219, 1, 'Admin Akademika', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-26 23:36:19'),
(220, 1, 'Admin Akademika', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-26 23:41:52'),
(221, NULL, 'elaa', 'guru', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: guru', 'G001', '2026-12-26 23:49:30'),
(222, 1, 'Admin Akademika', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-26 23:49:40'),
(223, 1, 'Admin Akademika', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-26 23:58:02'),
(224, 1, 'Admin Akademika', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-27 00:05:16'),
(225, 1, 'Admin Akademika', 'admin', 'EDIT_SISWA', 'Memperbarui data siswa: keonhohhh (NIS: NIS-003, NISN: 00112345)', 'siswa_id:9', '2026-12-27 00:15:45'),
(226, 1, 'Admin Akademika', 'admin', 'EDIT_SISWA', 'Memperbarui data siswa: keonho (NIS: NIS-003, NISN: 00112345)', 'siswa_id:9', '2026-12-27 00:15:52'),
(227, 1, 'Admin Akademika', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-27 00:51:41'),
(228, 1, 'Admin Akademika', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-27 01:12:19'),
(229, 1, 'Admin Akademika', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-27 01:31:21'),
(230, 1, 'Admin Akademika', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-27 01:34:24'),
(231, 62, 'ayy', 'guru', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: guru', 'G001', '2026-12-27 01:39:03'),
(232, 63, 'Adil Zulhidan', 'wali_murid', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: wali_murid', 'WM1-001', '2026-12-27 01:39:20'),
(233, 1, 'Admin Akademika', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-27 01:42:32'),
(234, 1, 'Admin Akademika', 'admin', 'EDIT_SISWA', 'Memperbarui data siswa: catrynaa (NIS: NIS-002, NISN: 0098765)', 'siswa_id:10', '2026-12-27 01:42:55'),
(235, 62, 'ayy', 'guru', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: guru', 'G001', '2026-12-27 01:43:16'),
(236, 63, 'Adil Zulhidan', 'wali_murid', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: wali_murid', 'WM1-001', '2026-12-27 08:40:51'),
(237, 63, 'Adil Zulhidan', 'wali_murid', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: wali_murid', 'WM1-001', '2026-12-27 09:08:33'),
(238, 1, 'Admin Akademika', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-27 09:12:22'),
(239, 63, 'Adil Zulhidan', 'wali_murid', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: wali_murid', 'WM1-001', '2026-12-27 09:13:15'),
(240, 1, 'Admin Akademika', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-27 09:21:25'),
(241, 1, 'Admin Akademika', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-27 09:30:51'),
(242, 63, 'Adil Zulhidan', 'wali_murid', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: wali_murid', 'WM1-001', '2026-12-27 09:31:16'),
(243, 63, 'Adil Zulhidan', 'wali_murid', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: wali_murid', 'WM1-001', '2026-12-27 09:37:13'),
(244, 57, 'adill', 'kepala_sekolah', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: kepala_sekolah', 'kepala_sekolah', '2026-12-27 09:37:38'),
(245, 57, 'adill', 'kepala_sekolah', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: kepala_sekolah', 'kepala_sekolah', '2026-12-27 09:43:37'),
(246, 62, 'ayy', 'guru', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: guru', 'G001', '2026-12-27 09:49:13'),
(247, 62, 'ayy', 'guru', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: guru', 'G001', '2026-12-27 09:58:56'),
(248, 62, 'ayy', 'guru', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: guru', 'G001', '2026-12-27 10:11:25'),
(249, 62, 'ayy', 'guru', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: guru', 'G001', '2026-12-27 10:20:13'),
(250, 62, 'ayy', 'guru', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: guru', 'G001', '2026-12-27 10:27:11'),
(251, 1, 'Admin Akademika', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-27 10:45:55'),
(252, 1, 'Admin Akademika', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-27 10:47:24'),
(253, 1, 'Admin Akademika', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-27 10:51:21'),
(254, 1, 'Admin Akademika', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-27 10:53:20'),
(255, 1, 'Admin Akademika', 'admin', 'LOGIN', 'Pengguna berhasil login dengan peran aktif: admin', 'admin', '2026-12-27 11:43:03');

-- --------------------------------------------------------

--
-- Struktur dari tabel `mata_pelajaran`
--

CREATE TABLE `mata_pelajaran` (
  `id_mapel` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_mapel` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `deskripsi` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dibuat_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `tingkat` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `guru_id` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `mata_pelajaran`
--

INSERT INTO `mata_pelajaran` (`id_mapel`, `nama_mapel`, `deskripsi`, `dibuat_pada`, `tingkat`, `guru_id`) VALUES
('MBI002', 'bahasa indonesia', 'fase A', '2026-12-25 10:30:40', '2', NULL),
('MG3001', 'Inggris', NULL, '2026-12-25 15:46:46', '3', 10),
('MT1001', 'Matematika', NULL, '2026-12-23 14:43:06', '1', NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `nilai`
--

CREATE TABLE `nilai` (
  `id` varchar(25) COLLATE utf8mb4_unicode_ci NOT NULL,
  `siswa_id` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `guru_id` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kelas_id` int UNSIGNED NOT NULL,
  `mata_pelajaran_id` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nilai_tugas` decimal(5,2) NOT NULL DEFAULT '0.00',
  `nilai_uts` decimal(5,2) NOT NULL DEFAULT '0.00',
  `nilai_uas` decimal(5,2) NOT NULL DEFAULT '0.00',
  `nilai_akhir` decimal(5,2) NOT NULL DEFAULT '0.00',
  `predikat` char(1) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'E',
  `status_kkm` enum('Tercapai','Belum Tercapai') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Belum Tercapai'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `nilai`
--

INSERT INTO `nilai` (`id`, `siswa_id`, `guru_id`, `kelas_id`, `mata_pelajaran_id`, `nilai_tugas`, `nilai_uts`, `nilai_uas`, `nilai_akhir`, `predikat`, `status_kkm`) VALUES
('N002-001', 'NIS-002', 'G001', 4, 'MBI002', 75.00, 90.00, 90.00, 85.50, 'B', 'Tercapai'),
('N002-002', 'NIS-002', 'G001', 4, 'MG3001', 90.00, 95.00, 75.00, 85.50, 'B', 'Tercapai'),
('N002-003', 'NIS-002', 'G001', 4, 'MT1001', 90.00, 60.00, 60.00, 69.00, 'D', 'Belum Tercapai');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pengaturan_nilai`
--

CREATE TABLE `pengaturan_nilai` (
  `id` int UNSIGNED NOT NULL,
  `bobot_tugas` decimal(5,2) NOT NULL DEFAULT '30.00',
  `bobot_uts` decimal(5,2) NOT NULL DEFAULT '30.00',
  `bobot_uas` decimal(5,2) NOT NULL DEFAULT '40.00',
  `kkm_default` decimal(5,2) NOT NULL DEFAULT '75.00',
  `min_predikat_a` decimal(5,2) NOT NULL DEFAULT '90.00',
  `min_predikat_b` decimal(5,2) NOT NULL DEFAULT '80.00',
  `min_predikat_c` decimal(5,2) NOT NULL DEFAULT '70.00',
  `min_predikat_d` decimal(5,2) NOT NULL DEFAULT '60.00',
  `diperbarui_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `pengaturan_nilai`
--

INSERT INTO `pengaturan_nilai` (`id`, `bobot_tugas`, `bobot_uts`, `bobot_uas`, `kkm_default`, `min_predikat_a`, `min_predikat_b`, `min_predikat_c`, `min_predikat_d`, `diperbarui_pada`) VALUES
(1, 30.00, 30.00, 40.00, 75.00, 90.00, 80.00, 70.00, 60.00, '2026-12-16 09:31:42');

-- --------------------------------------------------------

--
-- Struktur dari tabel `penugasan`
--

CREATE TABLE `penugasan` (
  `id` int NOT NULL,
  `guru_id` int NOT NULL,
  `mapel_id` int DEFAULT NULL,
  `mata_pelajaran` varchar(100) DEFAULT NULL,
  `kelas_id` int DEFAULT NULL,
  `tingkat` varchar(10) DEFAULT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `dibuat_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data untuk tabel `penugasan`
--

INSERT INTO `penugasan` (`id`, `guru_id`, `mapel_id`, `mata_pelajaran`, `kelas_id`, `tingkat`, `keterangan`, `dibuat_pada`) VALUES
(1, 2, 1, 'Matematika', 1, '1', 'lkwdfpweijf', '2026-12-20 05:17:44');

-- --------------------------------------------------------

--
-- Struktur dari tabel `penugasan_guru`
--

CREATE TABLE `penugasan_guru` (
  `id` int UNSIGNED NOT NULL,
  `guru_id` int UNSIGNED NOT NULL,
  `kelas_id` int UNSIGNED NOT NULL,
  `mata_pelajaran_id` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `tahun_ajaran_id` int UNSIGNED NOT NULL,
  `semester_id` int UNSIGNED NOT NULL,
  `dibuat_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `penugasan_wali_kelas`
--

CREATE TABLE `penugasan_wali_kelas` (
  `id` int UNSIGNED NOT NULL,
  `guru_id` int UNSIGNED NOT NULL,
  `kelas_id` int UNSIGNED NOT NULL,
  `tahun_ajaran_id` int UNSIGNED NOT NULL,
  `semester_id` int UNSIGNED NOT NULL,
  `dibuat_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `permintaan_reset_password`
--

CREATE TABLE `permintaan_reset_password` (
  `id` int UNSIGNED NOT NULL,
  `user_id` int UNSIGNED NOT NULL,
  `username` varchar(50) NOT NULL,
  `status_verifikasi` enum('menunggu','disetujui','ditolak','selesai') NOT NULL DEFAULT 'menunggu',
  `catatan_admin` varchar(255) DEFAULT NULL,
  `dibuat_pada` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `diperbarui_pada` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data untuk tabel `permintaan_reset_password`
--

INSERT INTO `permintaan_reset_password` (`id`, `user_id`, `username`, `status_verifikasi`, `catatan_admin`, `dibuat_pada`, `diperbarui_pada`) VALUES
(1, 19, '111234_1', 'selesai', NULL, '2026-12-23 09:23:35', '2026-12-23 09:24:49'),
(2, 38, 'G001', 'selesai', NULL, '2026-12-25 22:16:07', '2026-12-25 22:18:33');

-- --------------------------------------------------------

--
-- Struktur dari tabel `roles`
--

CREATE TABLE `roles` (
  `id` int UNSIGNED NOT NULL,
  `nama_role` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `keterangan` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dibuat_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `roles`
--

INSERT INTO `roles` (`id`, `nama_role`, `keterangan`, `dibuat_pada`) VALUES
(1, 'admin', 'Administrator sistem akademik', '2026-12-16 09:30:23'),
(2, 'guru', 'Guru mata pelajaran (dapat merangkap wali kelas sesuai penugasan)', '2026-12-16 09:30:23'),
(3, 'kepala_sekolah', 'Pemantau aktivitas akademik bersifat read-only', '2026-12-16 09:30:23'),
(4, 'wali_murid', 'Wali murid untuk memantau nilai dan hasil belajar anak', '2026-12-16 09:30:23');

-- --------------------------------------------------------

--
-- Struktur dari tabel `siswa`
--

CREATE TABLE `siswa` (
  `id` int UNSIGNED NOT NULL,
  `nis` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nisn` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama_siswa` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jenis_kelamin` enum('L','P') COLLATE utf8mb4_unicode_ci NOT NULL,
  `tanggal_lahir` date DEFAULT NULL,
  `alamat` text COLLATE utf8mb4_unicode_ci,
  `kelas_id` int UNSIGNED DEFAULT NULL,
  `status_aktif` tinyint(1) NOT NULL DEFAULT '1',
  `dibuat_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `siswa`
--

INSERT INTO `siswa` (`id`, `nis`, `nisn`, `nama_siswa`, `jenis_kelamin`, `tanggal_lahir`, `alamat`, `kelas_id`, `status_aktif`, `dibuat_pada`) VALUES
(8, 'NIS-001', '001234', 'dilaa', 'P', '2018-10-23', NULL, 7, 1, '2026-12-23 12:00:05'),
(9, 'NIS-003', '00112345', 'keonho', 'L', '2017-02-18', 'karawang kampung slatan', 18, 1, '2026-12-25 10:25:27'),
(10, 'NIS-002', '0098765', 'catrynaa', 'P', '2019-12-23', NULL, 4, 1, '2026-12-25 14:35:40');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int UNSIGNED NOT NULL,
  `username` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_lengkap` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status_aktif` tinyint(1) NOT NULL DEFAULT '1',
  `terakhir_login` datetime DEFAULT NULL,
  `dibuat_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `diperbarui_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `status_akun` enum('menunggu','aktif','ditolak') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'menunggu'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `nama_lengkap`, `email`, `status_aktif`, `terakhir_login`, `dibuat_pada`, `diperbarui_pada`, `status_akun`) VALUES
(1, 'admin', '$2y$12$m68RUfsE0eSGf0qhX6d.v.qpbelGkJ7jNdqJmJwkE5.cDERzpRrja', 'Admin Akademika', 'admin@akademika.local', 1, '2026-12-27 11:43:03', '2026-12-16 09:30:52', '2026-12-27 04:43:03', 'aktif'),
(57, 'kepala_sekolah', '$2y$12$xzJhMs2cghTyzih9a8O4gu/fUd5izaYcr/jMnqBsvyRjhrOKoj6vm', 'adill', NULL, 1, '2026-12-27 09:43:37', '2026-12-26 17:41:16', '2026-12-27 02:43:37', 'aktif'),
(59, 'G-001', '$2y$12$2f6PBnA36X.MEHOhixbEHO7d3TmkDk2Yaat5ShWOLVo0E2OQloWeK', 'ayy', NULL, 1, NULL, '2026-12-26 18:03:34', '2026-12-26 18:29:46', 'aktif'),
(62, 'G001', '$2y$12$iF4ESJfjFlZlM.ZHNHQWxeZGrFUMdwlwcuQwNxCnqhER3g2EE6pgG', 'ayy', NULL, 1, '2026-12-27 10:27:11', '2026-12-26 18:30:04', '2026-12-27 03:27:11', 'aktif'),
(63, 'WM1-001', '$2y$12$i03aLvtNA1qQXJQfuT7BzOzNQzvNqgzVFxNuOGcQ5qh2LP3AaSxm2', 'Adil Zulhidan', NULL, 1, '2026-12-27 09:37:13', '2026-12-26 18:31:57', '2026-12-27 02:37:13', 'aktif'),
(64, 'NIS-002', '$2y$12$2X1TbnjAt2b5Vtql98SO4eX3uwAc2rwHSuQS/ufPqllZog3P.75vm', 'Wali catrynaa', NULL, 1, NULL, '2026-12-26 18:42:55', '2026-12-26 18:42:55', 'aktif');

-- --------------------------------------------------------

--
-- Struktur dari tabel `user_roles`
--

CREATE TABLE `user_roles` (
  `id` int UNSIGNED NOT NULL,
  `user_id` int UNSIGNED NOT NULL,
  `role_id` int UNSIGNED NOT NULL,
  `dibuat_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `user_roles`
--

INSERT INTO `user_roles` (`id`, `user_id`, `role_id`, `dibuat_pada`) VALUES
(1, 1, 1, '2026-12-16 09:30:52'),
(30, 57, 3, '2026-12-26 17:41:16'),
(31, 59, 2, '2026-12-26 18:38:42'),
(32, 62, 2, '2026-12-26 18:38:42'),
(33, 63, 4, '2026-12-26 18:38:42');

-- --------------------------------------------------------

--
-- Struktur dari tabel `wali_murid`
--

CREATE TABLE `wali_murid` (
  `id` int UNSIGNED NOT NULL,
  `user_id` int UNSIGNED DEFAULT NULL,
  `kode_wali` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama_wali` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `hubungan` enum('Ayah','Ibu','Wali') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Wali',
  `no_hp` varchar(25) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `alamat` text COLLATE utf8mb4_unicode_ci,
  `dibuat_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `kelas_id` int DEFAULT NULL,
  `tingkat` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pekerjaan` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `wali_murid`
--

INSERT INTO `wali_murid` (`id`, `user_id`, `kode_wali`, `nama_wali`, `hubungan`, `no_hp`, `alamat`, `dibuat_pada`, `kelas_id`, `tingkat`, `pekerjaan`) VALUES
(15, 63, 'WM1-001', 'Adil Zulhidan', 'Wali', '082222222222', NULL, '2026-12-26 17:55:38', 6, NULL, NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `wali_murid_siswa`
--

CREATE TABLE `wali_murid_siswa` (
  `id` int UNSIGNED NOT NULL,
  `wali_murid_id` int UNSIGNED NOT NULL,
  `siswa_id` int UNSIGNED NOT NULL,
  `dibuat_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `wali_murid_siswa`
--

INSERT INTO `wali_murid_siswa` (`id`, `wali_murid_id`, `siswa_id`, `dibuat_pada`) VALUES
(17, 15, 10, '2026-12-26 18:18:39');

--
-- Indeks untuk tabel yang dibuang
--

--
-- Indeks untuk tabel `bobot_kkm`
--
ALTER TABLE `bobot_kkm`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `guru`
--
ALTER TABLE `guru`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_guru_nip` (`nip`),
  ADD UNIQUE KEY `uq_guru_user` (`user_id`);

--
-- Indeks untuk tabel `kelas`
--
ALTER TABLE `kelas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_kelas_kode` (`kode_kelas`);

--
-- Indeks untuk tabel `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_log_user` (`user_id`),
  ADD KEY `idx_log_waktu` (`waktu_aktivitas`);

--
-- Indeks untuk tabel `mata_pelajaran`
--
ALTER TABLE `mata_pelajaran`
  ADD PRIMARY KEY (`id_mapel`);

--
-- Indeks untuk tabel `nilai`
--
ALTER TABLE `nilai`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_nilai_unik` (`siswa_id`,`kelas_id`,`mata_pelajaran_id`),
  ADD KEY `idx_nilai_guru` (`guru_id`),
  ADD KEY `idx_nilai_kelas` (`kelas_id`),
  ADD KEY `idx_nilai_mapel` (`mata_pelajaran_id`);

--
-- Indeks untuk tabel `pengaturan_nilai`
--
ALTER TABLE `pengaturan_nilai`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `penugasan`
--
ALTER TABLE `penugasan`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `penugasan_guru`
--
ALTER TABLE `penugasan_guru`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_penugasan_guru` (`guru_id`,`kelas_id`,`mata_pelajaran_id`,`tahun_ajaran_id`,`semester_id`),
  ADD KEY `idx_pg_kelas` (`kelas_id`),
  ADD KEY `idx_pg_mapel` (`mata_pelajaran_id`),
  ADD KEY `idx_pg_ta` (`tahun_ajaran_id`),
  ADD KEY `idx_pg_semester` (`semester_id`);

--
-- Indeks untuk tabel `penugasan_wali_kelas`
--
ALTER TABLE `penugasan_wali_kelas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_wali_kelas_periode` (`kelas_id`,`tahun_ajaran_id`,`semester_id`),
  ADD KEY `idx_pwk_guru` (`guru_id`),
  ADD KEY `idx_pwk_ta` (`tahun_ajaran_id`),
  ADD KEY `idx_pwk_semester` (`semester_id`);

--
-- Indeks untuk tabel `permintaan_reset_password`
--
ALTER TABLE `permintaan_reset_password`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_status` (`user_id`,`status_verifikasi`),
  ADD KEY `idx_username_status` (`username`,`status_verifikasi`);

--
-- Indeks untuk tabel `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_roles_nama_role` (`nama_role`);

--
-- Indeks untuk tabel `siswa`
--
ALTER TABLE `siswa`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_siswa_nis` (`nis`),
  ADD KEY `idx_siswa_kelas` (`kelas_id`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_users_username` (`username`);

--
-- Indeks untuk tabel `user_roles`
--
ALTER TABLE `user_roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_user_roles` (`user_id`,`role_id`),
  ADD KEY `idx_user_roles_role` (`role_id`);

--
-- Indeks untuk tabel `wali_murid`
--
ALTER TABLE `wali_murid`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_wali_murid_user` (`user_id`);

--
-- Indeks untuk tabel `wali_murid_siswa`
--
ALTER TABLE `wali_murid_siswa`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_wali_siswa` (`wali_murid_id`,`siswa_id`),
  ADD KEY `idx_wms_siswa` (`siswa_id`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `bobot_kkm`
--
ALTER TABLE `bobot_kkm`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `guru`
--
ALTER TABLE `guru`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT untuk tabel `kelas`
--
ALTER TABLE `kelas`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT untuk tabel `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=256;

--
-- AUTO_INCREMENT untuk tabel `pengaturan_nilai`
--
ALTER TABLE `pengaturan_nilai`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `penugasan`
--
ALTER TABLE `penugasan`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `penugasan_guru`
--
ALTER TABLE `penugasan_guru`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `penugasan_wali_kelas`
--
ALTER TABLE `penugasan_wali_kelas`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `permintaan_reset_password`
--
ALTER TABLE `permintaan_reset_password`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `siswa`
--
ALTER TABLE `siswa`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=65;

--
-- AUTO_INCREMENT untuk tabel `user_roles`
--
ALTER TABLE `user_roles`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT untuk tabel `wali_murid`
--
ALTER TABLE `wali_murid`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT untuk tabel `wali_murid_siswa`
--
ALTER TABLE `wali_murid_siswa`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `guru`
--
ALTER TABLE `guru`
  ADD CONSTRAINT `fk_guru_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  ADD CONSTRAINT `fk_log_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `nilai`
--
ALTER TABLE `nilai`
  ADD CONSTRAINT `fk_nilai_kelas` FOREIGN KEY (`kelas_id`) REFERENCES `kelas` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `penugasan_guru`
--
ALTER TABLE `penugasan_guru`
  ADD CONSTRAINT `fk_pg_guru` FOREIGN KEY (`guru_id`) REFERENCES `guru` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pg_kelas` FOREIGN KEY (`kelas_id`) REFERENCES `kelas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `penugasan_wali_kelas`
--
ALTER TABLE `penugasan_wali_kelas`
  ADD CONSTRAINT `fk_pwk_guru` FOREIGN KEY (`guru_id`) REFERENCES `guru` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pwk_kelas` FOREIGN KEY (`kelas_id`) REFERENCES `kelas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `siswa`
--
ALTER TABLE `siswa`
  ADD CONSTRAINT `fk_siswa_kelas` FOREIGN KEY (`kelas_id`) REFERENCES `kelas` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `user_roles`
--
ALTER TABLE `user_roles`
  ADD CONSTRAINT `fk_user_roles_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_user_roles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `wali_murid`
--
ALTER TABLE `wali_murid`
  ADD CONSTRAINT `fk_wali_murid_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `wali_murid_siswa`
--
ALTER TABLE `wali_murid_siswa`
  ADD CONSTRAINT `fk_wms_siswa` FOREIGN KEY (`siswa_id`) REFERENCES `siswa` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_wms_wali` FOREIGN KEY (`wali_murid_id`) REFERENCES `wali_murid` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
