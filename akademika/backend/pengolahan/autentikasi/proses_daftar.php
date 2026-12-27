<?php

declare(strict_types=1);

require_once __DIR__ . '/../bantuan/token_keamanan.php';
require_once __DIR__ . '/../bantuan/functions.php';
require_once __DIR__ . '/../konfigurasi/Database.php';

if (function_exists('mulaiSessionAman')) {
    mulaiSessionAman();
} elseif (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$loginUrl = '../../../login.php';
$daftarUrl = '../../../frontend/halaman/daftar_akun/index.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $daftarUrl);
    exit;
}

$tokenValid = true;
if (function_exists('validasiTokenKeamanan')) {
    $ref = new ReflectionFunction('validasiTokenKeamanan');
    if ($ref->getNumberOfRequiredParameters() === 0) {
        $tokenValid = (bool) validasiTokenKeamanan();
    } else {
        $kandidatToken = [
            $_POST['csrf_token'] ?? null,
            $_POST['token_keamanan'] ?? null,
            $_POST['token'] ?? null,
        ];
        $tokenValid = false;
        foreach ($kandidatToken as $t) {
            if (is_string($t) && $t !== '' && validasiTokenKeamanan($t)) {
                $tokenValid = true;
                break;
            }
        }
    }
}

if (!$tokenValid) {
    if (function_exists('setFlashPesan')) {
        setFlashPesan('danger', 'Token keamanan tidak valid. Silakan muat ulang halaman pendaftaran.');
    }
    header('Location: ' . $daftarUrl);
    exit;
}

$namaLengkap   = trim((string) ($_POST['nama_lengkap'] ?? ''));
$username      = trim((string) ($_POST['username'] ?? ''));
$password      = (string) ($_POST['password'] ?? '');
$konfirmasi    = (string) ($_POST['konfirmasi_password'] ?? '');
$roleDiajukan  = (string) ($_POST['role'] ?? '');
$roleDiizinkan = ['guru', 'wali_murid'];

$_SESSION['form_daftar_lama'] = [
    'nama_lengkap' => $namaLengkap,
    'username'     => $username,
    'role'         => $roleDiajukan,
];

if ($namaLengkap === '' || $username === '' || $password === '') {
    setFlashPesan('danger', 'Nama lengkap, username, dan password wajib diisi.');
    header('Location: ' . $daftarUrl);
    exit;
}

if (!preg_match('/^[a-zA-Z0-9._-]{4,30}$/', $username)) {
    $_SESSION['error_username_daftar'] = 'Username harus 4–30 karakter (huruf, angka, titik, underscore, atau strip).';
    setFlashPesan('danger', 'Format username belum sesuai.');
    header('Location: ' . $daftarUrl);
    exit;
}

if (strlen($password) < 6) {
    setFlashPesan('danger', 'Password minimal 6 karakter.');
    header('Location: ' . $daftarUrl);
    exit;
}

if ($password !== $konfirmasi) {
    setFlashPesan('danger', 'Konfirmasi password tidak cocok.');
    header('Location: ' . $daftarUrl);
    exit;
}

if (!in_array($roleDiajukan, $roleDiizinkan, true)) {
    setFlashPesan('danger', 'Silakan pilih peran yang diajukan.');
    header('Location: ' . $daftarUrl);
    exit;
}

$db = new Database();
$pdo = $db->getKoneksi();

$cekUser = $pdo->prepare('SELECT id FROM users WHERE LOWER(username) = LOWER(:username) LIMIT 1');
$cekUser->execute(['username' => $username]);

if ($cekUser->fetch(PDO::FETCH_ASSOC)) {
    $_SESSION['error_username_daftar'] = 'Username "' . $username . '" sudah digunakan. Silakan ganti username lain.';
    setFlashPesan('danger', 'Username "' . $username . '" sudah ada. Gunakan username yang berbeda.');
    header('Location: ' . $daftarUrl);
    exit;
}

$pdo->beginTransaction();
try {
    $stmtInsert = $pdo->prepare(
        'INSERT INTO users (nama_lengkap, username, password, status_akun)
         VALUES (:nama_lengkap, :username, :password, :status_akun)'
    );
    $stmtInsert->execute([
        'nama_lengkap' => $namaLengkap,
        'username'     => $username,
        'password'     => password_hash($password, PASSWORD_DEFAULT),
        'status_akun'  => 'menunggu',
    ]);

    $userIdBaru = (int) $pdo->lastInsertId();

    $cekTabelRole = $pdo->query("SHOW TABLES LIKE 'user_roles'");
    if ($cekTabelRole && $cekTabelRole->fetchColumn()) {
        $stmtRole = $pdo->prepare(
            'INSERT INTO user_roles (user_id, role) VALUES (:user_id, :role)'
        );
        $stmtRole->execute([
            'user_id' => $userIdBaru,
            'role'    => $roleDiajukan,
        ]);
    }

    $pdo->commit();
    unset($_SESSION['form_daftar_lama'], $_SESSION['error_username_daftar']);

    setFlashPesan(
        'success',
        'Pendaftaran berhasil. Akun Anda berstatus menunggu persetujuan (ACC) dari admin.'
    );
    header('Location: ' . $loginUrl);
    exit;
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($e->getCode() === '23000') {
        $_SESSION['error_username_daftar'] = 'Username "' . $username . '" sudah terdaftar. Gunakan username lain.';
        setFlashPesan('danger', 'Username "' . $username . '" sudah digunakan.');
    } else {
        setFlashPesan('danger', 'Gagal menyimpan pendaftaran. Silakan coba lagi.');
    }
    header('Location: ' . $daftarUrl);
    exit;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    setFlashPesan('danger', 'Terjadi kesalahan saat memproses pendaftaran.');
    header('Location: ' . $daftarUrl);
    exit;
}