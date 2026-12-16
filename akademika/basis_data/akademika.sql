-- Database: akademika
-- Sistem Informasi Pengelolaan Nilai Akademik Siswa Berbasis Web

CREATE DATABASE IF NOT EXISTS `akademika`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `akademika`;

-- 1. Tabel roles
CREATE TABLE `roles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_role` VARCHAR(50) NOT NULL,
  `keterangan` VARCHAR(150) DEFAULT NULL,
  `dibuat_pada` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_roles_nama_role` (`nama_role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel users
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(60) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `nama_lengkap` VARCHAR(120) NOT NULL,
  `email` VARCHAR(120) DEFAULT NULL,
  `status_aktif` TINYINT(1) NOT NULL DEFAULT 1,
  `terakhir_login` DATETIME DEFAULT NULL,
  `dibuat_pada` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `diperbarui_pada` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabel user_roles (relasi many-to-many users dan roles)
CREATE TABLE `user_roles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `role_id` INT UNSIGNED NOT NULL,
  `dibuat_pada` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_roles` (`user_id`, `role_id`),
  KEY `idx_user_roles_role` (`role_id`),
  CONSTRAINT `fk_user_roles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_user_roles_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabel kelas
CREATE TABLE `kelas` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_kelas` VARCHAR(20) NOT NULL,
  `nama_kelas` VARCHAR(60) NOT NULL,
  `tingkat` VARCHAR(20) NOT NULL,
  `keterangan` VARCHAR(150) DEFAULT NULL,
  `dibuat_pada` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_kelas_kode` (`kode_kelas`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabel guru
CREATE TABLE `guru` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `nip` VARCHAR(30) NOT NULL,
  `nama_guru` VARCHAR(120) NOT NULL,
  `jenis_kelamin` ENUM('L', 'P') NOT NULL,
  `no_hp` VARCHAR(25) DEFAULT NULL,
  `alamat` TEXT DEFAULT NULL,
  `status_aktif` TINYINT(1) NOT NULL DEFAULT 1,
  `dibuat_pada` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_guru_nip` (`nip`),
  UNIQUE KEY `uq_guru_user` (`user_id`),
  CONSTRAINT `fk_guru_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Tabel siswa
CREATE TABLE `siswa` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nis` VARCHAR(30) NOT NULL,
  `nisn` VARCHAR(30) DEFAULT NULL,
  `nama_siswa` VARCHAR(120) NOT NULL,
  `jenis_kelamin` ENUM('L', 'P') NOT NULL,
  `tanggal_lahir` DATE DEFAULT NULL,
  `alamat` TEXT DEFAULT NULL,
  `kelas_id` INT UNSIGNED DEFAULT NULL,
  `status_aktif` TINYINT(1) NOT NULL DEFAULT 1,
  `dibuat_pada` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_siswa_nis` (`nis`),
  KEY `idx_siswa_kelas` (`kelas_id`),
  CONSTRAINT `fk_siswa_kelas` FOREIGN KEY (`kelas_id`) REFERENCES `kelas` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Tabel wali_murid
CREATE TABLE `wali_murid` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `nama_wali` VARCHAR(120) NOT NULL,
  `hubungan` ENUM('Ayah', 'Ibu', 'Wali') NOT NULL DEFAULT 'Wali',
  `no_hp` VARCHAR(25) DEFAULT NULL,
  `alamat` TEXT DEFAULT NULL,
  `dibuat_pada` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_wali_murid_user` (`user_id`),
  CONSTRAINT `fk_wali_murid_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Tabel wali_murid_siswa (menghubungkan wali murid dengan satu atau lebih siswa)
CREATE TABLE `wali_murid_siswa` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `wali_murid_id` INT UNSIGNED NOT NULL,
  `siswa_id` INT UNSIGNED NOT NULL,
  `dibuat_pada` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_wali_siswa` (`wali_murid_id`, `siswa_id`),
  KEY `idx_wms_siswa` (`siswa_id`),
  CONSTRAINT `fk_wms_wali` FOREIGN KEY (`wali_murid_id`) REFERENCES `wali_murid` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_wms_siswa` FOREIGN KEY (`siswa_id`) REFERENCES `siswa` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Tabel mata_pelajaran
CREATE TABLE `mata_pelajaran` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_mapel` VARCHAR(20) NOT NULL,
  `nama_mapel` VARCHAR(100) NOT NULL,
  `deskripsi` VARCHAR(200) DEFAULT NULL,
  `dibuat_pada` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_mapel_kode` (`kode_mapel`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Tabel tahun_ajaran
CREATE TABLE `tahun_ajaran` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tahun` VARCHAR(20) NOT NULL,
  `status_aktif` TINYINT(1) NOT NULL DEFAULT 0,
  `dibuat_pada` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tahun_ajaran` (`tahun`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Tabel semester
CREATE TABLE `semester` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tahun_ajaran_id` INT UNSIGNED NOT NULL,
  `nama_semester` ENUM('Ganjil', 'Genap') NOT NULL,
  `status_aktif` TINYINT(1) NOT NULL DEFAULT 0,
  `dibuat_pada` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_semester_ta` (`tahun_ajaran_id`, `nama_semester`),
  CONSTRAINT `fk_semester_ta` FOREIGN KEY (`tahun_ajaran_id`) REFERENCES `tahun_ajaran` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Tabel penugasan_guru (guru mengajar mapel tertentu di kelas tertentu)
CREATE TABLE `penugasan_guru` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `guru_id` INT UNSIGNED NOT NULL,
  `kelas_id` INT UNSIGNED NOT NULL,
  `mata_pelajaran_id` INT UNSIGNED NOT NULL,
  `tahun_ajaran_id` INT UNSIGNED NOT NULL,
  `semester_id` INT UNSIGNED NOT NULL,
  `dibuat_pada` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_penugasan_guru` (`guru_id`, `kelas_id`, `mata_pelajaran_id`, `tahun_ajaran_id`, `semester_id`),
  KEY `idx_pg_kelas` (`kelas_id`),
  KEY `idx_pg_mapel` (`mata_pelajaran_id`),
  KEY `idx_pg_ta` (`tahun_ajaran_id`),
  KEY `idx_pg_semester` (`semester_id`),
  CONSTRAINT `fk_pg_guru` FOREIGN KEY (`guru_id`) REFERENCES `guru` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_pg_kelas` FOREIGN KEY (`kelas_id`) REFERENCES `kelas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_pg_mapel` FOREIGN KEY (`mata_pelajaran_id`) REFERENCES `mata_pelajaran` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_pg_ta` FOREIGN KEY (`tahun_ajaran_id`) REFERENCES `tahun_ajaran` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_pg_semester` FOREIGN KEY (`semester_id`) REFERENCES `semester` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. Tabel penugasan_wali_kelas (bagian dari peran guru, dikelola admin)
CREATE TABLE `penugasan_wali_kelas` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `guru_id` INT UNSIGNED NOT NULL,
  `kelas_id` INT UNSIGNED NOT NULL,
  `tahun_ajaran_id` INT UNSIGNED NOT NULL,
  `semester_id` INT UNSIGNED NOT NULL,
  `dibuat_pada` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_wali_kelas_periode` (`kelas_id`, `tahun_ajaran_id`, `semester_id`),
  KEY `idx_pwk_guru` (`guru_id`),
  KEY `idx_pwk_ta` (`tahun_ajaran_id`),
  KEY `idx_pwk_semester` (`semester_id`),
  CONSTRAINT `fk_pwk_guru` FOREIGN KEY (`guru_id`) REFERENCES `guru` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_pwk_kelas` FOREIGN KEY (`kelas_id`) REFERENCES `kelas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_pwk_ta` FOREIGN KEY (`tahun_ajaran_id`) REFERENCES `tahun_ajaran` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_pwk_semester` FOREIGN KEY (`semester_id`) REFERENCES `semester` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. Tabel pengaturan_nilai (bobot, KKM, rentang predikat)
CREATE TABLE `pengaturan_nilai` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `bobot_tugas` DECIMAL(5,2) NOT NULL DEFAULT 30.00,
  `bobot_uts` DECIMAL(5,2) NOT NULL DEFAULT 30.00,
  `bobot_uas` DECIMAL(5,2) NOT NULL DEFAULT 40.00,
  `kkm_default` DECIMAL(5,2) NOT NULL DEFAULT 75.00,
  `min_predikat_a` DECIMAL(5,2) NOT NULL DEFAULT 90.00,
  `min_predikat_b` DECIMAL(5,2) NOT NULL DEFAULT 80.00,
  `min_predikat_c` DECIMAL(5,2) NOT NULL DEFAULT 70.00,
  `min_predikat_d` DECIMAL(5,2) NOT NULL DEFAULT 60.00,
  `diperbarui_pada` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. Tabel nilai
CREATE TABLE `nilai` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `siswa_id` INT UNSIGNED NOT NULL,
  `guru_id` INT UNSIGNED NOT NULL,
  `kelas_id` INT UNSIGNED NOT NULL,
  `mata_pelajaran_id` INT UNSIGNED NOT NULL,
  `tahun_ajaran_id` INT UNSIGNED NOT NULL,
  `semester_id` INT UNSIGNED NOT NULL,
  `nilai_tugas` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `nilai_uts` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `nilai_uas` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `nilai_akhir` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `predikat` CHAR(1) NOT NULL DEFAULT 'E',
  `status_kkm` ENUM('Tercapai', 'Belum Tercapai') NOT NULL DEFAULT 'Belum Tercapai',
  `dibuat_pada` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `diperbarui_pada` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_nilai_unik` (`siswa_id`, `kelas_id`, `mata_pelajaran_id`, `tahun_ajaran_id`, `semester_id`),
  KEY `idx_nilai_guru` (`guru_id`),
  KEY `idx_nilai_kelas` (`kelas_id`),
  KEY `idx_nilai_mapel` (`mata_pelajaran_id`),
  KEY `idx_nilai_ta` (`tahun_ajaran_id`),
  KEY `idx_nilai_semester` (`semester_id`),
  CONSTRAINT `fk_nilai_siswa` FOREIGN KEY (`siswa_id`) REFERENCES `siswa` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_nilai_guru` FOREIGN KEY (`guru_id`) REFERENCES `guru` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_nilai_kelas` FOREIGN KEY (`kelas_id`) REFERENCES `kelas` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_nilai_mapel` FOREIGN KEY (`mata_pelajaran_id`) REFERENCES `mata_pelajaran` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_nilai_ta` FOREIGN KEY (`tahun_ajaran_id`) REFERENCES `tahun_ajaran` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_nilai_semester` FOREIGN KEY (`semester_id`) REFERENCES `semester` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 16. Tabel log_aktivitas
CREATE TABLE `log_aktivitas` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `nama_pengguna` VARCHAR(120) NOT NULL,
  `role_aktif` VARCHAR(50) NOT NULL,
  `jenis_aktivitas` VARCHAR(50) NOT NULL,
  `deskripsi` TEXT NOT NULL,
  `data_terkait` VARCHAR(150) DEFAULT NULL,
  `waktu_aktivitas` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_log_user` (`user_id`),
  KEY `idx_log_waktu` (`waktu_aktivitas`),
  CONSTRAINT `fk_log_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================================
-- DATA AWAL (SEED DATA)
-- ==========================================================

INSERT INTO `roles` (`nama_role`, `keterangan`) VALUES
('admin', 'Administrator sistem akademik'),
('guru', 'Guru mata pelajaran (dapat merangkap wali kelas sesuai penugasan)'),
('kepala_sekolah', 'Pemantau aktivitas akademik bersifat read-only'),
('wali_murid', 'Wali murid untuk memantau nilai dan hasil belajar anak');

-- Akun awal Admin:
-- Username: admin
-- Password: Password123!
INSERT INTO `users` (`username`, `password`, `nama_lengkap`, `email`, `status_aktif`) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator AKADEMIKA', 'admin@akademika.local', 1);
-- Catatan: ganti password setelah login pertama atau generate hash baru dengan password_hash() di PHP.

INSERT INTO `user_roles` (`user_id`, `role_id`)
SELECT u.id, r.id
FROM `users` u
JOIN `roles` r ON r.nama_role = 'admin'
WHERE u.username = 'admin';

INSERT INTO `tahun_ajaran` (`tahun`, `status_aktif`) VALUES
('2026/2027', 1);

INSERT INTO `semester` (`tahun_ajaran_id`, `nama_semester`, `status_aktif`)
SELECT id, 'Ganjil', 1 FROM `tahun_ajaran` WHERE `tahun` = '2026/2027';

INSERT INTO `pengaturan_nilai` (
  `bobot_tugas`, `bobot_uts`, `bobot_uas`, `kkm_default`,
  `min_predikat_a`, `min_predikat_b`, `min_predikat_c`, `min_predikat_d`
) VALUES (30.00, 30.00, 40.00, 75.00, 90.00, 80.00, 70.00, 60.00);