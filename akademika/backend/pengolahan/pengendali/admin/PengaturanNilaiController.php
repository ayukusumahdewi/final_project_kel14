<?php

declare(strict_types=1);

require_once __DIR__ . '/../../bantuan/token_keamanan.php';
require_once __DIR__ . '/../../bantuan/validasi.php';
require_once __DIR__ . '/../../bantuan/functions.php';
require_once __DIR__ . '/../../konfigurasi/Database.php';
require_once __DIR__ . '/../../kelas/PengaturanNilai.php';
require_once __DIR__ . '/../../kelas/LogAktivitas.php';
require_once __DIR__ . '/../../perantara/PerantaraPeran.php';

PerantaraPeran::wajibRole(['admin'], '../../../../index.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectKe('../../../../index.php?halaman=pengaturan_nilai');
}

$token = $_POST['token_keamanan_form'] ?? null;
if (!validasiTokenKeamanan(is_string($token) ? $token : null)) {
    setFlashPesan('danger', 'Token keamanan form tidak valid. Silakan coba lagi.');
    redirectKe('../../../../index.php?halaman=pengaturan_nilai');
}

$db = new Database();
$pdo = $db->getKoneksi();
$pengaturanModel = new PengaturanNilai($pdo);
$logModel = new LogAktivitas($pdo);

$userId       = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
$namaPengguna = (string) ($_SESSION['nama_lengkap'] ?? 'Admin');
$roleAktif    = PerantaraPeran::roleAktif();

try {
    $bobotTugas = $_POST['bobot_tugas'] ?? null;
    $bobotUts   = $_POST['bobot_uts'] ?? null;
    $bobotUas   = $_POST['bobot_uas'] ?? null;
    $kkmDefault = $_POST['kkm_default'] ?? null;
    $minA       = $_POST['min_predikat_a'] ?? null;
    $minB       = $_POST['min_predikat_b'] ?? null;
    $minC       = $_POST['min_predikat_c'] ?? null;
    $minD       = $_POST['min_predikat_d'] ?? null;

    foreach ([$bobotTugas, $bobotUts, $bobotUas, $kkmDefault, $minA, $minB, $minC, $minD] as $angka) {
        if (!nilaiAngkaValid($angka, 0.0, 100.0)) {
            throw new InvalidArgumentException('Semua nilai bobot, KKM, dan batas predikat harus berupa angka 0 sampai 100.');
        }
    }

    $pengaturanModel->simpanPengaturan(
        (float) $bobotTugas,
        (float) $bobotUts,
        (float) $bobotUas,
        (float) $kkmDefault,
        (float) $minA,
        (float) $minB,
        (float) $minC,
        (float) $minD
    );

    $logModel->catat(
        $userId,
        $namaPengguna,
        $roleAktif,
        'UBAH_PENGATURAN_NILAI',
        sprintf(
            'Memperbarui bobot (Tugas %.2f%%, UTS %.2f%%, UAS %.2f%%), KKM %.2f, dan batas predikat A=%.2f/B=%.2f/C=%.2f/D=%.2f',
            (float) $bobotTugas,
            (float) $bobotUts,
            (float) $bobotUas,
            (float) $kkmDefault,
            (float) $minA,
            (float) $minB,
            (float) $minC,
            (float) $minD
        ),
        'pengaturan_nilai'
    );

    setFlashPesan('success', 'Pengaturan bobot nilai, KKM, dan batas predikat berhasil disimpan.');
} catch (Throwable $e) {
    setFlashPesan('danger', 'Gagal menyimpan pengaturan nilai: ' . $e->getMessage());
}

redirectKe('../../../../index.php?halaman=pengaturan_nilai');