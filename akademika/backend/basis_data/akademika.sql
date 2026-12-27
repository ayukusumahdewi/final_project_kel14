SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

CREATE DATABASE IF NOT EXISTS `db_akademika`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `db_akademika`;

CREATE TABLE `bobot_kkm` (
  `id` int NOT NULL,
  `bobot_tugas` int NOT NULL DEFAULT '20',
  `bobot_uh` int NOT NULL DEFAULT '20',
  `bobot_uts` int NOT NULL DEFAULT '30',
  `bobot_uas` int NOT NULL DEFAULT '30',
  `kkm` int NOT NULL DEFAULT '75',
  `diperbarui_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO `bobot_kkm` (`id`, `bobot_tugas`, `bobot_uh`, `bobot_uts`, `bobot_uas`, `kkm`, `diperbarui_pada`) VALUES
(1, 20, 20, 30, 30, 70, '2026-12-23 14:43:35');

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

INSERT INTO `guru` (`id`, `user_id`, `nip`, `nama_guru`, `kelas_id`, `mata_pelajaran`, `jenis_kelamin`, `no_hp`, `alamat`, `status_aktif`, `dibuat_pada`) VALUES
(14, 62, 'G001', 'ayy', 4, 'bahasa indonesia', 'P', '', '', 1, '2026-12-26 17:44:17');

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

CREATE TABLE `mata_pelajaran` (
  `id_mapel` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_mapel` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `deskripsi` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dibuat_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `tingkat` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `guru_id` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `mata_pelajaran` (`id_mapel`, `nama_mapel`, `deskripsi`, `dibuat_pada`, `tingkat`, `guru_id`) VALUES
('MBI002', 'bahasa indonesia', 'fase A', '2026-12-25 10:30:40', '2', NULL),
('MG3001', 'Inggris', NULL, '2026-12-25 15:46:46', '3', 10),
('MT1001', 'Matematika', NULL, '2026-12-23 14:43:06', '1', NULL);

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

INSERT INTO `nilai` (`id`, `siswa_id`, `guru_id`, `kelas_id`, `mata_pelajaran_id`, `nilai_tugas`, `nilai_uts`, `nilai_uas`, `nilai_akhir`, `predikat`, `status_kkm`) VALUES
('N002-001', 'NIS-002', 'G001', 4, 'MBI002', 75.00, 90.00, 90.00, 85.50, 'B', 'Tercapai'),
('N002-002', 'NIS-002', 'G001', 4, 'MG3001', 90.00, 95.00, 75.00, 85.50, 'B', 'Tercapai'),
('N002-003', 'NIS-002', 'G001', 4, 'MT1001', 90.00, 60.00, 60.00, 69.00, 'D', 'Belum Tercapai');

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

INSERT INTO `pengaturan_nilai` (`id`, `bobot_tugas`, `bobot_uts`, `bobot_uas`, `kkm_default`, `min_predikat_a`, `min_predikat_b`, `min_predikat_c`, `min_predikat_d`, `diperbarui_pada`) VALUES
(1, 30.00, 30.00, 40.00, 75.00, 90.00, 80.00, 70.00, 60.00, '2026-12-16 09:31:42');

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

INSERT INTO `penugasan` (`id`, `guru_id`, `mapel_id`, `mata_pelajaran`, `kelas_id`, `tingkat`, `keterangan`, `dibuat_pada`) VALUES
(1, 2, 1, 'Matematika', 1, '1', 'lkwdfpweijf', '2026-12-20 05:17:44');

CREATE TABLE `penugasan_guru` (
  `id` int UNSIGNED NOT NULL,
  `guru_id` int UNSIGNED NOT NULL,
  `kelas_id` int UNSIGNED NOT NULL,
  `mata_pelajaran_id` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `tahun_ajaran_id` int UNSIGNED NOT NULL,
  `semester_id` int UNSIGNED NOT NULL,
  `dibuat_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `penugasan_wali_kelas` (
  `id` int UNSIGNED NOT NULL,
  `guru_id` int UNSIGNED NOT NULL,
  `kelas_id` int UNSIGNED NOT NULL,
  `tahun_ajaran_id` int UNSIGNED NOT NULL,
  `semester_id` int UNSIGNED NOT NULL,
  `dibuat_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `permintaan_reset_password` (
  `id` int UNSIGNED NOT NULL,
  `user_id` int UNSIGNED NOT NULL,
  `username` varchar(50) NOT NULL,
  `status_verifikasi` enum('menunggu','disetujui','ditolak','selesai') NOT NULL DEFAULT 'menunggu',
  `catatan_admin` varchar(255) DEFAULT NULL,
  `dibuat_pada` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `diperbarui_pada` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO `permintaan_reset_password` (`id`, `user_id`, `username`, `status_verifikasi`, `catatan_admin`, `dibuat_pada`, `diperbarui_pada`) VALUES
(1, 19, '111234_1', 'selesai', NULL, '2026-12-23 09:23:35', '2026-12-23 09:24:49'),
(2, 38, 'G001', 'selesai', NULL, '2026-12-25 22:16:07', '2026-12-25 22:18:33');

CREATE TABLE `roles` (
  `id` int UNSIGNED NOT NULL,
  `nama_role` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `keterangan` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dibuat_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `roles` (`id`, `nama_role`, `keterangan`, `dibuat_pada`) VALUES
(1, 'admin', 'Administrator sistem akademik', '2026-12-16 09:30:23'),
(2, 'guru', 'Guru mata pelajaran (dapat merangkap wali kelas sesuai penugasan)', '2026-12-16 09:30:23'),
(3, 'kepala_sekolah', 'Pemantau aktivitas akademik bersifat read-only', '2026-12-16 09:30:23'),
(4, 'wali_murid', 'Wali murid untuk memantau nilai dan hasil belajar anak', '2026-12-16 09:30:23');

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

INSERT INTO `siswa` (`id`, `nis`, `nisn`, `nama_siswa`, `jenis_kelamin`, `tanggal_lahir`, `alamat`, `kelas_id`, `status_aktif`, `dibuat_pada`) VALUES
(8, 'NIS-001', '001234', 'dilaa', 'P', '2018-10-23', NULL, 7, 1, '2026-12-23 12:00:05'),
(9, 'NIS-003', '00112345', 'keonho', 'L', '2017-02-18', 'karawang kampung slatan', 18, 1, '2026-12-25 10:25:27'),
(10, 'NIS-002', '0098765', 'catrynaa', 'P', '2019-12-23', NULL, 4, 1, '2026-12-25 14:35:40');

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

INSERT INTO `users` (`id`, `username`, `password`, `nama_lengkap`, `email`, `status_aktif`, `terakhir_login`, `dibuat_pada`, `diperbarui_pada`, `status_akun`) VALUES
(1, 'admin', '$2y$12$m68RUfsE0eSGf0qhX6d.v.qpbelGkJ7jNdqJmJwkE5.cDERzpRrja', 'Admin Akademika', 'admin@akademika.local', 1, '2026-12-27 10:53:20', '2026-12-16 09:30:52', '2026-12-27 03:53:39', 'aktif'),
(57, 'kepala_sekolah', '$2y$12$xzJhMs2cghTyzih9a8O4gu/fUd5izaYcr/jMnqBsvyRjhrOKoj6vm', 'adill', NULL, 1, '2026-12-27 09:43:37', '2026-12-26 17:41:16', '2026-12-27 02:43:37', 'aktif'),
(59, 'G-001', '$2y$12$2f6PBnA36X.MEHOhixbEHO7d3TmkDk2Yaat5ShWOLVo0E2OQloWeK', 'ayy', NULL, 1, NULL, '2026-12-26 18:03:34', '2026-12-26 18:29:46', 'aktif'),
(62, 'G001', '$2y$12$iF4ESJfjFlZlM.ZHNHQWxeZGrFUMdwlwcuQwNxCnqhER3g2EE6pgG', 'ayy', NULL, 1, '2026-12-27 10:27:11', '2026-12-26 18:30:04', '2026-12-27 03:27:11', 'aktif'),
(63, 'WM1-001', '$2y$12$i03aLvtNA1qQXJQfuT7BzOzNQzvNqgzVFxNuOGcQ5qh2LP3AaSxm2', 'Adil Zulhidan', NULL, 1, '2026-12-27 09:37:13', '2026-12-26 18:31:57', '2026-12-27 02:37:13', 'aktif'),
(64, 'NIS-002', '$2y$12$2X1TbnjAt2b5Vtql98SO4eX3uwAc2rwHSuQS/ufPqllZog3P.75vm', 'Wali catrynaa', NULL, 1, NULL, '2026-12-26 18:42:55', '2026-12-26 18:42:55', 'aktif');

CREATE TABLE `user_roles` (
  `id` int UNSIGNED NOT NULL,
  `user_id` int UNSIGNED NOT NULL,
  `role_id` int UNSIGNED NOT NULL,
  `dibuat_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `user_roles` (`id`, `user_id`, `role_id`, `dibuat_pada`) VALUES
(1, 1, 1, '2026-12-16 09:30:52'),
(30, 57, 3, '2026-12-26 17:41:16'),
(31, 59, 2, '2026-12-26 18:38:42'),
(32, 62, 2, '2026-12-26 18:38:42'),
(33, 63, 4, '2026-12-26 18:38:42');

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

INSERT INTO `wali_murid` (`id`, `user_id`, `kode_wali`, `nama_wali`, `hubungan`, `no_hp`, `alamat`, `dibuat_pada`, `kelas_id`, `tingkat`, `pekerjaan`) VALUES
(15, 63, 'WM1-001', 'Adil Zulhidan', 'Wali', '082222222222', NULL, '2026-12-26 17:55:38', 6, NULL, NULL);

CREATE TABLE `wali_murid_siswa` (
  `id` int UNSIGNED NOT NULL,
  `wali_murid_id` int UNSIGNED NOT NULL,
  `siswa_id` int UNSIGNED NOT NULL,
  `dibuat_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `wali_murid_siswa` (`id`, `wali_murid_id`, `siswa_id`, `dibuat_pada`) VALUES
(17, 15, 10, '2026-12-26 18:18:39');

ALTER TABLE `bobot_kkm`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `guru`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_guru_nip` (`nip`),
  ADD UNIQUE KEY `uq_guru_user` (`user_id`);

ALTER TABLE `kelas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_kelas_kode` (`kode_kelas`);

ALTER TABLE `log_aktivitas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_log_user` (`user_id`),
  ADD KEY `idx_log_waktu` (`waktu_aktivitas`);

ALTER TABLE `mata_pelajaran`
  ADD PRIMARY KEY (`id_mapel`);

ALTER TABLE `nilai`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_nilai_unik` (`siswa_id`,`kelas_id`,`mata_pelajaran_id`),
  ADD KEY `idx_nilai_guru` (`guru_id`),
  ADD KEY `idx_nilai_kelas` (`kelas_id`),
  ADD KEY `idx_nilai_mapel` (`mata_pelajaran_id`);

ALTER TABLE `pengaturan_nilai`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `penugasan`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `penugasan_guru`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_penugasan_guru` (`guru_id`,`kelas_id`,`mata_pelajaran_id`,`tahun_ajaran_id`,`semester_id`),
  ADD KEY `idx_pg_kelas` (`kelas_id`),
  ADD KEY `idx_pg_mapel` (`mata_pelajaran_id`),
  ADD KEY `idx_pg_ta` (`tahun_ajaran_id`),
  ADD KEY `idx_pg_semester` (`semester_id`);

ALTER TABLE `penugasan_wali_kelas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_wali_kelas_periode` (`kelas_id`,`tahun_ajaran_id`,`semester_id`),
  ADD KEY `idx_pwk_guru` (`guru_id`),
  ADD KEY `idx_pwk_ta` (`tahun_ajaran_id`),
  ADD KEY `idx_pwk_semester` (`semester_id`);

ALTER TABLE `permintaan_reset_password`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_status` (`user_id`,`status_verifikasi`),
  ADD KEY `idx_username_status` (`username`,`status_verifikasi`);

ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_roles_nama_role` (`nama_role`);

ALTER TABLE `siswa`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_siswa_nis` (`nis`),
  ADD KEY `idx_siswa_kelas` (`kelas_id`);

ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_users_username` (`username`);

ALTER TABLE `user_roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_user_roles` (`user_id`,`role_id`),
  ADD KEY `idx_user_roles_role` (`role_id`);

ALTER TABLE `wali_murid`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_wali_murid_user` (`user_id`);

ALTER TABLE `wali_murid_siswa`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_wali_siswa` (`wali_murid_id`,`siswa_id`),
  ADD KEY `idx_wms_siswa` (`siswa_id`);

ALTER TABLE `bobot_kkm`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

ALTER TABLE `guru`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

ALTER TABLE `kelas`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

ALTER TABLE `log_aktivitas`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=255;

ALTER TABLE `pengaturan_nilai`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

ALTER TABLE `penugasan`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

ALTER TABLE `penugasan_guru`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

ALTER TABLE `penugasan_wali_kelas`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

ALTER TABLE `permintaan_reset_password`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

ALTER TABLE `roles`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

ALTER TABLE `siswa`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

ALTER TABLE `users`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=65;

ALTER TABLE `user_roles`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

ALTER TABLE `wali_murid`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

ALTER TABLE `wali_murid_siswa`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

ALTER TABLE `guru`
  ADD CONSTRAINT `fk_guru_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `log_aktivitas`
  ADD CONSTRAINT `fk_log_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

ALTER TABLE `nilai`
  ADD CONSTRAINT `fk_nilai_kelas` FOREIGN KEY (`kelas_id`) REFERENCES `kelas` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `penugasan_guru`
  ADD CONSTRAINT `fk_pg_guru` FOREIGN KEY (`guru_id`) REFERENCES `guru` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pg_kelas` FOREIGN KEY (`kelas_id`) REFERENCES `kelas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `penugasan_wali_kelas`
  ADD CONSTRAINT `fk_pwk_guru` FOREIGN KEY (`guru_id`) REFERENCES `guru` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pwk_kelas` FOREIGN KEY (`kelas_id`) REFERENCES `kelas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `siswa`
  ADD CONSTRAINT `fk_siswa_kelas` FOREIGN KEY (`kelas_id`) REFERENCES `kelas` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

ALTER TABLE `user_roles`
  ADD CONSTRAINT `fk_user_roles_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_user_roles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `wali_murid`
  ADD CONSTRAINT `fk_wali_murid_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `wali_murid_siswa`
  ADD CONSTRAINT `fk_wms_siswa` FOREIGN KEY (`siswa_id`) REFERENCES `siswa` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_wms_wali` FOREIGN KEY (`wali_murid_id`) REFERENCES `wali_murid` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

