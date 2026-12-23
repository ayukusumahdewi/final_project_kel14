<?php

declare(strict_types=1);

$muatFile = static function (array $kandidat): void {
    foreach ($kandidat as $path) {
        if (is_file($path)) {
            require_once $path;
            return;
        }
    }
};

$muatFile([
    __DIR__ . '/../../bantuan/token_keamanan.php',
    __DIR__ . '/../bantuan/token_keamanan.php',
]);

$muatFile([
    __DIR__ . '/../../bantuan/functions.php',
    __DIR__ . '/../bantuan/functions.php',
]);

$muatFile([
    __DIR__ . '/../konfigurasi/Database.php',
    __DIR__ . '/../../konfigurasi/database.php',
]);

$muatFile([
    __DIR__ . '/../../perantara/PerantaraAutentikasi.php',
    __DIR__ . '/../perantara/PerantaraAutentikasi.php',
]);

if (function_exists('mulaiSessionAman')) {
    mulaiSessionAman();
} elseif (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (class_exists('PerantaraAutentikasi') && method_exists('PerantaraAutentikasi', 'wajibLogin')) {
    PerantaraAutentikasi::wajibLogin('../../../login.php');
} elseif (empty($_SESSION['user_id'])) {
    header('Location: ../../../login.php');
    exit;
}

$setFlash = static function (string $tipe, string $pesan): void {
    if (function_exists('setFlashPesan')) {
        setFlashPesan($tipe, $pesan);
    } else {
        $_SESSION['flash_pesan'] = ['tipe' => $tipe, 'pesan' => $pesan];
    }
};

$redirectUrl = '../../../index.php?halaman=ganti_password';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $redirectUrl);
    exit;
}

$tokenPost = null;
foreach (['token_keamanan_form', 'csrf_token', 'token'] as $fieldToken) {
    if (isset($_POST[$fieldToken]) && is_string($_POST[$fieldToken])) {
        $tokenPost = $_POST[$fieldToken];
        break;
    }
}

$tokenValid = true;
if (function_exists('validasiTokenKeamanan')) {
    $tokenValid = (bool) validasiTokenKeamanan($tokenPost);
}

if (!$tokenValid) {
    $setFlash('danger', 'Token keamanan tidak valid. Silakan coba lagi.');
    header('Location: ' . $redirectUrl);
    exit;
}

$passwordLama = (string) ($_POST['password_lama'] ?? '');
$passwordBaru = (string) ($_POST['password_baru'] ?? '');
$konfirmasiPw = (string) ($_POST['konfirmasi_password'] ?? '');
$userId       = (int) ($_SESSION['user_id'] ?? 0);

if ($userId <= 0 || $passwordLama === '' || $passwordBaru === '' || $konfirmasiPw === '') {
    $setFlash('danger', 'Semua kolom password wajib diisi.');
    header('Location: ' . $redirectUrl);
    exit;
}

if (strlen($passwordBaru) < 6) {
    $setFlash('danger', 'Password baru minimal 6 karakter.');
    header('Location: ' . $redirectUrl);
    exit;
}

if (!hash_equals($passwordBaru, $konfirmasiPw)) {
    $setFlash('danger', 'Konfirmasi password baru tidak cocok.');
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
    } elseif (property_exists($db, 'koneksi') && $db->koneksi instanceof PDO) {
        $pdo = $db->koneksi;
    }
}

if (!($pdo instanceof PDO)) {
    $setFlash('danger', 'Koneksi database gagal.');
    header('Location: ' . $redirectUrl);
    exit;
}

try {
    $stmt = $pdo->prepare('SELECT `id`, `password` FROM `users` WHERE `id` = :id LIMIT 1');
    $stmt->execute([':id' => $userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !is_string($user['password'] ?? null) || !password_verify($passwordLama, $user['password'])) {
        $setFlash('danger', 'Password saat ini tidak sesuai.');
        header('Location: ' . $redirectUrl);
        exit;
    }

    $hashBaru = password_hash($passwordBaru, PASSWORD_DEFAULT);
    $stmtUpd  = $pdo->prepare('UPDATE `users` SET `password` = :password WHERE `id` = :id');
    $stmtUpd->execute([
        ':password' => $hashBaru,
        ':id'       => $userId,
    ]);

    $setFlash('success', 'Password berhasil di ganti.');
} catch (Throwable $e) {
    $setFlash('danger', 'Gagal memperbarui password: ' . $e->getMessage());
}

header('Location: ' . $redirectUrl);
exit;