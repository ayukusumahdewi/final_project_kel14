<?php

declare(strict_types=1);

require_once __DIR__ . '/../bantuan/token_keamanan.php';
require_once __DIR__ . '/../bantuan/validasi.php';
require_once __DIR__ . '/../bantuan/functions.php';
require_once __DIR__ . '/../konfigurasi/Database.php';
require_once __DIR__ . '/../kelas/LogAktivitas.php';

mulaiSessionAman();

$kembaliKe = isset($_POST['kembali_ke']) && in_array($_POST['kembali_ke'], ['guru', 'wali_murid'], true)
    ? (string) $_POST['kembali_ke']
    : 'guru';

$urlKembali = '../../../index.php?halaman=akun_pengguna&lihat=' . urlencode($kembaliKe);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectKe($urlKembali);
}

$token = $_POST['token_keamanan_form'] ?? null;
if (!validasiTokenKeamanan(is_string($token) ? $token : null)) {
    setFlashPesan('danger', 'Token keamanan form tidak valid.');
    redirectKe($urlKembali);
}

$idAkun       = isset($_POST['id']) ? (int) $_POST['id'] : 0;
$username     = bersihkanTeks($_POST['username'] ?? '');
$namaLengkap  = bersihkanTeks($_POST['nama_lengkap'] ?? '');
$statusAkun   = strtolower(bersihkanTeks($_POST['status_akun'] ?? 'aktif'));
$passwordBaru = (string) ($_POST['password_baru'] ?? '');

if ($idAkun <= 0 || !wajibDiisi($username) || !wajibDiisi($namaLengkap)) {
    setFlashPesan('danger', 'ID akun, NIP/NIS, dan nama lengkap wajib diisi.');
    redirectKe($urlKembali);
}

if (!in_array($statusAkun, ['aktif', 'menunggu', 'ditolak'], true)) {
    $statusAkun = 'aktif';
}

$db  = new Database();
$pdo = $db->getKoneksi();

try {
    // Cek duplikasi username pada akun lain
    $stmtCek = $pdo->prepare('SELECT `id` FROM `users` WHERE `username` = :username AND `id` <> :id LIMIT 1');
    $stmtCek->execute([
        ':username' => $username,
        ':id'       => $idAkun,
    ]);
    if ($stmtCek->fetchColumn() !== false) {
        setFlashPesan('danger', 'NIP / NIS (username) sudah digunakan akun lain.');
        redirectKe($urlKembali);
    }

    if ($passwordBaru !== '') {
        $hashPassword = password_hash($passwordBaru, PASSWORD_BCRYPT);
        $sql = 'UPDATE `users`
                SET `username` = :username,
                    `nama_lengkap` = :nama_lengkap,
                    `status_akun` = :status_akun,
                    `password` = :password,
                    `diperbarui_pada` = NOW()
                WHERE `id` = :id';
        $params = [
            ':username'     => $username,
            ':nama_lengkap' => $namaLengkap,
            ':status_akun'  => $statusAkun,
            ':password'     => $hashPassword,
            ':id'           => $idAkun,
        ];
    } else {
        $sql = 'UPDATE `users`
                SET `username` = :username,
                    `nama_lengkap` = :nama_lengkap,
                    `status_akun` = :status_akun,
                    `diperbarui_pada` = NOW()
                WHERE `id` = :id';
        $params = [
            ':username'     => $username,
            ':nama_lengkap' => $namaLengkap,
            ':status_akun'  => $statusAkun,
            ':id'           => $idAkun,
        ];
    }

    $stmtUpdate = $pdo->prepare($sql);
    $stmtUpdate->execute($params);

    $logModel = new LogAktivitas($pdo);
    $logModel->catat(
        isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null,
        (string) ($_SESSION['nama_lengkap'] ?? 'Admin'),
        (string) ($_SESSION['role_aktif'] ?? 'admin'),
        'EDIT_AKUN',
        'Memperbarui akun pengguna ID ' . $idAkun . ' (' . $username . ')',
        $username
    );

    setFlashPesan('success', 'Perubahan akun berhasil disimpan.');
} catch (Throwable $e) {
    setFlashPesan('danger', 'Gagal menyimpan perubahan akun: ' . $e->getMessage());
}

redirectKe($urlKembali);