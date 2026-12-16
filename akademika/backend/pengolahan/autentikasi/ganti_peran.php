<?php

declare(strict_types=1);

require_once __DIR__ . '/../bantuan/token_keamanan.php';
require_once __DIR__ . '/../bantuan/validasi.php';
require_once __DIR__ . '/../bantuan/functions.php';
require_once __DIR__ . '/../konfigurasi/Database.php';
require_once __DIR__ . '/../kelas/User.php';
require_once __DIR__ . '/../kelas/LogAktivitas.php';
require_once __DIR__ . '/../perantara/PerantaraAutentikasi.php';

PerantaraAutentikasi::wajibLogin('../../../login.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectKe('../../../index.php');
}

$token = $_POST['token_keamanan_form'] ?? null;
if (!validasiTokenKeamanan(is_string($token) ? $token : null)) {
    setFlashPesan('danger', 'Token keamanan tidak valid saat mengganti peran.');
    redirectKe('../../../index.php');
}

$roleBaru = bersihkanTeks($_POST['role_tujuan'] ?? '');
$userId   = (int) ($_SESSION['user_id'] ?? 0);

if ($roleBaru === '' || $userId <= 0) {
    setFlashPesan('danger', 'Permintaan pergantian peran tidak valid.');
    redirectKe('../../../index.php');
}

$db = new Database();
$pdo = $db->getKoneksi();
$userModel = new User($pdo);
$logModel = new LogAktivitas($pdo);

if (!$userModel->punyaRole($userId, $roleBaru)) {
    $logModel->catat(
        $userId,
        (string) ($_SESSION['nama_lengkap'] ?? 'Pengguna'),
        (string) ($_SESSION['role_aktif'] ?? '-'),
        'GANTI_PERAN_DITOLAK',
        'Percobaan beralih ke peran yang tidak dimiliki: ' . $roleBaru,
        $roleBaru
    );
    setFlashPesan('danger', 'Anda tidak memiliki hak akses untuk peran tersebut.');
    redirectKe('../../../index.php');
}

$roleLama = (string) ($_SESSION['role_aktif'] ?? '');
$_SESSION['role_aktif'] = $roleBaru;

$logModel->catat(
    $userId,
    (string) ($_SESSION['nama_lengkap'] ?? 'Pengguna'),
    $roleBaru,
    'GANTI_PERAN',
    'Mengganti peran aktif dari ' . $roleLama . ' menjadi ' . $roleBaru,
    $roleBaru
);

setFlashPesan('info', 'Peran aktif berhasil diubah menjadi ' . strtoupper(str_replace('_', ' ', $roleBaru)) . '.');
redirectKe('../../../index.php');