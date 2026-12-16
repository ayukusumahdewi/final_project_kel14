<?php

declare(strict_types=1);

require_once __DIR__ . '/../bantuan/token_keamanan.php';
require_once __DIR__ . '/../bantuan/functions.php';
require_once __DIR__ . '/../konfigurasi/Database.php';
require_once __DIR__ . '/../kelas/LogAktivitas.php';

mulaiSessionAman();

$userId       = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
$namaPengguna = (string) ($_SESSION['nama_lengkap'] ?? 'Pengguna');
$roleAktif    = (string) ($_SESSION['role_aktif'] ?? '-');
$username     = (string) ($_SESSION['username'] ?? '');

if ($userId !== null && $userId > 0) {
    $db = new Database();
    $logModel = new LogAktivitas($db->getKoneksi());
    $logModel->catat(
        $userId,
        $namaPengguna,
        $roleAktif,
        'LOGOUT',
        'Pengguna keluar dari sistem AKADEMIKA',
        $username !== '' ? $username : null
    );
}

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        (bool) $params['secure'],
        (bool) $params['httponly']
    );
}

session_destroy();

mulaiSessionAman();
setFlashPesan('success', 'Anda telah berhasil logout dari AKADEMIKA.');
redirectKe('../../../login.php');