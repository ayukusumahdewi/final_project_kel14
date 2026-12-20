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
$roleTujuan   = strtolower(trim((string) ($_POST['role_tujuan'] ?? ($_POST['role'] ?? ($_POST['peran'] ?? 'wali_murid')))));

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

$ambilKolom = static function (PDO $dbConn, string $tabel): array {
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $tabel)) {
        return [];
    }
    $kolom = [];
    $stmt  = $dbConn->query("SHOW COLUMNS FROM `{$tabel}`");
    if ($stmt) {
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            if (!empty($row['Field'])) {
                $kolom[] = (string) $row['Field'];
            }
        }
    }
    return $kolom;
};

$adaTabel = static function (PDO $dbConn, string $tabel): bool {
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $tabel)) {
        return false;
    }
    $stmt = $dbConn->query("SHOW TABLES LIKE " . $dbConn->quote($tabel));
    return (bool) ($stmt && $stmt->fetchColumn());
};

try {
    if (!$adaTabel($pdo, 'users')) {
        throw new RuntimeException('Tabel users belum tersedia di database.');
    }

    $kolomUsers    = $ambilKolom($pdo, 'users');
    $kolomPassword = in_array('password', $kolomUsers, true)
        ? 'password'
        : (in_array('password_hash', $kolomUsers, true) ? 'password_hash' : 'kata_sandi');
    $kolomNama     = in_array('nama_lengkap', $kolomUsers, true)
        ? 'nama_lengkap'
        : (in_array('nama', $kolomUsers, true) ? 'nama' : 'full_name');
    $hashPassword  = password_hash($passwordAwal, PASSWORD_DEFAULT);

    $stmtCari = $pdo->prepare('SELECT `id` FROM `users` WHERE LOWER(`username`) = LOWER(:username) LIMIT 1');
    $stmtCari->execute([':username' => $username]);
    $existingUserId = (int) ($stmtCari->fetchColumn() ?: 0);

    $pdo->beginTransaction();

    if ($existingUserId > 0) {
        $setBagian    = ["`{$kolomNama}` = :nama_lengkap", "`{$kolomPassword}` = :password_val"];
        $paramsUpdate = [
            ':nama_lengkap' => $namaLengkap,
            ':password_val' => $hashPassword,
            ':id'           => $existingUserId,
        ];

        if (in_array('role', $kolomUsers, true)) {
            $setBagian[]                 = '`role` = :role_val';
            $paramsUpdate[':role_val'] = $roleTujuan;
        }
        if (in_array('status_akun', $kolomUsers, true)) {
            $setBagian[] = "`status_akun` = 'aktif'";
        }
        if (in_array('status_aktif', $kolomUsers, true)) {
            $setBagian[] = '`status_aktif` = 1';
        }

        $pdo->prepare('UPDATE `users` SET ' . implode(', ', $setBagian) . ' WHERE `id` = :id')
            ->execute($paramsUpdate);
        $userId = $existingUserId;
    } else {
        $kolomInsert = ['username', $kolomNama, $kolomPassword];
        $nilaiInsert = [
            ':username'          => $username,
            ':' . $kolomNama     => $namaLengkap,
            ':' . $kolomPassword => $hashPassword,
        ];

        if (in_array('role', $kolomUsers, true)) {
            $kolomInsert[]       = 'role';
            $nilaiInsert[':role'] = $roleTujuan;
        }
        if (in_array('status_akun', $kolomUsers, true)) {
            $kolomInsert[]             = 'status_akun';
            $nilaiInsert[':status_akun'] = 'aktif';
        }
        if (in_array('status_aktif', $kolomUsers, true)) {
            $kolomInsert[]              = 'status_aktif';
            $nilaiInsert[':status_aktif'] = 1;
        }

        $placeholders = array_map(static fn(string $c): string => ':' . $c, $kolomInsert);
        $sqlInsert    = sprintf(
            'INSERT INTO `users` (%s) VALUES (%s)',
            implode(', ', array_map(static fn(string $c): string => "`{$c}`", $kolomInsert)),
            implode(', ', $placeholders)
        );
        $pdo->prepare($sqlInsert)->execute($nilaiInsert);
        $userId = (int) $pdo->lastInsertId();
    }

    if ($userId > 0 && $adaTabel($pdo, 'user_roles') && $adaTabel($pdo, 'roles')) {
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
            $stmtInsertRole = $pdo->prepare(
                'INSERT INTO `roles` (`nama_role`, `keterangan`) VALUES (:nama_role, :keterangan)'
            );
            $stmtInsertRole->execute([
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

    if ($userId > 0 && $roleTujuan === 'wali_murid' && $adaTabel($pdo, 'wali_murid')) {
        $kolomWm = $ambilKolom($pdo, 'wali_murid');
        if (in_array('user_id', $kolomWm, true)) {
            $stmtCekWm = $pdo->prepare('SELECT `id` FROM `wali_murid` WHERE `user_id` = :uid LIMIT 1');
            $stmtCekWm->execute([':uid' => $userId]);
            $wmId = (int) ($stmtCekWm->fetchColumn() ?: 0);

            $namaKolomWm = in_array('nama_wali', $kolomWm, true)
                ? 'nama_wali'
                : (in_array('nama_lengkap', $kolomWm, true) ? 'nama_lengkap' : (in_array('nama', $kolomWm, true) ? 'nama' : null));

            if ($wmId > 0 && $namaKolomWm !== null) {
                $pdo->prepare("UPDATE `wali_murid` SET `{$namaKolomWm}` = :nama WHERE `id` = :id")
                    ->execute([':nama' => $namaLengkap, ':id' => $wmId]);
            } elseif ($namaKolomWm !== null) {
                $colsWm   = ['user_id', $namaKolomWm];
                $paramsWm = [':uid', ':nama'];
                $valsWm   = [':uid' => $userId, ':nama' => $namaLengkap];

                if (in_array('hubungan', $kolomWm, true)) {
                    $colsWm[]             = 'hubungan';
                    $paramsWm[]           = ':hubungan';
                    $valsWm[':hubungan'] = 'Wali';
                }

                $sqlWm = sprintf(
                    'INSERT INTO `wali_murid` (%s) VALUES (%s)',
                    implode(', ', array_map(static fn(string $c): string => "`{$c}`", $colsWm)),
                    implode(', ', $paramsWm)
                );
                $pdo->prepare($sqlWm)->execute($valsWm);
            }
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