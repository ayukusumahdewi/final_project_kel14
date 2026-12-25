<?php

declare(strict_types=1);

require_once __DIR__ . '/../../bantuan/token_keamanan.php';
require_once __DIR__ . '/../../bantuan/functions.php';
require_once __DIR__ . '/../../konfigurasi/Database.php';
require_once __DIR__ . '/../../perantara/PerantaraAutentikasi.php';

mulaiSessionAman();

if (method_exists('PerantaraAutentikasi', 'wajibLogin')) {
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

    $kolomUsers = $ambilKolom($pdo, 'users');

    $kolomPassword = 'password';
    foreach (['password', 'password_hash', 'kata_sandi'] as $kandidatPw) {
        if (in_array($kandidatPw, $kolomUsers, true)) {
            $kolomPassword = $kandidatPw;
            break;
        }
    }

    $kolomNama = 'nama_lengkap';
    foreach (['nama_lengkap', 'nama', 'full_name'] as $kandidatNama) {
        if (in_array($kandidatNama, $kolomUsers, true)) {
            $kolomNama = $kandidatNama;
            break;
        }
    }

    $hashPassword = password_hash($passwordAwal, PASSWORD_DEFAULT);

    $stmtCari = $pdo->prepare('SELECT `id` FROM `users` WHERE LOWER(`username`) = LOWER(:username) LIMIT 1');
    $stmtCari->execute(['username' => $username]);
    $existingUserId = (int) ($stmtCari->fetchColumn() ?: 0);

    $pdo->beginTransaction();

    if ($existingUserId > 0) {
        $setBagian = [
            "`{$kolomNama}` = :nama_lengkap",
            "`{$kolomPassword}` = :password_val",
        ];
        $paramsUpdate = [
            'nama_lengkap' => $namaLengkap,
            'password_val' => $hashPassword,
            'id'           => $existingUserId,
        ];

        if (in_array('status_akun', $kolomUsers, true)) {
            $setBagian[] = "`status_akun` = 'aktif'";
        } elseif (in_array('status', $kolomUsers, true)) {
            $setBagian[] = "`status` = 'aktif'";
        }

        if (in_array('role', $kolomUsers, true)) {
            $setBagian[]              = '`role` = :role_val';
            $paramsUpdate['role_val'] = $roleTujuan;
        } elseif (in_array('peran', $kolomUsers, true)) {
            $setBagian[]              = '`peran` = :role_val';
            $paramsUpdate['role_val'] = $roleTujuan;
        }

        $sqlUpdate = 'UPDATE `users` SET ' . implode(', ', $setBagian) . ' WHERE `id` = :id';
        $stmtUpd   = $pdo->prepare($sqlUpdate);
        $stmtUpd->execute($paramsUpdate);
        $userId = $existingUserId;
    } else {
        $kolomInsert = ['username', $kolomNama, $kolomPassword];
        $nilaiInsert = [
            'username'     => $username,
            $kolomNama     => $namaLengkap,
            $kolomPassword => $hashPassword,
        ];

        if (in_array('status_akun', $kolomUsers, true)) {
            $kolomInsert[]              = 'status_akun';
            $nilaiInsert['status_akun'] = 'aktif';
        } elseif (in_array('status', $kolomUsers, true)) {
            $kolomInsert[]         = 'status';
            $nilaiInsert['status'] = 'aktif';
        }

        if (in_array('role', $kolomUsers, true)) {
            $kolomInsert[]     = 'role';
            $nilaiInsert['role'] = $roleTujuan;
        } elseif (in_array('peran', $kolomUsers, true)) {
            $kolomInsert[]      = 'peran';
            $nilaiInsert['peran'] = $roleTujuan;
        }

        $placeholders = array_map(static fn(string $col): string => ':' . $col, $kolomInsert);
        $sqlInsert    = sprintf(
            'INSERT INTO `users` (%s) VALUES (%s)',
            implode(', ', array_map(static fn(string $c): string => "`{$c}`", $kolomInsert)),
            implode(', ', $placeholders)
        );

        $stmtUser = $pdo->prepare($sqlInsert);
        $stmtUser->execute($nilaiInsert);
        $userId = (int) $pdo->lastInsertId();
    }

    // Sinkronisasi peran ke tabel user_roles bila tersedia
    if ($userId > 0 && $adaTabel($pdo, 'user_roles')) {
        $kolomUr = $ambilKolom($pdo, 'user_roles');
        if (in_array('user_id', $kolomUr, true)) {
            $kolomPeranUr = null;
            foreach (['role', 'nama_role', 'peran', 'role_name'] as $kRole) {
                if (in_array($kRole, $kolomUr, true)) {
                    $kolomPeranUr = $kRole;
                    break;
                }
            }

            if ($kolomPeranUr !== null) {
                $stmtCekUr = $pdo->prepare(
                    "SELECT COUNT(*) FROM `user_roles` WHERE `user_id` = :uid AND LOWER(`{$kolomPeranUr}`) = LOWER(:role_val)"
                );
                $stmtCekUr->execute([
                    'uid'      => $userId,
                    'role_val' => $roleTujuan,
                ]);
                if ((int) $stmtCekUr->fetchColumn() === 0) {
                    $stmtUr = $pdo->prepare(
                        "INSERT INTO `user_roles` (`user_id`, `{$kolomPeranUr}`) VALUES (:user_id, :role_val)"
                    );
                    $stmtUr->execute([
                        'user_id'  => $userId,
                        'role_val' => $roleTujuan,
                    ]);
                }
            } elseif (in_array('role_id', $kolomUr, true) && $adaTabel($pdo, 'roles')) {
                $kolomRoles = $ambilKolom($pdo, 'roles');
                $kolomNamaR = null;
                foreach (['nama_role', 'role', 'nama', 'peran'] as $kNamaR) {
                    if (in_array($kNamaR, $kolomRoles, true)) {
                        $kolomNamaR = $kNamaR;
                        break;
                    }
                }
                if ($kolomNamaR !== null) {
                    $stmtCariRole = $pdo->prepare(
                        "SELECT `id` FROM `roles` WHERE LOWER(`{$kolomNamaR}`) = LOWER(:role_val) LIMIT 1"
                    );
                    $stmtCariRole->execute(['role_val' => $roleTujuan]);
                    $roleId = (int) ($stmtCariRole->fetchColumn() ?: 0);
                    if ($roleId > 0) {
                        $stmtCekUr = $pdo->prepare(
                            'SELECT COUNT(*) FROM `user_roles` WHERE `user_id` = :uid AND `role_id` = :role_id'
                        );
                        $stmtCekUr->execute([
                            'uid'     => $userId,
                            'role_id' => $roleId,
                        ]);
                        if ((int) $stmtCekUr->fetchColumn() === 0) {
                            $stmtUr = $pdo->prepare(
                                'INSERT INTO `user_roles` (`user_id`, `role_id`) VALUES (:user_id, :role_id)'
                            );
                            $stmtUr->execute([
                                'user_id' => $userId,
                                'role_id' => $roleId,
                            ]);
                        }
                    }
                }
            }
        }
    }

    // Sinkronisasi otomatis ke tabel `guru` saat peran yang dibuat adalah `guru`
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
        $stmtCekGuru->execute([
            'user_id' => $userId,
            'nip'     => $nipBersih,
        ]);
        $guruIdAda = (int) ($stmtCekGuru->fetchColumn() ?: 0);

        if ($guruIdAda > 0) {
            $setGuru    = [];
            $paramsGuru = ['id' => $guruIdAda];

            if (in_array('user_id', $kolomGuru, true)) {
                $setGuru[]           = '`user_id` = :user_id';
                $paramsGuru['user_id'] = $userId;
            }
            if (in_array('nip', $kolomGuru, true)) {
                $setGuru[]       = '`nip` = :nip';
                $paramsGuru['nip'] = $nipBersih;
            }
            if (in_array('nama_guru', $kolomGuru, true)) {
                $setGuru[]             = '`nama_guru` = :nama_guru';
                $paramsGuru['nama_guru'] = $namaLengkap;
            }
            if ($mapelInput !== '' && in_array('mata_pelajaran', $kolomGuru, true)) {
                $setGuru[]                  = '`mata_pelajaran` = :mata_pelajaran';
                $paramsGuru['mata_pelajaran'] = $mapelInput;
            }

            if ($setGuru !== []) {
                $stmtUpdGuru = $pdo->prepare('UPDATE `guru` SET ' . implode(', ', $setGuru) . ' WHERE `id` = :id');
                $stmtUpdGuru->execute($paramsGuru);
            }
        } else {
            $kolGuruInsert   = [];
            $nilaiGuruInsert = [];

            if (in_array('user_id', $kolomGuru, true)) {
                $kolGuruInsert[]           = 'user_id';
                $nilaiGuruInsert['user_id'] = $userId;
            }
            if (in_array('nip', $kolomGuru, true)) {
                $kolGuruInsert[]       = 'nip';
                $nilaiGuruInsert['nip'] = $nipBersih;
            }
            if (in_array('nama_guru', $kolomGuru, true)) {
                $kolGuruInsert[]             = 'nama_guru';
                $nilaiGuruInsert['nama_guru'] = $namaLengkap;
            }
            if (in_array('mata_pelajaran', $kolomGuru, true)) {
                $kolGuruInsert[]                  = 'mata_pelajaran';
                $nilaiGuruInsert['mata_pelajaran'] = $mapelInput !== '' ? $mapelInput : null;
            }
            if (in_array('jenis_kelamin', $kolomGuru, true)) {
                $kolGuruInsert[]                 = 'jenis_kelamin';
                $nilaiGuruInsert['jenis_kelamin'] = $jkValid;
            }
            if (in_array('status_aktif', $kolomGuru, true)) {
                $kolGuruInsert[]                = 'status_aktif';
                $nilaiGuruInsert['status_aktif'] = 1;
            }

            if ($kolGuruInsert !== []) {
                $placeholdersGuru = array_map(static fn(string $c): string => ':' . $c, $kolGuruInsert);
                $sqlInsertGuru    = sprintf(
                    'INSERT INTO `guru` (%s) VALUES (%s)',
                    implode(', ', array_map(static fn(string $c): string => "`{$c}`", $kolGuruInsert)),
                    implode(', ', $placeholdersGuru)
                );
                $stmtInsGuru = $pdo->prepare($sqlInsertGuru);
                $stmtInsGuru->execute($nilaiGuruInsert);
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