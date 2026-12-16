<?php

declare(strict_types=1);

require_once __DIR__ . '/../../../bantuan/token_keamanan.php';
require_once __DIR__ . '/../../../bantuan/validasi.php';
require_once __DIR__ . '/../../../bantuan/functions.php';
require_once __DIR__ . '/../../../konfigurasi/Database.php';
require_once __DIR__ . '/../../../kelas/MataPelajaran.php';
require_once __DIR__ . '/../../../kelas/LogAktivitas.php';
require_once __DIR__ . '/../../../perantara/PerantaraPeran.php';

PerantaraPeran::wajibRole(['admin'], '../../../../index.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectKe('../../../../index.php?halaman=mata_pelajaran');
}

$token = $_POST['token_keamanan_form'] ?? null;
if (!validasiTokenKeamanan(is_string($token) ? $token : null)) {
    setFlashPesan('danger', 'Token keamanan form tidak valid. Silakan coba lagi.');
    redirectKe('../../../../index.php?halaman=mata_pelajaran');
}

$aksi = bersihkanTeks($_POST['aksi'] ?? '');
$db = new Database();
$pdo = $db->getKoneksi();
$mapelModel = new MataPelajaran($pdo);
$logModel = new LogAktivitas($pdo);

$userId       = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
$namaPengguna = (string) ($_SESSION['nama_lengkap'] ?? 'Admin');
$roleAktif    = PerantaraPeran::roleAktif();

try {
    if ($aksi === 'tambah') {
        $kodeMapel = bersihkanTeks($_POST['kode_mapel'] ?? '');
        $namaMapel = bersihkanTeks($_POST['nama_mapel'] ?? '');
        $deskripsi = bersihkanTeks($_POST['deskripsi'] ?? '');

        if (!wajibDiisi($kodeMapel) || !wajibDiisi($namaMapel)) {
            throw new InvalidArgumentException('Kode mata pelajaran dan nama mata pelajaran wajib diisi.');
        }

        $idBaru = $mapelModel->tambah(
            $kodeMapel,
            $namaMapel,
            $deskripsi !== '' ? $deskripsi : null
        );

        $logModel->catat(
            $userId,
            $namaPengguna,
            $roleAktif,
            'TAMBAH_MAPEL',
            'Menambahkan mata pelajaran baru: ' . $namaMapel . ' (' . strtoupper($kodeMapel) . ')',
            'mapel_id:' . $idBaru
        );

        setFlashPesan('success', 'Mata pelajaran berhasil ditambahkan.');
    } elseif ($aksi === 'edit') {
        $id        = (int) ($_POST['id'] ?? 0);
        $kodeMapel = bersihkanTeks($_POST['kode_mapel'] ?? '');
        $namaMapel = bersihkanTeks($_POST['nama_mapel'] ?? '');
        $deskripsi = bersihkanTeks($_POST['deskripsi'] ?? '');

        if ($id <= 0 || !wajibDiisi($kodeMapel) || !wajibDiisi($namaMapel)) {
            throw new InvalidArgumentException('Data edit mata pelajaran tidak lengkap atau tidak valid.');
        }

        $mapelModel->perbarui(
            $id,
            $kodeMapel,
            $namaMapel,
            $deskripsi !== '' ? $deskripsi : null
        );

        $logModel->catat(
            $userId,
            $namaPengguna,
            $roleAktif,
            'EDIT_MAPEL',
            'Memperbarui mata pelajaran: ' . $namaMapel . ' (' . strtoupper($kodeMapel) . ')',
            'mapel_id:' . $id
        );

        setFlashPesan('success', 'Mata pelajaran berhasil diperbarui.');
    } elseif ($aksi === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('ID mata pelajaran tidak valid untuk dihapus.');
        }

        $dataLama = $mapelModel->cariBerdasarkanId($id);
        $mapelModel->hapus($id);

        $labelMapel = $dataLama !== null ? (string) $dataLama['nama_mapel'] : 'ID #' . $id;
        $logModel->catat(
            $userId,
            $namaPengguna,
            $roleAktif,
            'HAPUS_MAPEL',
            'Menghapus mata pelajaran: ' . $labelMapel,
            'mapel_id:' . $id
        );

        setFlashPesan('success', 'Mata pelajaran berhasil dihapus.');
    } else {
        throw new InvalidArgumentException('Aksi pengelolaan mata pelajaran tidak dikenali.');
    }
} catch (Throwable $e) {
    setFlashPesan('danger', 'Gagal memproses mata pelajaran: ' . $e->getMessage());
}

redirectKe('../../../../index.php?halaman=mata_pelajaran');