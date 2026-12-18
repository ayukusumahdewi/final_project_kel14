<?php

declare(strict_types=1);

require_once __DIR__ . '/../bantuan/token_keamanan.php';
require_once __DIR__ . '/../bantuan/functions.php';
require_once __DIR__ . '/../konfigurasi/Database.php';
require_once __DIR__ . '/../perantara/PerantaraAutentikasi.php';

mulaiSessionAman();

if (method_exists('PerantaraAutentikasi', 'wajibLogin')) {
    PerantaraAutentikasi::wajibLogin('../../../login.php');
} elseif (empty($_SESSION['user_id'])) {
    header('Location: ../../../login.php');
    exit;
}

$redirectUrl = '../../../index.php?halaman=ganti_password';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $redirectUrl);
    exit;
}

$tokenPost  = isset($_POST['token_keamanan_form']) && is_string($_POST['token_keamanan_form'])
    ? $_POST['token_keamanan_form']
    : null;
$tokenValid = function_exists('validasiTokenKeamanan') ? validasiTokenKeamanan($tokenPost) : true;

if (!$tokenValid) {
    if (function_exists('setFlashPesan')) {
        setFlashPesan('danger', 'Token keamanan tidak valid. Silakan coba lagi.');
    }
    header('Location: ' . $redirectUrl);
    exit;
}

$passwordLama = (string) ($_POST['password_lama'] ?? '');
$passwordBaru = (string) ($_POST['password_baru'] ?? '');
$konfirmasiPw = (string) ($_POST['konfirmasi_password'] ?? '');
$userId       = (int) ($_SESSION['user_id'] ?? 0);

if ($userId <= 0 || $passwordLama === '' || $passwordBaru === '' || $konfirmasiPw === '') {
    if (function_exists('setFlashPesan')) {
        setFlashPesan('danger', 'Semua kolom password wajib diisi.');
    }
    header('Location: ' . $redirectUrl);
    exit;
}

if (strlen($passwordBaru) < 6) {
    if (function_exists('setFlashPesan')) {
        setFlashPesan('danger', 'Password baru minimal 6 karakter.');
    }
    header('Location: ' . $redirectUrl);
    exit;
}

if (!hash_equals($passwordBaru, $konfirmasiPw)) {
    if (function_exists('setFlashPesan')) {
        setFlashPesan('danger', 'Konfirmasi password baru tidak cocok.');
    }
    header('Location: ' . $redirectUrl);
    exit;
}

$pdo = null;
if (class_exists('Database')) {
    $db = new Database();
    if (method_exists($db, 'getKoneksi')) {
        $conn = $db->getKoneksi();
        if ($conn instanceof PDO) {
            $pdo = $conn;
        }
    }
}

if (!($pdo instanceof PDO)) {
    if (function_exists('setFlashPesan')) {
        setFlashPesan('danger', 'Koneksi database gagal.');
    }
    header('Location: ' . $redirectUrl);
    exit;
}

try {
    $stmt = $pdo->prepare('SELECT id, password FROM users WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !is_string($user['password'] ?? null) || !password_verify($passwordLama, $user['password'])) {
        if (function_exists('setFlashPesan')) {
            setFlashPesan('danger', 'Password saat ini tidak sesuai.');
        }
        header('Location: ' . $redirectUrl);
        exit;
    }

    $hashBaru = password_hash($passwordBaru, PASSWORD_DEFAULT);
    $stmtUpd  = $pdo->prepare('UPDATE users SET password = :password WHERE id = :id');
    $stmtUpd->execute([
        'password' => $hashBaru,
        'id'       => $userId,
    ]);

    if (function_exists('setFlashPesan')) {
        setFlashPesan('success', 'Password berhasil diperbarui.');
    }
} catch (Throwable $e) {
    if (function_exists('setFlashPesan')) {
        setFlashPesan('danger', 'Gagal memperbarui password: ' . $e->getMessage());
    }
}

header('Location: ' . $redirectUrl);
exit;