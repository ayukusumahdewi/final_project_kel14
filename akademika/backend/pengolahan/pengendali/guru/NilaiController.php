<?php

declare(strict_types=1);

require_once __DIR__ . '/../../bantuan/token_keamanan.php';
require_once __DIR__ . '/../../bantuan/validasi.php';
require_once __DIR__ . '/../../bantuan/functions.php';
require_once __DIR__ . '/../../konfigurasi/Database.php';
require_once __DIR__ . '/../../kelas/Guru.php';
require_once __DIR__ . '/../../kelas/Nilai.php';
require_once __DIR__ . '/../../kelas/Admin.php';
require_once __DIR__ . '/../../kelas/LogAktivitas.php';
require_once __DIR__ . '/../../perantara/PerantaraPeran.php';

PerantaraPeran::wajibRole(['guru'], '../../../../index.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectKe('../../../../index.php?halaman=nilai');
}

$token = $_POST['token_keamanan_form'] ?? null;
if (!validasiTokenKeamanan(is_string($token) ? $token : null)) {
    setFlashPesan('danger', 'Token keamanan form tidak valid. Silakan muat ulang halaman.');
    redirectKe('../../../../index.php?halaman=nilai');
}

$kelasId = (int) ($_POST['kelas_id'] ?? 0);
$mapelId = (int) ($_POST['mata_pelajaran_id'] ?? 0);
$redirectTarget = '../../../../index.php?halaman=nilai&kelas_id=' . $kelasId . '&mapel_id=' . $mapelId;

$db = new Database();
$pdo = $db->getKoneksi();
$guruModel  = new Guru($pdo);
$nilaiModel = new Nilai($pdo);
$adminModel = new Admin($pdo);
$logModel   = new LogAktivitas($pdo);

$userId       = (int) ($_SESSION['user_id'] ?? 0);
$namaPengguna = (string) ($_SESSION['nama_lengkap'] ?? 'Guru');
$roleAktif    = PerantaraPeran::roleAktif();

try {
    $profilGuru = $guruModel->cariBerdasarkanUserId($userId);
    if ($profilGuru === null) {
        throw new RuntimeException('Profil guru tidak ditemukan untuk akun Anda.');
    }
    $guruId = (int) $profilGuru['id'];

    $periodeAktif = $adminModel->ambilPeriodeAktif();
    $taId  = (int) ($periodeAktif['tahun_ajaran']['id'] ?? 0);
    $semId = (int) ($periodeAktif['semester']['id'] ?? 0);

    if ($taId <= 0 || $semId <= 0) {
        throw new RuntimeException('Tahun ajaran dan semester aktif belum diatur oleh Admin.');
    }

    if ($kelasId <= 0 || $mapelId <= 0) {
        throw new InvalidArgumentException('Pilih kelas dan mata pelajaran terlebih dahulu.');
    }

    // Validasi ketat penugasan mengajar guru di backend
    if (!$guruModel->cekPenugasanMengajar($guruId, $kelasId, $mapelId, $taId, $semId)) {
        throw new RuntimeException('Anda tidak memiliki penugasan mengajar pada kelas dan mata pelajaran tersebut.');
    }

    $daftarNilaiInput = $_POST['nilai'] ?? [];
    if (!is_array($daftarNilaiInput) || empty($daftarNilaiInput)) {
        throw new InvalidArgumentException('Tidak ada data nilai siswa yang dikirimkan.');
    }

    $pdo->beginTransaction();
    $jumlahTersimpan = 0;

    foreach ($daftarNilaiInput as $siswaIdStr => $komponen) {
        $siswaId = (int) $siswaIdStr;
        if ($siswaId <= 0 || !is_array($komponen)) {
            continue;
        }

        $tugas = $komponen['tugas'] ?? null;
        $uts   = $komponen['uts'] ?? null;
        $uas   = $komponen['uas'] ?? null;

        if (!nilaiAngkaValid($tugas, 0.0, 100.0) || !nilaiAngkaValid($uts, 0.0, 100.0) || !nilaiAngkaValid($uas, 0.0, 100.0)) {
            throw new InvalidArgumentException('Semua nilai Tugas, UTS, dan UAS harus berupa angka pada rentang 0 hingga 100.');
        }

        // Pastikan siswa benar-benar anggota kelas tersebut
        $stmtCekSiswa = $pdo->prepare('SELECT 1 FROM siswa WHERE id = :siswa_id AND kelas_id = :kelas_id LIMIT 1');
        $stmtCekSiswa->execute([
            ':siswa_id' => $siswaId,
            ':kelas_id' => $kelasId,
        ]);
        if (!$stmtCekSiswa->fetchColumn()) {
            throw new RuntimeException('Terdapat siswa yang bukan anggota kelas terpilih.');
        }

        $nilaiModel->simpanNilai(
            $siswaId,
            $guruId,
            $kelasId,
            $mapelId,
            $taId,
            $semId,
            (float) $tugas,
            (float) $uts,
            (float) $uas
        );
        $jumlahTersimpan++;
    }

    $pdo->commit();

    $logModel->catat(
        $userId,
        $namaPengguna,
        $roleAktif,
        'SIMPAN_NILAI',
        'Menyimpan/memperbarui ' . $jumlahTersimpan . ' nilai siswa pada kelas ID #' . $kelasId . ' dan mapel ID #' . $mapelId,
        'kelas_id:' . $kelasId . ';mapel_id:' . $mapelId
    );

    setFlashPesan('success', 'Berhasil menyimpan nilai untuk ' . $jumlahTersimpan . ' siswa.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    setFlashPesan('danger', 'Gagal menyimpan nilai: ' . $e->getMessage());
}

redirectKe($redirectTarget);