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
    __DIR__ . '/../../konfigurasi/Database.php',
    __DIR__ . '/../../konfigurasi/database.php',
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

if (class_exists('PerantaraAutentikasi') && method_exists('PerantaraAutentikasi', 'wajibLogin')) {
    PerantaraAutentikasi::wajibLogin('../../../../login.php');
} elseif (empty($_SESSION['user_id'])) {
    header('Location: ../../../../login.php');
    exit;
}

$roleAktif = strtolower((string) ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? '')));
if ($roleAktif !== 'admin') {
    if (function_exists('setFlashPesan')) {
        setFlashPesan('danger', 'Akses ditolak. Hanya Admin yang dapat membuat akun.');
    }
    header('Location: ../../../../index.php?halaman=beranda');
    exit;
}

$redirectDefault  = '../../../../index.php?halaman=persetujuan_akun';
$redirectInput    = isset($_POST['redirect_ke']) && is_string($_POST['redirect_ke']) ? trim($_POST['redirect_ke']) : '';
$halamanDiizinkan = [
    'beranda',
    'persetujuan_akun',
    'akun_pengguna',
    'akun_guru',
    'akun_wali_murid',
    'siswa',
    'guru',
    'wali_murid',
    'kelas',
    'mata_pelajaran',
    'penugasan',
    'bobot_kkm',
    'laporan',
];

$redirectUrl = $redirectDefault;
if ($redirectInput !== '' && in_array($redirectInput, $halamanDiizinkan, true)) {
    $redirectUrl = '../../../../index.php?halaman=' . $redirectInput;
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
    if (function_exists('setFlashPesan')) {
        setFlashPesan('danger', 'Token keamanan tidak valid. Silakan coba lagi.');
    }
    header('Location: ' . $redirectUrl);
    exit;
}

$formatTanggalLahir = static function (string $tanggal): string {
    $bersih = trim($tanggal);
    if ($bersih === '') {
        return '';
    }

    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $bersih);
    if ($dt instanceof DateTimeImmutable) {
        return $dt->format('dmY');
    }

    $ts = strtotime($bersih);
    if ($ts !== false) {
        return date('dmY', $ts);
    }

    return preg_replace('/\D+/', '', $bersih) ?? '';
};

$namaLengkap  = trim((string) ($_POST['nama_lengkap'] ?? ''));
$username     = trim((string) ($_POST['username'] ?? ''));
$passwordAwal = (string) ($_POST['password_awal'] ?? '');
$tanggalLahir = trim((string) ($_POST['tanggal_lahir'] ?? ''));
$roleTujuan   = strtolower(trim((string) ($_POST['role_tujuan'] ?? '')));

if ($passwordAwal === '' && $tanggalLahir !== '') {
    $passwordAwal = $formatTanggalLahir($tanggalLahir);
}

if ($namaLengkap === '' || $username === '' || $passwordAwal === '') {
    if (function_exists('setFlashPesan')) {
        setFlashPesan('danger', 'Nama lengkap, username/NIP/NIS, dan password awal atau tanggal lahir wajib diisi.');
    }
    header('Location: ' . $redirectUrl);
    exit;
}

if (!preg_match('/^[a-zA-Z0-9_.-]{3,60}$/', $username)) {
    if (function_exists('setFlashPesan')) {
        setFlashPesan('danger', 'Username / NIP / NIS hanya boleh berisi huruf, angka, titik, strip, atau underscore (3-60 karakter).');
    }
    header('Location: ' . $redirectUrl);
    exit;
}

if (strlen($passwordAwal) < 6) {
    if (function_exists('setFlashPesan')) {
        setFlashPesan('danger', 'Password awal minimal 6 karakter (atau tanggal lahir 8 digit DDMMYYYY).');
    }
    header('Location: ' . $redirectUrl);
    exit;
}

if (!in_array($roleTujuan, ['guru', 'wali_murid'], true)) {
    if (function_exists('setFlashPesan')) {
        setFlashPesan('danger', 'Pilih peran akun yang valid (Guru atau Wali Murid).');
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
    } elseif (property_exists($db, 'koneksi') && $db->koneksi instanceof PDO) {
        $pdo = $db->koneksi;
    }
}

if (!($pdo instanceof PDO)) {
    if (function_exists('setFlashPesan')) {
        setFlashPesan('danger', 'Koneksi database gagal.');
    }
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
            $stmtInsertRole = $pdo->prepare(
                'INSERT INTO `roles` (`nama_role`, `keterangan`) VALUES (:nama_role, :keterangan)'
            );
            $stmtInsertRole->execute([
                ':nama_role'  => $roleTujuan,
                ':keterangan' => $roleTujuan === 'wali_murid' ? 'Akun Wali Murid' : 'Akun Guru',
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

    if ($userId > 0 && $roleTujuan === 'guru' && $adaTabel($pdo, 'guru')) {
        $kolomGuru  = $ambilKolom($pdo, 'guru');
        $nipBersih  = preg_replace('/_\d+$/', '', $username);
        $nipBersih  = is_string($nipBersih) && $nipBersih !== '' ? $nipBersih : $username;
        $jkInput    = strtoupper(trim((string) ($_POST['jenis_kelamin'] ?? 'L')));
        $jkValid    = in_array($jkInput, ['L', 'P'], true) ? $jkInput : 'L';
        $mapelInput = trim((string) ($_POST['mata_pelajaran'] ?? ''));

        $stmtCekGuru = $pdo->prepare(
            'SELECT `id` FROM `guru` WHERE `user_id` = :user_id OR (`nip` <> \'\' AND `nip` = :nip) LIMIT 1'
        );
        $stmtCekGuru->execute([':user_id' => $userId, ':nip' => $nipBersih]);
        $guruIdAda = (int) ($stmtCekGuru->fetchColumn() ?: 0);

        if ($guruIdAda > 0) {
            $setGuru    = [];
            $paramsGuru = [':id' => $guruIdAda];
            if (in_array('user_id', $kolomGuru, true)) {
                $setGuru[]            = '`user_id` = :user_id';
                $paramsGuru[':user_id'] = $userId;
            }
            if (in_array('nip', $kolomGuru, true)) {
                $setGuru[]        = '`nip` = :nip';
                $paramsGuru[':nip'] = $nipBersih;
            }
            if (in_array('nama_guru', $kolomGuru, true)) {
                $setGuru[]              = '`nama_guru` = :nama_guru';
                $paramsGuru[':nama_guru'] = $namaLengkap;
            }
            if ($mapelInput !== '' && in_array('mata_pelajaran', $kolomGuru, true)) {
                $setGuru[]                   = '`mata_pelajaran` = :mata_pelajaran';
                $paramsGuru[':mata_pelajaran'] = $mapelInput;
            }
            if ($setGuru !== []) {
                $pdo->prepare('UPDATE `guru` SET ' . implode(', ', $setGuru) . ' WHERE `id` = :id')
                    ->execute($paramsGuru);
            }
        } else {
            $kolGuruInsert   = [];
            $nilaiGuruInsert = [];
            if (in_array('user_id', $kolomGuru, true)) {
                $kolGuruInsert[]            = 'user_id';
                $nilaiGuruInsert[':user_id'] = $userId;
            }
            if (in_array('nip', $kolomGuru, true)) {
                $kolGuruInsert[]        = 'nip';
                $nilaiGuruInsert[':nip'] = $nipBersih;
            }
            if (in_array('nama_guru', $kolomGuru, true)) {
                $kolGuruInsert[]              = 'nama_guru';
                $nilaiGuruInsert[':nama_guru'] = $namaLengkap;
            }
            if (in_array('mata_pelajaran', $kolomGuru, true)) {
                $kolGuruInsert[]                   = 'mata_pelajaran';
                $nilaiGuruInsert[':mata_pelajaran'] = $mapelInput !== '' ? $mapelInput : null;
            }
            if (in_array('jenis_kelamin', $kolomGuru, true)) {
                $kolGuruInsert[]                  = 'jenis_kelamin';
                $nilaiGuruInsert[':jenis_kelamin'] = $jkValid;
            }
            if (in_array('status_aktif', $kolomGuru, true)) {
                $kolGuruInsert[]                 = 'status_aktif';
                $nilaiGuruInsert[':status_aktif'] = 1;
            }
            if ($kolGuruInsert !== []) {
                $placeholdersGuru = array_map(static fn(string $c): string => ':' . $c, $kolGuruInsert);
                $sqlInsertGuru    = sprintf(
                    'INSERT INTO `guru` (%s) VALUES (%s)',
                    implode(', ', array_map(static fn(string $c): string => "`{$c}`", $kolGuruInsert)),
                    implode(', ', $placeholdersGuru)
                );
                $pdo->prepare($sqlInsertGuru)->execute($nilaiGuruInsert);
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
                $pdo->prepare("INSERT INTO `wali_murid` (`user_id`, `{$namaKolomWm}`) VALUES (:uid, :nama)")
                    ->execute([':uid' => $userId, ':nama' => $namaLengkap]);
            }
        }
    }

    $pdo->commit();

    if (function_exists('setFlashPesan')) {
        $labelPeran = $roleTujuan === 'wali_murid' ? 'Wali Murid' : 'Guru';
        setFlashPesan(
            'success',
            "Akun {$labelPeran} dengan username/ID \"{$username}\" berhasil disimpan (password awal: {$passwordAwal})."
        );
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if (function_exists('setFlashPesan')) {
        setFlashPesan('danger', 'Gagal menyimpan akun: ' . $e->getMessage());
    }
}

header('Location: ' . $redirectUrl);
exit;