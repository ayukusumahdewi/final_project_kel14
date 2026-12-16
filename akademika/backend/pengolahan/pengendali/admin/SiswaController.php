<?php

declare(strict_types=1);

require_once __DIR__ . '/../../bantuan/token_keamanan.php';
require_once __DIR__ . '/../../bantuan/validasi.php';
require_once __DIR__ . '/../../bantuan/functions.php';
require_once __DIR__ . '/../../konfigurasi/Database.php';
require_once __DIR__ . '/../../kelas/Siswa.php';
require_once __DIR__ . '/../../kelas/LogAktivitas.php';
require_once __DIR__ . '/../../perantara/PerantaraPeran.php';

PerantaraPeran::wajibRole(['admin'], '../../../../index.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectKe('../../../../index.php?halaman=siswa');
}

$token = $_POST['token_keamanan_form'] ?? null;
if (!validasiTokenKeamanan(is_string($token) ? $token : null)) {
    setFlashPesan('danger', 'Token keamanan form tidak valid. Silakan coba lagi.');
    redirectKe('../../../../index.php?halaman=siswa');
}

$aksi = bersihkanTeks($_POST['aksi'] ?? '');
$db = new Database();
$pdo = $db->getKoneksi();
$siswaModel = new Siswa($pdo);
$logModel = new LogAktivitas($pdo);

$userId       = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
$namaPengguna = (string) ($_SESSION['nama_lengkap'] ?? 'Admin');
$roleAktif    = PerantaraPeran::roleAktif();

try {
    if ($aksi === 'tambah') {
        $nis          = bersihkanTeks($_POST['nis'] ?? '');
        $nisn         = bersihkanTeks($_POST['nisn'] ?? '');
        $namaSiswa    = bersihkanTeks($_POST['nama_siswa'] ?? '');
        $jenisKelamin = strtoupper(bersihkanTeks($_POST['jenis_kelamin'] ?? ''));
        $tanggalLahir = bersihkanTeks($_POST['tanggal_lahir'] ?? '');
        $alamat       = bersihkanTeks($_POST['alamat'] ?? '');
        $kelasId      = (int) ($_POST['kelas_id'] ?? 0);
        $statusAktif  = isset($_POST['status_aktif']) ? 1 : 0;

        if (!wajibDiisi($nis) || !wajibDiisi($namaSiswa) || !in_array($jenisKelamin, ['L', 'P'], true)) {
            throw new InvalidArgumentException('NIS, nama siswa, dan jenis kelamin (L/P) wajib diisi.');
        }

        $idBaru = $siswaModel->tambah(
            $nis,
            $nisn !== '' ? $nisn : null,
            $namaSiswa,
            $jenisKelamin,
            $tanggalLahir !== '' ? $tanggalLahir : null,
            $alamat !== '' ? $alamat : null,
            $kelasId > 0 ? $kelasId : null,
            $statusAktif
        );

        $logModel->catat(
            $userId,
            $namaPengguna,
            $roleAktif,
            'TAMBAH_SISWA',
            'Menambahkan data siswa baru: ' . $namaSiswa . ' (NIS: ' . $nis . ')',
            'siswa_id:' . $idBaru
        );

        setFlashPesan('success', 'Data siswa berhasil ditambahkan.');
    } elseif ($aksi === 'edit') {
        $id           = (int) ($_POST['id'] ?? 0);
        $nis          = bersihkanTeks($_POST['nis'] ?? '');
        $nisn         = bersihkanTeks($_POST['nisn'] ?? '');
        $namaSiswa    = bersihkanTeks($_POST['nama_siswa'] ?? '');
        $jenisKelamin = strtoupper(bersihkanTeks($_POST['jenis_kelamin'] ?? ''));
        $tanggalLahir = bersihkanTeks($_POST['tanggal_lahir'] ?? '');
        $alamat       = bersihkanTeks($_POST['alamat'] ?? '');
        $kelasId      = (int) ($_POST['kelas_id'] ?? 0);
        $statusAktif  = isset($_POST['status_aktif']) ? 1 : 0;

        if ($id <= 0 || !wajibDiisi($nis) || !wajibDiisi($namaSiswa) || !in_array($jenisKelamin, ['L', 'P'], true)) {
            throw new InvalidArgumentException('Data edit siswa tidak lengkap atau tidak valid.');
        }

        $siswaModel->perbarui(
            $id,
            $nis,
            $nisn !== '' ? $nisn : null,
            $namaSiswa,
            $jenisKelamin,
            $tanggalLahir !== '' ? $tanggalLahir : null,
            $alamat !== '' ? $alamat : null,
            $kelasId > 0 ? $kelasId : null,
            $statusAktif
        );

        $logModel->catat(
            $userId,
            $namaPengguna,
            $roleAktif,
            'EDIT_SISWA',
            'Memperbarui data siswa: ' . $namaSiswa . ' (NIS: ' . $nis . ')',
            'siswa_id:' . $id
        );

        setFlashPesan('success', 'Data siswa berhasil diperbarui.');
    } elseif ($aksi === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('ID siswa tidak valid untuk dihapus.');
        }

        $dataLama = $siswaModel->cariBerdasarkanId($id);
        $siswaModel->hapus($id);

        $labelSiswa = $dataLama !== null ? (string) $dataLama['nama_siswa'] : 'ID #' . $id;
        $logModel->catat(
            $userId,
            $namaPengguna,
            $roleAktif,
            'HAPUS_SISWA',
            'Menghapus data siswa: ' . $labelSiswa,
            'siswa_id:' . $id
        );

        setFlashPesan('success', 'Data siswa berhasil dihapus.');
    } else {
        throw new InvalidArgumentException('Aksi pengelolaan siswa tidak dikenali.');
    }
} catch (Throwable $e) {
    setFlashPesan('danger', 'Gagal memproses data siswa: ' . $e->getMessage());
}

redirectKe('../../../../index.php?halaman=siswa');