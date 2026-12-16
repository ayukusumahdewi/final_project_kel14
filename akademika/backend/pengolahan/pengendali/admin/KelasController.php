<?php

declare(strict_types=1);

require_once __DIR__ . '/../../bantuan/token_keamanan.php';
require_once __DIR__ . '/../../bantuan/validasi.php';
require_once __DIR__ . '/../../bantuan/functions.php';
require_once __DIR__ . '/../../konfigurasi/Database.php';
require_once __DIR__ . '/../../kelas/Kelas.php';
require_once __DIR__ . '/../../kelas/LogAktivitas.php';
require_once __DIR__ . '/../../perantara/PerantaraPeran.php';

PerantaraPeran::wajibRole(['admin'], '../../../../index.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectKe('../../../../index.php?halaman=kelas');
}

$token = $_POST['token_keamanan_form'] ?? null;
if (!validasiTokenKeamanan(is_string($token) ? $token : null)) {
    setFlashPesan('danger', 'Token keamanan form tidak valid. Silakan coba lagi.');
    redirectKe('../../../../index.php?halaman=kelas');
}

$aksi = bersihkanTeks($_POST['aksi'] ?? '');
$db = new Database();
$pdo = $db->getKoneksi();
$kelasModel = new Kelas($pdo);
$logModel = new LogAktivitas($pdo);

$userId       = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
$namaPengguna = (string) ($_SESSION['nama_lengkap'] ?? 'Admin');
$roleAktif    = PerantaraPeran::roleAktif();

try {
    if ($aksi === 'tambah') {
        $kodeKelas  = bersihkanTeks($_POST['kode_kelas'] ?? '');
        $namaKelas  = bersihkanTeks($_POST['nama_kelas'] ?? '');
        $tingkat    = bersihkanTeks($_POST['tingkat'] ?? '');
        $keterangan = bersihkanTeks($_POST['keterangan'] ?? '');

        if (!wajibDiisi($kodeKelas) || !wajibDiisi($namaKelas) || !wajibDiisi($tingkat)) {
            throw new InvalidArgumentException('Kode kelas, nama kelas, dan tingkat wajib diisi.');
        }

        $idBaru = $kelasModel->tambah(
            $kodeKelas,
            $namaKelas,
            $tingkat,
            $keterangan !== '' ? $keterangan : null
        );

        $logModel->catat(
            $userId,
            $namaPengguna,
            $roleAktif,
            'TAMBAH_KELAS',
            'Menambahkan data kelas baru: ' . $namaKelas . ' (' . strtoupper($kodeKelas) . ')',
            'kelas_id:' . $idBaru
        );

        setFlashPesan('success', 'Data kelas berhasil ditambahkan.');
    } elseif ($aksi === 'edit') {
        $id         = (int) ($_POST['id'] ?? 0);
        $kodeKelas  = bersihkanTeks($_POST['kode_kelas'] ?? '');
        $namaKelas  = bersihkanTeks($_POST['nama_kelas'] ?? '');
        $tingkat    = bersihkanTeks($_POST['tingkat'] ?? '');
        $keterangan = bersihkanTeks($_POST['keterangan'] ?? '');

        if ($id <= 0 || !wajibDiisi($kodeKelas) || !wajibDiisi($namaKelas) || !wajibDiisi($tingkat)) {
            throw new InvalidArgumentException('Data edit kelas tidak lengkap atau tidak valid.');
        }

        $kelasModel->perbarui(
            $id,
            $kodeKelas,
            $namaKelas,
            $tingkat,
            $keterangan !== '' ? $keterangan : null
        );

        $logModel->catat(
            $userId,
            $namaPengguna,
            $roleAktif,
            'EDIT_KELAS',
            'Memperbarui data kelas: ' . $namaKelas . ' (' . strtoupper($kodeKelas) . ')',
            'kelas_id:' . $id
        );

        setFlashPesan('success', 'Data kelas berhasil diperbarui.');
    } elseif ($aksi === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('ID kelas tidak valid untuk dihapus.');
        }

        $dataLama = $kelasModel->cariBerdasarkanId($id);
        $kelasModel->hapus($id);

        $labelKelas = $dataLama !== null ? (string) $dataLama['nama_kelas'] : 'ID #' . $id;
        $logModel->catat(
            $userId,
            $namaPengguna,
            $roleAktif,
            'HAPUS_KELAS',
            'Menghapus data kelas: ' . $labelKelas,
            'kelas_id:' . $id
        );

        setFlashPesan('success', 'Data kelas berhasil dihapus.');
    } else {
        throw new InvalidArgumentException('Aksi pengelolaan kelas tidak dikenali.');
    }
} catch (Throwable $e) {
    setFlashPesan('danger', 'Gagal memproses data kelas: ' . $e->getMessage());
}

redirectKe('../../../../index.php?halaman=kelas');