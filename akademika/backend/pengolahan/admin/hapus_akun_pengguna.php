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
    __DIR__ . '/../../bantuan/token.php',
    __DIR__ . '/../../bantuan/keamanan.php',
    __DIR__ . '/../../bantuan/csrf.php',
]);

$muatFile([
    __DIR__ . '/../../bantuan/functions.php',
    __DIR__ . '/../../bantuan/fungsi.php',
]);

$muatFile([
    __DIR__ . '/../konfigurasi/Database.php',
    __DIR__ . '/../../konfigurasi/Database.php',
]);

$muatFile([
    __DIR__ . '/../../perantara/PerantaraAutentikasi.php',
    __DIR__ . '/../../perantara/perantara_autentikasi.php',
]);

if (function_exists('mulaiSessionAman')) {
    mulaiSessionAman();
} elseif (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$redirectUrl = '../../../index.php?halaman=akun_pengguna';

$kembali = static function (string $url) use ($redirectUrl): void {
    $tujuan = $url !== '' ? $url : $redirectUrl;
    if (!headers_sent()) {
        header('Location: ' . $tujuan);
        exit;
    }
    echo '<script>window.location.href=' . json_encode($tujuan) . ';</script>';
    exit;
};

if (empty($_SESSION['user_id'])) {
    header('Location: ../../../login.php');
    exit;
}

$roleAktif = strtolower((string) ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? '')));
if ($roleAktif !== 'admin') {
    if (function_exists('setFlashPesan')) {
        setFlashPesan('danger', 'Akses ditolak. Hanya Admin yang dapat menghapus akun.');
    }
    $kembali('../../../index.php?halaman=beranda');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $kembali($redirectUrl);
}

$tokenPost = isset($_POST['token_keamanan_form']) && is_string($_POST['token_keamanan_form'])
    ? $_POST['token_keamanan_form']
    : null;

if (function_exists('validasiTokenKeamanan') && !validasiTokenKeamanan($tokenPost)) {
    if (function_exists('setFlashPesan')) {
        setFlashPesan('danger', 'Token keamanan form tidak valid. Silakan muat ulang halaman.');
    }
    $kembali($redirectUrl);
}

$idAkun = (int) ($_POST['id'] ?? 0);
if ($idAkun <= 0) {
    if (function_exists('setFlashPesan')) {
        setFlashPesan('danger', 'ID akun tidak valid untuk dihapus.');
    }
    $kembali($redirectUrl);
}

$adaTabel = static function (PDO $dbConn, string $tabel): bool {
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $tabel)) {
        return false;
    }
    $stmt = $dbConn->query('SHOW TABLES LIKE ' . $dbConn->quote($tabel));
    return (bool) ($stmt && $stmt->fetchColumn());
};

if (!class_exists('Database')) {
    if (function_exists('setFlashPesan')) {
        setFlashPesan('danger', 'Kelas Database tidak ditemukan.');
    }
    $kembali($redirectUrl);
}

try {
    $db  = new Database();
    $pdo = method_exists($db, 'getKoneksi') ? $db->getKoneksi() : null;
    if (!($pdo instanceof PDO)) {
        throw new RuntimeException('Koneksi PDO tidak tersedia.');
    }

    $pdo->beginTransaction();

    if ($adaTabel($pdo, 'wali_murid')) {
        $stmtDelWm = $pdo->prepare('DELETE FROM `wali_murid` WHERE `user_id` = :uid');
        $stmtDelWm->execute([':uid' => $idAkun]);
    }

    if ($adaTabel($pdo, 'user_roles')) {
        $stmtDelUr = $pdo->prepare('DELETE FROM `user_roles` WHERE `user_id` = :uid');
        $stmtDelUr->execute([':uid' => $idAkun]);
    }

    if ($adaTabel($pdo, 'users')) {
        $stmtDelUser = $pdo->prepare('DELETE FROM `users` WHERE `id` = :id');
        $stmtDelUser->execute([':id' => $idAkun]);
    }

    $pdo->commit();

    if (function_exists('setFlashPesan')) {
        setFlashPesan('success', 'Data akun berhasil dihapus.');
    }
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if (function_exists('setFlashPesan')) {
        setFlashPesan('danger', 'Gagal menghapus akun: ' . $e->getMessage());
    }
}

$kembali($redirectUrl);