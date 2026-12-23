<?php

declare(strict_types=1);

$muatFilePertama = static function (array $kandidatFile): bool {
    foreach ($kandidatFile as $file) {
        if (is_string($file) && $file !== '' && is_file($file)) {
            require_once $file;
            return true;
        }
    }
    return false;
};

$muatFilePertama([
    __DIR__ . '/../../bantuan/token_keamanan.php',
    __DIR__ . '/../../bantuan/token.php',
    __DIR__ . '/../../bantuan/keamanan.php',
    __DIR__ . '/../../bantuan/csrf.php',
]);

$muatFilePertama([
    __DIR__ . '/../../bantuan/functions.php',
    __DIR__ . '/../../bantuan/fungsi.php',
]);

$muatFilePertama([
    __DIR__ . '/../konfigurasi/Database.php',
    __DIR__ . '/../../konfigurasi/Database.php',
    __DIR__ . '/../../pengolahan/konfigurasi/Database.php',
]);

$muatFilePertama([
    __DIR__ . '/../../perantara/PerantaraAutentikasi.php',
    __DIR__ . '/../../perantara/perantara_autentikasi.php',
]);

if (function_exists('mulaiSessionAman')) {
    mulaiSessionAman();
} elseif (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$setPesan = static function (string $tipe, string $teks): void {
    if (function_exists('setFlashPesan')) {
        setFlashPesan($tipe, $teks);
    } else {
        $_SESSION['flash_pesan'] = ['tipe' => $tipe, 'pesan' => $teks];
    }
};

$redirectDefault  = '../../../index.php?halaman=akun_pengguna';
$redirectInput    = isset($_POST['redirect_ke']) && is_string($_POST['redirect_ke']) ? trim($_POST['redirect_ke']) : '';
$halamanDiizinkan = [
    'beranda',
    'persetujuan_akun',
    'akun_pengguna',
    'akun_guru',
    'akun_wali_murid',
    'akun_kepala_sekolah',
    'siswa',
    'guru',
    'wali_murid',
    'kepala_sekolah',
    'kelas',
    'mata_pelajaran',
    'penugasan',
    'bobot_kkm',
    'laporan',
];

$redirectUrl = $redirectDefault;
if ($redirectInput !== '' && in_array($redirectInput, $halamanDiizinkan, true)) {
    $redirectUrl = '../../../index.php?halaman=' . $redirectInput;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $redirectUrl);
    exit;
}

$tokenPost = null;
foreach (['token_keamanan_form', 'csrf_token', 'token'] as $namaFieldToken) {
    if (isset($_POST[$namaFieldToken]) && is_string($_POST[$namaFieldToken])) {
        $tokenPost = $_POST[$namaFieldToken];
        break;
    }
}

$tokenValid = true;
if (function_exists('validasiTokenKeamanan')) {
    $tokenValid = (bool) validasiTokenKeamanan($tokenPost);
} elseif (function_exists('verifikasiTokenKeamanan')) {
    $tokenValid = (bool) verifikasiTokenKeamanan($tokenPost);
} elseif (function_exists('cekTokenKeamanan')) {
    $tokenValid = (bool) cekTokenKeamanan($tokenPost);
}

if (!$tokenValid) {
    $setPesan('danger', 'Token keamanan tidak valid. Silakan coba lagi.');
    header('Location: ' . $redirectUrl);
    exit;
}

$namaLengkap  = trim((string) ($_POST['nama_lengkap'] ?? ($_POST['nama_wali'] ?? ($_POST['nama'] ?? ''))));
$username     = trim((string) ($_POST['username'] ?? ($_POST['nis'] ?? ($_POST['nip'] ?? ($_POST['id_pengguna'] ?? '')))));
$passwordAwal = (string) ($_POST['password_awal'] ?? ($_POST['password'] ?? ''));
$roleTujuan   = strtolower(trim((string) ($_POST['role_tujuan'] ?? ($_POST['role'] ?? ($_POST['peran'] ?? '')))));

if (str_contains($roleTujuan, 'kepala')) {
    $roleTujuan = 'kepala_sekolah';
} elseif (str_contains($roleTujuan, 'wali')) {
    $roleTujuan = 'wali_murid';
} elseif (str_contains($roleTujuan, 'guru')) {
    $roleTujuan = 'guru';
}

if ($namaLengkap === '' || $username === '' || $passwordAwal === '') {
    $setPesan('danger', 'Peran, NIP/NIS (Username), Nama Lengkap, dan Password wajib diisi.');
    header('Location: ' . $redirectUrl);
    exit;
}

if (!preg_match('/^[a-zA-Z0-9_.-]{3,60}$/', $username)) {
    $setPesan('danger', 'Username / ID hanya boleh berisi huruf, angka, titik, strip, atau underscore (3-60 karakter).');
    header('Location: ' . $redirectUrl);
    exit;
}

if (strlen($passwordAwal) < 6) {
    $setPesan('danger', 'Password awal minimal 6 karakter.');
    header('Location: ' . $redirectUrl);
    exit;
}

if (!in_array($roleTujuan, ['guru', 'wali_murid', 'kepala_sekolah'], true)) {
    $setPesan('danger', 'Peran akun tidak valid.');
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
    $setPesan('danger', 'Koneksi database gagal.');
    header('Location: ' . $redirectUrl);
    exit;
}

try {
    $hashPassword = password_hash($passwordAwal, PASSWORD_DEFAULT);

    $stmtCari = $pdo->prepare('SELECT `id` FROM `users` WHERE LOWER(`username`) = LOWER(:username) LIMIT 1');
    $stmtCari->execute([':username' => $username]);
    $existingUserId = (int) ($stmtCari->fetchColumn() ?: 0);

    $pdo->beginTransaction();

    if ($existingUserId > 0) {
        $pdo->prepare(
            "UPDATE `users`
             SET `nama_lengkap` = :nama_lengkap,
                 `password` = :password_val,
                 `role` = :role_val,
                 `status_akun` = 'aktif',
                 `status_aktif` = 1
             WHERE `id` = :id"
        )->execute([
            ':nama_lengkap' => $namaLengkap,
            ':password_val' => $hashPassword,
            ':role_val'     => $roleTujuan,
            ':id'           => $existingUserId,
        ]);
        $userId = $existingUserId;
    } else {
        $pdo->prepare(
            "INSERT INTO `users` (`username`, `nama_lengkap`, `password`, `role`, `status_akun`, `status_aktif`)
             VALUES (:username, :nama_lengkap, :password_val, :role_val, 'aktif', 1)"
        )->execute([
            ':username'     => $username,
            ':nama_lengkap' => $namaLengkap,
            ':password_val' => $hashPassword,
            ':role_val'     => $roleTujuan,
        ]);
        $userId = (int) $pdo->lastInsertId();
    }

    if ($userId > 0) {
        $stmtRole = $pdo->prepare(
            'SELECT `id` FROM `roles` WHERE LOWER(TRIM(`nama_role`)) = LOWER(TRIM(:nama_role)) LIMIT 1'
        );
        $stmtRole->execute([':nama_role' => $roleTujuan]);
        $roleId = (int) ($stmtRole->fetchColumn() ?: 0);

        if ($roleId <= 0) {
            $keteranganRole = match ($roleTujuan) {
                'wali_murid'     => 'Akun Wali Murid',
                'kepala_sekolah' => 'Akun Kepala Sekolah',
                default          => 'Akun Guru',
            };
            $pdo->prepare('INSERT INTO `roles` (`nama_role`, `keterangan`) VALUES (:nama_role, :keterangan)')
                ->execute([
                    ':nama_role'  => $roleTujuan,
                    ':keterangan' => $keteranganRole,
                ]);
            $roleId = (int) $pdo->lastInsertId();
        }

        if ($roleId > 0) {
            $stmtCekUr = $pdo->prepare(
                'SELECT COUNT(*) FROM `user_roles` WHERE `user_id` = :user_id AND `role_id` = :role_id'
            );
            $stmtCekUr->execute([
                ':user_id' => $userId,
                ':role_id' => $roleId,
            ]);
            if ((int) $stmtCekUr->fetchColumn() === 0) {
                $pdo->prepare('INSERT INTO `user_roles` (`user_id`, `role_id`) VALUES (:user_id, :role_id)')
                    ->execute([
                        ':user_id' => $userId,
                        ':role_id' => $roleId,
                    ]);
            }
        }
    }

    if ($userId > 0 && $roleTujuan === 'wali_murid') {
        $stmtCekWm = $pdo->prepare('SELECT `id` FROM `wali_murid` WHERE `user_id` = :uid LIMIT 1');
        $stmtCekWm->execute([':uid' => $userId]);
        $wmId = (int) ($stmtCekWm->fetchColumn() ?: 0);

        if ($wmId > 0) {
            $pdo->prepare('UPDATE `wali_murid` SET `nama_wali` = :nama WHERE `id` = :id')
                ->execute([':nama' => $namaLengkap, ':id' => $wmId]);
        } else {
            $pdo->prepare('INSERT INTO `wali_murid` (`user_id`, `nama_wali`, `hubungan`) VALUES (:uid, :nama, :hubungan)')
                ->execute([
                    ':uid'      => $userId,
                    ':nama'     => $namaLengkap,
                    ':hubungan' => 'Wali',
                ]);
        }
    }

    $pdo->commit();

    $labelPeran = match ($roleTujuan) {
        'wali_murid'     => 'Wali Murid',
        'kepala_sekolah' => 'Kepala Sekolah',
        default          => 'Guru',
    };
    $setPesan('success', "Akun {$labelPeran} dengan username/ID \"{$username}\" berhasil disimpan.");
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $setPesan('danger', 'Gagal menyimpan akun: ' . $e->getMessage());
}

header('Location: ' . $redirectUrl);
exit;