<?php

declare(strict_types=1);

require_once __DIR__ . '/../../bantuan/token_keamanan.php';
require_once __DIR__ . '/../../bantuan/validasi.php';
require_once __DIR__ . '/../../bantuan/functions.php';
require_once __DIR__ . '/../../konfigurasi/Database.php';
require_once __DIR__ . '/../../kelas/Guru.php';
require_once __DIR__ . '/../../kelas/LogAktivitas.php';
require_once __DIR__ . '/../../perantara/PerantaraPeran.php';

PerantaraPeran::wajibRole(['admin'], '../../../../index.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectKe('../../../../index.php?halaman=guru');
}

$token = $_POST['token_keamanan_form'] ?? null;
if (!validasiTokenKeamanan(is_string($token) ? $token : null)) {
    setFlashPesan('danger', 'Token keamanan form tidak valid. Silakan coba lagi.');
    redirectKe('../../../../index.php?halaman=guru');
}

$aksi = bersihkanTeks($_POST['aksi'] ?? '');
$db = new Database();
$pdo = $db->getKoneksi();
$guruModel = new Guru($pdo);
$logModel = new LogAktivitas($pdo);

$userId       = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
$namaPengguna = (string) ($_SESSION['nama_lengkap'] ?? 'Admin');
$roleAktif    = PerantaraPeran::roleAktif();

try {
    if ($aksi === 'tambah') {
        $username     = bersihkanTeks($_POST['username'] ?? '');
        $password     = (string) ($_POST['password'] ?? '');
        $email        = bersihkanTeks($_POST['email'] ?? '');
        $nip          = bersihkanTeks($_POST['nip'] ?? '');
        $namaGuru     = bersihkanTeks($_POST['nama_guru'] ?? '');
        $jenisKelamin = strtoupper(bersihkanTeks($_POST['jenis_kelamin'] ?? ''));
        $noHp         = bersihkanTeks($_POST['no_hp'] ?? '');
        $alamat       = bersihkanTeks($_POST['alamat'] ?? '');
        $statusAktif  = isset($_POST['status_aktif']) ? 1 : 0;

        if (!wajibDiisi($username) || strlen($password) < 6 || !wajibDiisi($nip) || !wajibDiisi($namaGuru) || !in_array($jenisKelamin, ['L', 'P'], true)) {
            throw new InvalidArgumentException('Username, password (min. 6 karakter), NIP, nama guru, dan jenis kelamin (L/P) wajib diisi.');
        }

        if (!emailValid($email)) {
            throw new InvalidArgumentException('Format email tidak valid.');
        }

        $pdo->beginTransaction();

        $stmtCekUser = $pdo->prepare('SELECT id FROM users WHERE username = :username LIMIT 1');
        $stmtCekUser->execute([':username' => $username]);
        if ($stmtCekUser->fetchColumn()) {
            throw new InvalidArgumentException('Username sudah digunakan oleh akun lain.');
        }

        $hashPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmtUser = $pdo->prepare(
            'INSERT INTO users (username, password, nama_lengkap, email, status_aktif)
             VALUES (:username, :password, :nama_lengkap, :email, :status_aktif)'
        );
        $stmtUser->execute([
            ':username'     => $username,
            ':password'     => $hashPassword,
            ':nama_lengkap' => $namaGuru,
            ':email'        => $email !== '' ? $email : null,
            ':status_aktif' => $statusAktif,
        ]);
        $akunBaruId = (int) $pdo->lastInsertId();

        $stmtRole = $pdo->prepare(
            'INSERT INTO user_roles (user_id, role_id)
             SELECT :user_id, id FROM roles WHERE nama_role = :role_nama LIMIT 1'
        );
        $stmtRole->execute([
            ':user_id'   => $akunBaruId,
            ':role_nama' => 'guru',
        ]);

        $guruIdBaru = $guruModel->tambah(
            $akunBaruId,
            $nip,
            $namaGuru,
            $jenisKelamin,
            $noHp !== '' ? $noHp : null,
            $alamat !== '' ? $alamat : null,
            $statusAktif
        );

        $pdo->commit();

        $logModel->catat(
            $userId,
            $namaPengguna,
            $roleAktif,
            'TAMBAH_GURU',
            'Menambahkan data guru dan akun login: ' . $namaGuru . ' (NIP: ' . $nip . ')',
            'guru_id:' . $guruIdBaru
        );

        setFlashPesan('success', 'Data guru dan akun login berhasil ditambahkan.');
    } elseif ($aksi === 'edit') {
        $id           = (int) ($_POST['id'] ?? 0);
        $nip          = bersihkanTeks($_POST['nip'] ?? '');
        $namaGuru     = bersihkanTeks($_POST['nama_guru'] ?? '');
        $jenisKelamin = strtoupper(bersihkanTeks($_POST['jenis_kelamin'] ?? ''));
        $email        = bersihkanTeks($_POST['email'] ?? '');
        $noHp         = bersihkanTeks($_POST['no_hp'] ?? '');
        $alamat       = bersihkanTeks($_POST['alamat'] ?? '');
        $statusAktif  = isset($_POST['status_aktif']) ? 1 : 0;

        if ($id <= 0 || !wajibDiisi($nip) || !wajibDiisi($namaGuru) || !in_array($jenisKelamin, ['L', 'P'], true)) {
            throw new InvalidArgumentException('Data edit guru tidak lengkap atau tidak valid.');
        }

        if (!emailValid($email)) {
            throw new InvalidArgumentException('Format email tidak valid.');
        }

        $pdo->beginTransaction();

        $stmtAmbil = $pdo->prepare('SELECT user_id FROM guru WHERE id = :id LIMIT 1');
        $stmtAmbil->execute([':id' => $id]);
        $targetUserId = (int) $stmtAmbil->fetchColumn();
        if ($targetUserId <= 0) {
            throw new InvalidArgumentException('Data guru tidak ditemukan.');
        }

        $stmtGuru = $pdo->prepare(
            'UPDATE guru
             SET nip = :nip, nama_guru = :nama_guru, jenis_kelamin = :jenis_kelamin,
                 no_hp = :no_hp, alamat = :alamat, status_aktif = :status_aktif
             WHERE id = :id'
        );
        $stmtGuru->execute([
            ':id'            => $id,
            ':nip'           => $nip,
            ':nama_guru'     => $namaGuru,
            ':jenis_kelamin' => $jenisKelamin,
            ':no_hp'         => $noHp !== '' ? $noHp : null,
            ':alamat'        => $alamat !== '' ? $alamat : null,
            ':status_aktif'  => $statusAktif,
        ]);

        $stmtUser = $pdo->prepare(
            'UPDATE users
             SET nama_lengkap = :nama_lengkap, email = :email, status_aktif = :status_aktif
             WHERE id = :user_id'
        );
        $stmtUser->execute([
            ':user_id'      => $targetUserId,
            ':nama_lengkap' => $namaGuru,
            ':email'        => $email !== '' ? $email : null,
            ':status_aktif' => $statusAktif,
        ]);

        $pdo->commit();

        $logModel->catat(
            $userId,
            $namaPengguna,
            $roleAktif,
            'EDIT_GURU',
            'Memperbarui data guru: ' . $namaGuru . ' (NIP: ' . $nip . ')',
            'guru_id:' . $id
        );

        setFlashPesan('success', 'Data guru berhasil diperbarui.');
    } elseif ($aksi === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('ID guru tidak valid untuk dihapus.');
        }

        $pdo->beginTransaction();

        $stmtAmbil = $pdo->prepare('SELECT user_id, nama_guru FROM guru WHERE id = :id LIMIT 1');
        $stmtAmbil->execute([':id' => $id]);
        $rowGuru = $stmtAmbil->fetch();
        if (!$rowGuru) {
            throw new InvalidArgumentException('Data guru tidak ditemukan.');
        }

        $targetUserId = (int) $rowGuru['user_id'];
        $namaLabel    = (string) $rowGuru['nama_guru'];

        $stmtHapusGuru = $pdo->prepare('DELETE FROM guru WHERE id = :id');
        $stmtHapusGuru->execute([':id' => $id]);

        $stmtHapusUser = $pdo->prepare('DELETE FROM users WHERE id = :user_id');
        $stmtHapusUser->execute([':user_id' => $targetUserId]);

        $pdo->commit();

        $logModel->catat(
            $userId,
            $namaPengguna,
            $roleAktif,
            'HAPUS_GURU',
            'Menghapus data guru: ' . $namaLabel,
            'guru_id:' . $id
        );

        setFlashPesan('success', 'Data guru berhasil dihapus.');
    } else {
        throw new InvalidArgumentException('Aksi pengelolaan guru tidak dikenali.');
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    setFlashPesan('danger', 'Gagal memproses data guru: ' . $e->getMessage());
}

redirectKe('../../../../index.php?halaman=guru');