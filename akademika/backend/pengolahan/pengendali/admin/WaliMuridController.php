<?php

declare(strict_types=1);

require_once __DIR__ . '/../../bantuan/token_keamanan.php';
require_once __DIR__ . '/../../bantuan/validasi.php';
require_once __DIR__ . '/../../bantuan/functions.php';
require_once __DIR__ . '/../../konfigurasi/Database.php';
require_once __DIR__ . '/../../kelas/WaliMurid.php';
require_once __DIR__ . '/../../kelas/LogAktivitas.php';
require_once __DIR__ . '/../../perantara/PerantaraPeran.php';

PerantaraPeran::wajibRole(['admin'], '../../../../index.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectKe('../../../../index.php?halaman=wali_murid');
}

$token = $_POST['token_keamanan_form'] ?? null;
if (!validasiTokenKeamanan(is_string($token) ? $token : null)) {
    setFlashPesan('danger', 'Token keamanan form tidak valid. Silakan coba lagi.');
    redirectKe('../../../../index.php?halaman=wali_murid');
}

$aksi = bersihkanTeks($_POST['aksi'] ?? '');
$db = new Database();
$pdo = $db->getKoneksi();
$waliModel = new WaliMurid($pdo);
$logModel = new LogAktivitas($pdo);

$userId       = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
$namaPengguna = (string) ($_SESSION['nama_lengkap'] ?? 'Admin');
$roleAktif    = PerantaraPeran::roleAktif();

try {
    if ($aksi === 'tambah') {
        $username = bersihkanTeks($_POST['username'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $namaWali = bersihkanTeks($_POST['nama_wali'] ?? '');
        $hubungan = bersihkanTeks($_POST['hubungan'] ?? 'Wali');
        $email    = bersihkanTeks($_POST['email'] ?? '');
        $noHp     = bersihkanTeks($_POST['no_hp'] ?? '');
        $alamat   = bersihkanTeks($_POST['alamat'] ?? '');
        $siswaId  = (int) ($_POST['siswa_id'] ?? 0);

        if (!wajibDiisi($username) || strlen($password) < 6 || !wajibDiisi($namaWali)) {
            throw new InvalidArgumentException('Username, password (min. 6 karakter), dan nama wali murid wajib diisi.');
        }

        if (!in_array($hubungan, ['Ayah', 'Ibu', 'Wali'], true)) {
            $hubungan = 'Wali';
        }

        if (!emailValid($email)) {
            throw new InvalidArgumentException('Format email tidak valid.');
        }

        $pdo->beginTransaction();

        $stmtCek = $pdo->prepare('SELECT id FROM users WHERE username = :username LIMIT 1');
        $stmtCek->execute([':username' => $username]);
        if ($stmtCek->fetchColumn()) {
            throw new InvalidArgumentException('Username sudah digunakan oleh akun lain.');
        }

        $stmtUser = $pdo->prepare(
            'INSERT INTO users (username, password, nama_lengkap, email, status_aktif)
             VALUES (:username, :password, :nama_lengkap, :email, 1)'
        );
        $stmtUser->execute([
            ':username'     => $username,
            ':password'     => password_hash($password, PASSWORD_DEFAULT),
            ':nama_lengkap' => $namaWali,
            ':email'        => $email !== '' ? $email : null,
        ]);
        $akunBaruId = (int) $pdo->lastInsertId();

        $stmtRole = $pdo->prepare(
            'INSERT INTO user_roles (user_id, role_id)
             SELECT :user_id, id FROM roles WHERE nama_role = :role_nama LIMIT 1'
        );
        $stmtRole->execute([
            ':user_id'   => $akunBaruId,
            ':role_nama' => 'wali_murid',
        ]);

        $stmtWali = $pdo->prepare(
            'INSERT INTO wali_murid (user_id, nama_wali, hubungan, no_hp, alamat)
             VALUES (:user_id, :nama_wali, :hubungan, :no_hp, :alamat)'
        );
        $stmtWali->execute([
            ':user_id'   => $akunBaruId,
            ':nama_wali' => $namaWali,
            ':hubungan'  => $hubungan,
            ':no_hp'     => $noHp !== '' ? $noHp : null,
            ':alamat'    => $alamat !== '' ? $alamat : null,
        ]);
        $waliIdBaru = (int) $pdo->lastInsertId();

        if ($siswaId > 0) {
            $waliModel->hubungkanSiswa($waliIdBaru, $siswaId);
        }

        $pdo->commit();

        $logModel->catat(
            $userId,
            $namaPengguna,
            $roleAktif,
            'TAMBAH_WALI_MURID',
            'Menambahkan data wali murid dan akun login: ' . $namaWali,
            'wali_id:' . $waliIdBaru
        );

        setFlashPesan('success', 'Data wali murid berhasil ditambahkan.');
    } elseif ($aksi === 'hubungkan_siswa') {
        $waliMuridId = (int) ($_POST['wali_murid_id'] ?? 0);
        $siswaId     = (int) ($_POST['siswa_id'] ?? 0);

        if ($waliMuridId <= 0 || $siswaId <= 0) {
            throw new InvalidArgumentException('Pilih wali murid dan siswa yang akan dihubungkan.');
        }

        $waliModel->hubungkanSiswa($waliMuridId, $siswaId);

        $logModel->catat(
            $userId,
            $namaPengguna,
            $roleAktif,
            'HUBUNGKAN_WALI_SISWA',
            'Menghubungkan wali murid ID #' . $waliMuridId . ' dengan siswa ID #' . $siswaId,
            'wali_id:' . $waliMuridId . ';siswa_id:' . $siswaId
        );

        setFlashPesan('success', 'Relasi wali murid dengan siswa berhasil disimpan.');
    } elseif ($aksi === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('ID wali murid tidak valid.');
        }

        $pdo->beginTransaction();

        $stmtAmbil = $pdo->prepare('SELECT user_id, nama_wali FROM wali_murid WHERE id = :id LIMIT 1');
        $stmtAmbil->execute([':id' => $id]);
        $rowWali = $stmtAmbil->fetch();
        if (!$rowWali) {
            throw new InvalidArgumentException('Data wali murid tidak ditemukan.');
        }

        $targetUserId = (int) $rowWali['user_id'];
        $namaLabel    = (string) $rowWali['nama_wali'];

        $pdo->prepare('DELETE FROM wali_murid WHERE id = :id')->execute([':id' => $id]);
        $pdo->prepare('DELETE FROM users WHERE id = :user_id')->execute([':user_id' => $targetUserId]);

        $pdo->commit();

        $logModel->catat(
            $userId,
            $namaPengguna,
            $roleAktif,
            'HAPUS_WALI_MURID',
            'Menghapus data wali murid: ' . $namaLabel,
            'wali_id:' . $id
        );

        setFlashPesan('success', 'Data wali murid berhasil dihapus.');
    } else {
        throw new InvalidArgumentException('Aksi pengelolaan wali murid tidak dikenali.');
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    setFlashPesan('danger', 'Gagal memproses data wali murid: ' . $e->getMessage());
}

redirectKe('../../../../index.php?halaman=wali_murid');