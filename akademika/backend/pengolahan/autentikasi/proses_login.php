<?php

declare(strict_types=1);

require_once __DIR__ . '/../bantuan/token_keamanan.php';
require_once __DIR__ . '/../bantuan/validasi.php';
require_once __DIR__ . '/../bantuan/functions.php';
require_once __DIR__ . '/../konfigurasi/Database.php';
require_once __DIR__ . '/../kelas/LogAktivitas.php';

mulaiSessionAman();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectKe('../../../index.php?halaman=guru');
}

$token = $_POST['token_keamanan_form'] ?? null;
if (!validasiTokenKeamanan(is_string($token) ? $token : null)) {
    setFlashPesan('danger', 'Token keamanan form tidak valid.');
    redirectKe('../../../index.php?halaman=guru');
}

$idGuru = isset($_POST['id']) ? (int) $_POST['id'] : 0;
if ($idGuru <= 0) {
    setFlashPesan('danger', 'Data guru tidak valid.');
    redirectKe('../../../index.php?halaman=guru');
}

$db  = new Database();
$pdo = $db->getKoneksi();

try {
    $pdo->beginTransaction();

    // 1. Ambil data guru (termasuk user_id atau nip jika ada)
    $stmtGuru = $pdo->prepare('SELECT * FROM `guru` WHERE `id` = :id LIMIT 1');
    $stmtGuru->execute([':id' => $idGuru]);
    $guru = $stmtGuru->fetch(PDO::FETCH_ASSOC);

    if (!$guru) {
        $pdo->rollBack();
        setFlashPesan('warning', 'Data guru tidak ditemukan.');
        redirectKe('../../../index.php?halaman=guru');
    }

    $userId = isset($guru['user_id']) && $guru['user_id'] !== null ? (int) $guru['user_id'] : 0;
    $nip    = trim((string) ($guru['nip'] ?? ''));

    // Jika kolom user_id belum terisi di tabel guru, coba cocokkan dari username/NIP di tabel users
    if ($userId <= 0 && $nip !== '') {
        $stmtCariUser = $pdo->prepare('SELECT `id`, `username` FROM `users` WHERE `username` = :nip LIMIT 1');
        $stmtCariUser->execute([':nip' => $nip]);
        $rowUser = $stmtCariUser->fetch(PDO::FETCH_ASSOC);
        if ($rowUser) {
            $userId = (int) $rowUser['id'];
        }
    }

    // 2. Hapus baris profil guru
    $stmtHapusGuru = $pdo->prepare('DELETE FROM `guru` WHERE `id` = :id');
    $stmtHapusGuru->execute([':id' => $idGuru]);

    // 3. Hapus akun login terkait (kecuali akun utama admin id = 1)
    if ($userId > 0 && $userId !== 1) {
        // Jika ada tabel relasi peran (misal user_roles), hapus dulu agar tidak bentrok foreign key
        $cekUserRoles = $pdo->query("SHOW TABLES LIKE 'user_roles'");
        if ($cekUserRoles && $cekUserRoles->fetchColumn()) {
            $stmtRole = $pdo->prepare('DELETE FROM `user_roles` WHERE `user_id` = :user_id');
            $stmtRole->execute([':user_id' => $userId]);
        }

        // Pastikan user tersebut bukan admin sebelum menghapus akunnya
        $stmtCekAdmin = $pdo->prepare(
            "SELECT COUNT(*) FROM `user_roles` ur
             JOIN `roles` r ON r.`id` = ur.`role_id`
             WHERE ur.`user_id` = :user_id AND LOWER(r.`nama_role`) = 'admin'"
        );
        $cekTabelPeran = $pdo->query("SHOW TABLES LIKE 'roles'");
        $isAdmin = false;
        if ($cekUserRoles && $cekUserRoles->fetchColumn() && $cekTabelPeran && $cekTabelPeran->fetchColumn()) {
            $stmtCekAdmin->execute([':user_id' => $userId]);
            $isAdmin = (int) $stmtCekAdmin->fetchColumn() > 0;
        }

        if (!$isAdmin) {
            $stmtHapusUser = $pdo->prepare('DELETE FROM `users` WHERE `id` = :id');
            $stmtHapusUser->execute([':id' => $userId]);
        }
    }

    $pdo->commit();

    $logModel = new LogAktivitas($pdo);
    $logModel->catat(
        isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null,
        (string) ($_SESSION['nama_lengkap'] ?? 'Admin'),
        (string) ($_SESSION['role_aktif'] ?? 'admin'),
        'HAPUS_GURU',
        'Menghapus data guru ID ' . $idGuru . ($userId > 0 ? ' beserta akun user ID ' . $userId : ''),
        $nip !== '' ? $nip : (string) $idGuru
    );

    setFlashPesan('success', 'Data guru dan akun terkait berhasil dihapus.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    setFlashPesan('danger', 'Gagal menghapus data guru: ' . $e->getMessage());
}

redirectKe('../../../index.php?halaman=guru');