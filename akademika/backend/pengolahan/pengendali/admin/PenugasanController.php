<?php

declare(strict_types=1);

require_once __DIR__ . '/../../bantuan/token_keamanan.php';
require_once __DIR__ . '/../../bantuan/validasi.php';
require_once __DIR__ . '/../../bantuan/functions.php';
require_once __DIR__ . '/../../konfigurasi/Database.php';
require_once __DIR__ . '/../../kelas/Admin.php';
require_once __DIR__ . '/../../kelas/LogAktivitas.php';
require_once __DIR__ . '/../../perantara/PerantaraPeran.php';

PerantaraPeran::wajibRole(['admin'], '../../../../index.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectKe('../../../../index.php?halaman=penugasan');
}

$token = $_POST['token_keamanan_form'] ?? null;
if (!validasiTokenKeamanan(is_string($token) ? $token : null)) {
    setFlashPesan('danger', 'Token keamanan form tidak valid. Silakan coba lagi.');
    redirectKe('../../../../index.php?halaman=penugasan');
}

$aksi = bersihkanTeks($_POST['aksi'] ?? '');
$db = new Database();
$pdo = $db->getKoneksi();
$adminModel = new Admin($pdo);
$logModel = new LogAktivitas($pdo);

$periodeAktif = $adminModel->ambilPeriodeAktif();
$taId = (int) ($periodeAktif['tahun_ajaran']['id'] ?? 0);
$semId = (int) ($periodeAktif['semester']['id'] ?? 0);

$userId       = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
$namaPengguna = (string) ($_SESSION['nama_lengkap'] ?? 'Admin');
$roleAktif    = PerantaraPeran::roleAktif();

try {
    if ($taId <= 0 || $semId <= 0) {
        throw new RuntimeException('Tahun ajaran dan semester aktif belum tersedia.');
    }

    if ($aksi === 'tambah_mengajar') {
        $guruId  = (int) ($_POST['guru_id'] ?? 0);
        $kelasId = (int) ($_POST['kelas_id'] ?? 0);
        $mapelId = (int) ($_POST['mata_pelajaran_id'] ?? 0);

        if ($guruId <= 0 || $kelasId <= 0 || $mapelId <= 0) {
            throw new InvalidArgumentException('Pilih guru, kelas, dan mata pelajaran.');
        }

        $sql = 'INSERT INTO penugasan_guru (guru_id, kelas_id, mata_pelajaran_id, tahun_ajaran_id, semester_id)
                VALUES (:guru_id, :kelas_id, :mapel_id, :ta_id, :sem_id)
                ON DUPLICATE KEY UPDATE guru_id = VALUES(guru_id)';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':guru_id'  => $guruId,
            ':kelas_id' => $kelasId,
            ':mapel_id' => $mapelId,
            ':ta_id'    => $taId,
            ':sem_id'   => $semId,
        ]);

        $logModel->catat(
            $userId,
            $namaPengguna,
            $roleAktif,
            'TUGASKAN_GURU_MAPEL',
            'Menugaskan guru ID #' . $guruId . ' pada kelas ID #' . $kelasId . ' dan mapel ID #' . $mapelId,
            'guru_id:' . $guruId . ';kelas_id:' . $kelasId
        );

        setFlashPesan('success', 'Penugasan mengajar guru berhasil disimpan.');
    } elseif ($aksi === 'hapus_mengajar') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('ID penugasan mengajar tidak valid.');
        }

        $pdo->prepare('DELETE FROM penugasan_guru WHERE id = :id')->execute([':id' => $id]);

        $logModel->catat(
            $userId,
            $namaPengguna,
            $roleAktif,
            'HAPUS_TUGAS_GURU',
            'Menghapus penugasan mengajar ID #' . $id,
            'penugasan_guru_id:' . $id
        );

        setFlashPesan('success', 'Penugasan mengajar berhasil dihapus.');
    } elseif ($aksi === 'tetapkan_wali_kelas') {
        $guruId  = (int) ($_POST['guru_id'] ?? 0);
        $kelasId = (int) ($_POST['kelas_id'] ?? 0);

        if ($guruId <= 0 || $kelasId <= 0) {
            throw new InvalidArgumentException('Pilih guru dan kelas untuk penugasan wali kelas.');
        }

        $sql = 'INSERT INTO penugasan_wali_kelas (guru_id, kelas_id, tahun_ajaran_id, semester_id)
                VALUES (:guru_id, :kelas_id, :ta_id, :sem_id)
                ON DUPLICATE KEY UPDATE guru_id = VALUES(guru_id)';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':guru_id'  => $guruId,
            ':kelas_id' => $kelasId,
            ':ta_id'    => $taId,
            ':sem_id'   => $semId,
        ]);

        $logModel->catat(
            $userId,
            $namaPengguna,
            $roleAktif,
            'TETAPKAN_WALI_KELAS',
            'Menetapkan guru ID #' . $guruId . ' sebagai wali kelas ID #' . $kelasId,
            'guru_id:' . $guruId . ';kelas_id:' . $kelasId
        );

        setFlashPesan('success', 'Penugasan wali kelas berhasil ditetapkan.');
    } elseif ($aksi === 'hapus_wali_kelas') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('ID penugasan wali kelas tidak valid.');
        }

        $pdo->prepare('DELETE FROM penugasan_wali_kelas WHERE id = :id')->execute([':id' => $id]);

        $logModel->catat(
            $userId,
            $namaPengguna,
            $roleAktif,
            'HAPUS_WALI_KELAS',
            'Menghapus penugasan wali kelas ID #' . $id,
            'penugasan_wali_kelas_id:' . $id
        );

        setFlashPesan('success', 'Penugasan wali kelas berhasil dihapus.');
    } else {
        throw new InvalidArgumentException('Aksi penugasan tidak dikenali.');
    }
} catch (Throwable $e) {
    setFlashPesan('danger', 'Gagal memproses penugasan: ' . $e->getMessage());
}

redirectKe('../../../../index.php?halaman=penugasan');