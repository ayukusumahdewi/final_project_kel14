<?php

declare(strict_types=1);

$muatBerkas = static function (array $kandidat): void {
    foreach ($kandidat as $path) {
        if (is_file($path)) {
            require_once $path;
            return;
        }
    }
};

$muatBerkas([
    __DIR__ . '/../../../backend/bantuan/token_keamanan.php',
    __DIR__ . '/../../../backend/pengolahan/bantuan/token_keamanan.php',
    dirname(__DIR__, 3) . '/bantuan/token_keamanan.php',
]);

$muatBerkas([
    __DIR__ . '/../../../backend/bantuan/functions.php',
    __DIR__ . '/../../../backend/pengolahan/bantuan/functions.php',
    dirname(__DIR__, 3) . '/bantuan/functions.php',
]);

$muatBerkas([
    __DIR__ . '/../../../backend/konfigurasi/Database.php',
    __DIR__ . '/../../../backend/pengolahan/konfigurasi/Database.php',
    dirname(__DIR__, 3) . '/konfigurasi/Database.php',
]);

if (function_exists('mulaiSessionAman')) {
    mulaiSessionAman();
} elseif (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$alihkanHalaman = static function (string $url): never {
    if (!headers_sent()) {
        header('Location: ' . $url);
    } else {
        $safeUrl = htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $jsonUrl = json_encode($url, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        echo '<script>window.location.replace(' . ($jsonUrl !== false ? $jsonUrl : '""') . ');</script>';
        echo '<noscript><meta http-equiv="refresh" content="0;url=' . $safeUrl . '"></noscript>';
    }
    exit;
};

if (empty($_SESSION['user_id'])) {
    $alihkanHalaman('login.php');
}

$roleAktif = strtolower((string) ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? '')));
if ($roleAktif !== 'admin') {
    if (function_exists('setFlashPesan')) {
        setFlashPesan('danger', 'Akses ditolak. Hanya Admin yang dapat mengelola akun.');
    }
    $alihkanHalaman('index.php?halaman=beranda');
}

$adaTabel = static function (PDO $dbConn, string $tabel): bool {
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $tabel)) {
        return false;
    }
    try {
        $stmt = $dbConn->query('SHOW TABLES LIKE ' . $dbConn->quote($tabel));
        return (bool) ($stmt && $stmt->fetchColumn());
    } catch (Throwable) {
        return false;
    }
};

$ambilKolom = static function (PDO $dbConn, string $tabel): array {
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $tabel)) {
        return [];
    }
    $kolom = [];
    try {
        $stmt = $dbConn->query("SHOW COLUMNS FROM `{$tabel}`");
        if ($stmt) {
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                if (!empty($row['Field'])) {
                    $kolom[] = (string) $row['Field'];
                }
            }
        }
    } catch (Throwable) {
        return [];
    }
    return $kolom;
};

$setFlash = static function (string $tipe, string $pesan): void {
    if (function_exists('setFlashPesan')) {
        setFlashPesan($tipe, $pesan);
    } else {
        $_SESSION['flash_pesan'] = ['tipe' => $tipe, 'pesan' => $pesan];
    }
    $_SESSION['notif_akun_pengguna'] = [
        'tipe'  => $tipe,
        'pesan' => $pesan,
    ];
};

if (!isset($pdo) || !($pdo instanceof PDO)) {
    $pdo = null;
    if (class_exists('Database')) {
        $db = new Database();
        if (method_exists($db, 'getKoneksi')) {
            $conn = $db->getKoneksi();
            if ($conn instanceof PDO) {
                $pdo = $conn;
            }
        } elseif (method_exists($db, 'koneksi')) {
            $conn = $db->koneksi();
            if ($conn instanceof PDO) {
                $pdo = $conn;
            }
        }
    } elseif (function_exists('getKoneksi')) {
        $conn = getKoneksi();
        if ($conn instanceof PDO) {
            $pdo = $conn;
        }
    }
}

$peranValid = ['admin', 'guru', 'wali_murid', 'kepala_sekolah'];

$aksiPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'
    ? strtolower(trim((string) ($_POST['aksi'] ?? '')))
    : '';

if (in_array($aksiPost, ['buat_akun', 'edit_akun', 'hapus_akun'], true)) {
    $lihatBalik  = isset($_POST['lihat_balik']) && in_array($_POST['lihat_balik'], $peranValid, true)
        ? (string) $_POST['lihat_balik']
        : '';
    $redirectUrl = 'index.php?halaman=akun_pengguna' . ($lihatBalik !== '' ? '&lihat=' . urlencode($lihatBalik) : '');

    $tokenPost  = isset($_POST['token_keamanan_form']) && is_string($_POST['token_keamanan_form'])
        ? $_POST['token_keamanan_form']
        : null;
    $tokenValid = function_exists('validasiTokenKeamanan') ? validasiTokenKeamanan($tokenPost) : true;

    if (!$tokenValid) {
        $setFlash('danger', 'Token keamanan tidak valid. Silakan muat ulang halaman.');
        $alihkanHalaman($redirectUrl);
    }

    if (!($pdo instanceof PDO)) {
        $setFlash('danger', 'Koneksi database gagal.');
        $alihkanHalaman($redirectUrl);
    }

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

        if ($aksiPost === 'buat_akun') {
            $namaLengkap     = trim((string) ($_POST['nama_lengkap'] ?? ''));
            $username        = trim((string) ($_POST['username'] ?? ''));
            $password        = (string) ($_POST['password'] ?? ($_POST['password_awal'] ?? ''));
            $roleTujuan      = strtolower(trim((string) ($_POST['peran'] ?? ($_POST['role_tujuan'] ?? ''))));
            $idWaliMurid     = trim((string) ($_POST['id_wali_murid'] ?? $username));
            $siswaIdDipilih  = (int) ($_POST['siswa_id'] ?? 0);
            $namaLengkapSis  = trim((string) ($_POST['nama_lengkap_siswa'] ?? ''));
            $nisSiswaDipilih = '';

            if ($roleTujuan === 'wali_murid' && $siswaIdDipilih > 0 && $adaTabel($pdo, 'siswa')) {
                $kolomS   = $ambilKolom($pdo, 'siswa');
                $kolNamaS = in_array('nama_siswa', $kolomS, true)
                    ? 'nama_siswa'
                    : (in_array('nama_lengkap', $kolomS, true) ? 'nama_lengkap' : (in_array('nama', $kolomS, true) ? 'nama' : null));
                $selS = ['`id`'];
                if (in_array('nis', $kolomS, true)) {
                    $selS[] = '`nis`';
                }
                if ($kolNamaS !== null) {
                    $selS[] = "`{$kolNamaS}` AS `nama_siswa`";
                }
                $stmtGetS = $pdo->prepare('SELECT ' . implode(', ', $selS) . ' FROM `siswa` WHERE `id` = :sid LIMIT 1');
                $stmtGetS->execute(['sid' => $siswaIdDipilih]);
                $rowS = $stmtGetS->fetch(PDO::FETCH_ASSOC);
                if (is_array($rowS)) {
                    $nisSiswaDipilih = trim((string) ($rowS['nis'] ?? ''));
                    if ($namaLengkapSis === '') {
                        $namaLengkapSis = trim((string) ($rowS['nama_siswa'] ?? ''));
                    }
                } else {
                    $siswaIdDipilih = 0;
                }
            }

            $labelIdPeran = match ($roleTujuan) {
                'admin'          => 'ID Admin',
                'wali_murid'     => 'ID Wali Murid',
                'kepala_sekolah' => 'ID Kepala Sekolah',
                default          => 'ID Guru',
            };

            if ($namaLengkap === '' || $username === '' || $password === '') {
                throw new RuntimeException("Peran, {$labelIdPeran}, nama lengkap, dan password wajib diisi.");
            }
            if ($roleTujuan === 'wali_murid' && $siswaIdDipilih <= 0 && $namaLengkapSis === '') {
                throw new RuntimeException('Untuk peran Wali Murid, silakan pilih data siswa terlebih dahulu.');
            }
            if (!preg_match('/^[a-zA-Z0-9_.-]{3,60}$/', $username)) {
                throw new RuntimeException("{$labelIdPeran} hanya boleh berisi huruf, angka, titik, strip, atau underscore (3-60 karakter).");
            }
            if ($roleTujuan === 'wali_murid' && $idWaliMurid !== '' && !preg_match('/^[a-zA-Z0-9_.-]{1,60}$/', $idWaliMurid)) {
                throw new RuntimeException('ID Wali Murid hanya boleh berisi huruf, angka, titik, strip, atau underscore.');
            }
            if (strlen($password) < 6) {
                throw new RuntimeException('Password awal minimal 6 karakter.');
            }
            if (!in_array($roleTujuan, $peranValid, true)) {
                throw new RuntimeException('Pilih peran akun yang valid.');
            }

            $hashPassword = password_hash($password, PASSWORD_DEFAULT);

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
                if (in_array('status_aktif', $kolomUsers, true)) {
                    $setBagian[] = '`status_aktif` = 1';
                }
                if (in_array('role', $kolomUsers, true)) {
                    $setBagian[]              = '`role` = :role_val';
                    $paramsUpdate['role_val'] = $roleTujuan;
                } elseif (in_array('peran', $kolomUsers, true)) {
                    $setBagian[]              = '`peran` = :role_val';
                    $paramsUpdate['role_val'] = $roleTujuan;
                }

                $stmtUpd = $pdo->prepare('UPDATE `users` SET ' . implode(', ', $setBagian) . ' WHERE `id` = :id');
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
                if (in_array('status_aktif', $kolomUsers, true)) {
                    $kolomInsert[]                = 'status_aktif';
                    $nilaiInsert['status_aktif'] = 1;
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
                        $stmtCekUr->execute(['uid' => $userId, 'role_val' => $roleTujuan]);
                        if ((int) $stmtCekUr->fetchColumn() === 0) {
                            $stmtUr = $pdo->prepare(
                                "INSERT INTO `user_roles` (`user_id`, `{$kolomPeranUr}`) VALUES (:user_id, :role_val)"
                            );
                            $stmtUr->execute(['user_id' => $userId, 'role_val' => $roleTujuan]);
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
                            $kandidatRole = $roleTujuan === 'kepala_sekolah'
                                ? ['kepala_sekolah', 'kepala sekolah']
                                : [$roleTujuan];
                            $placeholdersR = implode(',', array_fill(0, count($kandidatRole), 'LOWER(?)'));
                            $stmtCariRole  = $pdo->prepare(
                                "SELECT `id` FROM `roles` WHERE LOWER(TRIM(`{$kolomNamaR}`)) IN ({$placeholdersR}) LIMIT 1"
                            );
                            $stmtCariRole->execute($kandidatRole);
                            $roleId = (int) ($stmtCariRole->fetchColumn() ?: 0);
                            if ($roleId > 0) {
                                $stmtCekUr = $pdo->prepare(
                                    'SELECT COUNT(*) FROM `user_roles` WHERE `user_id` = :uid AND `role_id` = :role_id'
                                );
                                $stmtCekUr->execute(['uid' => $userId, 'role_id' => $roleId]);
                                if ((int) $stmtCekUr->fetchColumn() === 0) {
                                    $stmtUr = $pdo->prepare(
                                        'INSERT INTO `user_roles` (`user_id`, `role_id`) VALUES (:user_id, :role_id)'
                                    );
                                    $stmtUr->execute(['user_id' => $userId, 'role_id' => $roleId]);
                                }
                            }
                        }
                    }
                }
            }

            if ($userId > 0 && $roleTujuan === 'guru' && $adaTabel($pdo, 'guru')) {
                $kolomGuru = $ambilKolom($pdo, 'guru');
                $nipBersih = preg_replace('/_\d+$/', '', $username);
                $nipBersih = is_string($nipBersih) && $nipBersih !== '' ? $nipBersih : $username;

                $stmtCekGuru = $pdo->prepare(
                    'SELECT `id` FROM `guru` WHERE `user_id` = :user_id OR (`nip` <> \'\' AND `nip` = :nip) LIMIT 1'
                );
                $stmtCekGuru->execute(['user_id' => $userId, 'nip' => $nipBersih]);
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

            if ($userId > 0 && $roleTujuan === 'wali_murid' && $adaTabel($pdo, 'wali_murid')) {
                $kolomWali = $ambilKolom($pdo, 'wali_murid');
                $kolIdWali = null;
                foreach (['id_wali_murid', 'kode_wali_murid', 'nik_wali', 'id_wali'] as $kIdW) {
                    if (in_array($kIdW, $kolomWali, true)) {
                        $kolIdWali = $kIdW;
                        break;
                    }
                }
                $kolNamaWali = null;
                foreach (['nama_wali_murid', 'nama_wali', 'nama_lengkap', 'nama'] as $kNmW) {
                    if (in_array($kNmW, $kolomWali, true)) {
                        $kolNamaWali = $kNmW;
                        break;
                    }
                }
                $kolNamaSiswaWali = null;
                foreach (['nama_lengkap_siswa', 'nama_siswa', 'nama_anak'] as $kSw) {
                    if (in_array($kSw, $kolomWali, true)) {
                        $kolNamaSiswaWali = $kSw;
                        break;
                    }
                }
                $kolNisSiswaWali = null;
                foreach (['nis_anak', 'nis_siswa', 'nis'] as $kNisW) {
                    if (in_array($kNisW, $kolomWali, true)) {
                        $kolNisSiswaWali = $kNisW;
                        break;
                    }
                }
                $kolSiswaIdWali = in_array('siswa_id', $kolomWali, true) ? 'siswa_id' : null;

                $stmtCekWali = $pdo->prepare('SELECT `id` FROM `wali_murid` WHERE `user_id` = :uid LIMIT 1');
                $stmtCekWali->execute(['uid' => $userId]);
                $waliIdAda = (int) ($stmtCekWali->fetchColumn() ?: 0);

                if ($waliIdAda > 0) {
                    $setWali    = [];
                    $paramsWali = ['id' => $waliIdAda];
                    if ($kolIdWali !== null) {
                        $setWali[]                 = "`{$kolIdWali}` = :id_wali_val";
                        $paramsWali['id_wali_val'] = $idWaliMurid;
                    }
                    if ($kolNamaWali !== null) {
                        $setWali[]                   = "`{$kolNamaWali}` = :nama_wali_val";
                        $paramsWali['nama_wali_val'] = $namaLengkap;
                    }
                    if ($kolNamaSiswaWali !== null && $namaLengkapSis !== '') {
                        $setWali[]                    = "`{$kolNamaSiswaWali}` = :nama_siswa_val";
                        $paramsWali['nama_siswa_val'] = $namaLengkapSis;
                    }
                    if ($kolNisSiswaWali !== null && $nisSiswaDipilih !== '') {
                        $setWali[]                   = "`{$kolNisSiswaWali}` = :nis_siswa_val";
                        $paramsWali['nis_siswa_val'] = $nisSiswaDipilih;
                    }
                    if ($kolSiswaIdWali !== null && $siswaIdDipilih > 0) {
                        $setWali[]                   = "`{$kolSiswaIdWali}` = :siswa_id_val";
                        $paramsWali['siswa_id_val'] = $siswaIdDipilih;
                    }
                    if ($setWali !== []) {
                        $stmtUpdWali = $pdo->prepare('UPDATE `wali_murid` SET ' . implode(', ', $setWali) . ' WHERE `id` = :id');
                        $stmtUpdWali->execute($paramsWali);
                    }
                    $waliMuridIdFinal = $waliIdAda;
                } else {
                    $kolWaliInsert   = [];
                    $nilaiWaliInsert = [];
                    if (in_array('user_id', $kolomWali, true)) {
                        $kolWaliInsert[]           = 'user_id';
                        $nilaiWaliInsert['user_id'] = $userId;
                    }
                    if ($kolIdWali !== null) {
                        $kolWaliInsert[]             = $kolIdWali;
                        $nilaiWaliInsert[$kolIdWali] = $idWaliMurid;
                    }
                    if ($kolNamaWali !== null) {
                        $kolWaliInsert[]               = $kolNamaWali;
                        $nilaiWaliInsert[$kolNamaWali] = $namaLengkap;
                    }
                    if ($kolNamaSiswaWali !== null && $namaLengkapSis !== '') {
                        $kolWaliInsert[]                    = $kolNamaSiswaWali;
                        $nilaiWaliInsert[$kolNamaSiswaWali] = $namaLengkapSis;
                    }
                    if ($kolNisSiswaWali !== null && $nisSiswaDipilih !== '') {
                        $kolWaliInsert[]                   = $kolNisSiswaWali;
                        $nilaiWaliInsert[$kolNisSiswaWali] = $nisSiswaDipilih;
                    }
                    if ($kolSiswaIdWali !== null && $siswaIdDipilih > 0) {
                        $kolWaliInsert[]                   = $kolSiswaIdWali;
                        $nilaiWaliInsert[$kolSiswaIdWali] = $siswaIdDipilih;
                    }
                    if ($kolWaliInsert !== []) {
                        $placeholdersWali = array_map(static fn(string $c): string => ':' . $c, $kolWaliInsert);
                        $sqlInsertWali    = sprintf(
                            'INSERT INTO `wali_murid` (%s) VALUES (%s)',
                            implode(', ', array_map(static fn(string $c): string => "`{$c}`", $kolWaliInsert)),
                            implode(', ', $placeholdersWali)
                        );
                        $stmtInsWali = $pdo->prepare($sqlInsertWali);
                        $stmtInsWali->execute($nilaiWaliInsert);
                    }
                    $waliMuridIdFinal = (int) $pdo->lastInsertId();
                }

                if ($waliMuridIdFinal > 0 && $siswaIdDipilih > 0 && $adaTabel($pdo, 'wali_murid_siswa')) {
                    $kolomWms = $ambilKolom($pdo, 'wali_murid_siswa');
                    if (in_array('wali_murid_id', $kolomWms, true) && in_array('siswa_id', $kolomWms, true)) {
                        $stmtCekWms = $pdo->prepare(
                            'SELECT COUNT(*) FROM `wali_murid_siswa` WHERE `wali_murid_id` = :wid AND `siswa_id` = :sid'
                        );
                        $stmtCekWms->execute(['wid' => $waliMuridIdFinal, 'sid' => $siswaIdDipilih]);
                        if ((int) $stmtCekWms->fetchColumn() === 0) {
                            $stmtInsWms = $pdo->prepare(
                                'INSERT INTO `wali_murid_siswa` (`wali_murid_id`, `siswa_id`) VALUES (:wid, :sid)'
                            );
                            $stmtInsWms->execute(['wid' => $waliMuridIdFinal, 'sid' => $siswaIdDipilih]);
                        }
                    }
                }
            }

            $pdo->commit();
            $setFlash('success', 'Akun berhasil dibuat.');
        } elseif ($aksiPost === 'edit_akun') {
            $targetId    = (int) ($_POST['id_akun'] ?? 0);
            $namaLengkap = trim((string) ($_POST['nama_lengkap'] ?? ''));
            $statusBaru  = strtolower(trim((string) ($_POST['status_akun'] ?? 'aktif')));
            $passwordBrs = (string) ($_POST['password_baru'] ?? '');

            if ($targetId <= 0) {
                throw new RuntimeException('ID akun tidak valid.');
            }
            if ($namaLengkap === '') {
                throw new RuntimeException('Nama lengkap wajib diisi.');
            }
            if ($passwordBrs !== '' && strlen($passwordBrs) < 6) {
                throw new RuntimeException('Password baru minimal 6 karakter.');
            }
            if (!in_array($statusBaru, ['aktif', 'nonaktif'], true)) {
                $statusBaru = 'aktif';
            }

            $stmtLama = $pdo->prepare('SELECT `id`, `username` FROM `users` WHERE `id` = :id LIMIT 1');
            $stmtLama->execute(['id' => $targetId]);
            $akunLama = $stmtLama->fetch(PDO::FETCH_ASSOC);
            if (!$akunLama) {
                throw new RuntimeException('Data akun tidak ditemukan.');
            }
            $usernameTetap = (string) ($akunLama['username'] ?? '');

            $pdo->beginTransaction();

            $setBagian    = ["`{$kolomNama}` = :nama_lengkap"];
            $paramsUpdate = [
                'nama_lengkap' => $namaLengkap,
                'id'           => $targetId,
            ];

            if ($passwordBrs !== '') {
                $setBagian[]                  = "`{$kolomPassword}` = :password_val";
                $paramsUpdate['password_val'] = password_hash($passwordBrs, PASSWORD_DEFAULT);
            }

            if (in_array('status_akun', $kolomUsers, true)) {
                $setBagian[]                = '`status_akun` = :status_val';
                $paramsUpdate['status_val'] = $statusBaru;
            } elseif (in_array('status', $kolomUsers, true)) {
                $setBagian[]                = '`status` = :status_val';
                $paramsUpdate['status_val'] = $statusBaru;
            }

            if (in_array('status_aktif', $kolomUsers, true)) {
                $setBagian[]               = '`status_aktif` = :aktif_val';
                $paramsUpdate['aktif_val'] = $statusBaru === 'aktif' ? 1 : 0;
            }

            $stmtUpd = $pdo->prepare('UPDATE `users` SET ' . implode(', ', $setBagian) . ' WHERE `id` = :id');
            $stmtUpd->execute($paramsUpdate);

            if ($adaTabel($pdo, 'guru')) {
                $kolomGuru = $ambilKolom($pdo, 'guru');
                if (in_array('user_id', $kolomGuru, true) && in_array('nama_guru', $kolomGuru, true)) {
                    $stmtUpdGuru = $pdo->prepare('UPDATE `guru` SET `nama_guru` = :nama_guru WHERE `user_id` = :user_id');
                    $stmtUpdGuru->execute([
                        'nama_guru' => $namaLengkap,
                        'user_id'   => $targetId,
                    ]);
                }
            }

            $pdo->commit();
            $setFlash('success', "Akun \"{$usernameTetap}\" berhasil diperbarui (ID tetap tidak diubah).");
        } elseif ($aksiPost === 'hapus_akun') {
            $targetId = (int) ($_POST['id_akun'] ?? 0);
            if ($targetId <= 0) {
                throw new RuntimeException('ID akun tidak valid.');
            }
            if ($targetId === (int) ($_SESSION['user_id'] ?? 0)) {
                throw new RuntimeException('Anda tidak dapat menghapus akun yang sedang digunakan.');
            }

            $stmtCek = $pdo->prepare('SELECT `id`, `username` FROM `users` WHERE `id` = :id LIMIT 1');
            $stmtCek->execute(['id' => $targetId]);
            $akunHapus = $stmtCek->fetch(PDO::FETCH_ASSOC);
            if (!$akunHapus) {
                throw new RuntimeException('Akun tidak ditemukan.');
            }
            $usernameHapus = (string) ($akunHapus['username'] ?? '');

            $pdo->beginTransaction();

            if ($adaTabel($pdo, 'user_roles')) {
                $kolomUr = $ambilKolom($pdo, 'user_roles');
                if (in_array('user_id', $kolomUr, true)) {
                    $stmtDelUr = $pdo->prepare('DELETE FROM `user_roles` WHERE `user_id` = :uid');
                    $stmtDelUr->execute(['uid' => $targetId]);
                }
            }

            if ($adaTabel($pdo, 'guru')) {
                $kolomGuru = $ambilKolom($pdo, 'guru');
                if (in_array('user_id', $kolomGuru, true)) {
                    $stmtInfoGuru = $pdo->query("SHOW COLUMNS FROM `guru` LIKE 'user_id'");
                    $infoGuru     = $stmtInfoGuru ? $stmtInfoGuru->fetch(PDO::FETCH_ASSOC) : null;
                    $bolehNullG   = is_array($infoGuru) && strtoupper((string) ($infoGuru['Null'] ?? '')) === 'YES';

                    if ($bolehNullG) {
                        $stmtLepasGuru = $pdo->prepare('UPDATE `guru` SET `user_id` = NULL WHERE `user_id` = :uid');
                        $stmtLepasGuru->execute(['uid' => $targetId]);
                    } else {
                        $stmtDelGuru = $pdo->prepare('DELETE FROM `guru` WHERE `user_id` = :uid');
                        $stmtDelGuru->execute(['uid' => $targetId]);
                    }
                }
            }

            if ($adaTabel($pdo, 'wali_murid')) {
                $kolomWm = $ambilKolom($pdo, 'wali_murid');
                if (in_array('user_id', $kolomWm, true)) {
                    $stmtInfoWm = $pdo->query("SHOW COLUMNS FROM `wali_murid` LIKE 'user_id'");
                    $infoWm     = $stmtInfoWm ? $stmtInfoWm->fetch(PDO::FETCH_ASSOC) : null;
                    $bolehNullW = is_array($infoWm) && strtoupper((string) ($infoWm['Null'] ?? '')) === 'YES';

                    if ($bolehNullW) {
                        $stmtLepasWm = $pdo->prepare('UPDATE `wali_murid` SET `user_id` = NULL WHERE `user_id` = :uid');
                        $stmtLepasWm->execute(['uid' => $targetId]);
                    } else {
                        $stmtDelWm = $pdo->prepare('DELETE FROM `wali_murid` WHERE `user_id` = :uid');
                        $stmtDelWm->execute(['uid' => $targetId]);
                    }
                }
            }

            $stmtDelUser = $pdo->prepare('DELETE FROM `users` WHERE `id` = :id');
            $stmtDelUser->execute(['id' => $targetId]);

            $pdo->commit();
            $setFlash('success', "Akun \"{$usernameHapus}\" berhasil dihapus.");
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $setFlash('danger', 'Gagal memproses aksi: ' . $e->getMessage());
    }

    $alihkanHalaman($redirectUrl);
}

$escape = static function (?string $teks): string {
    if (function_exists('escapeHtml')) {
        return (string) escapeHtml($teks);
    }
    return htmlspecialchars((string) ($teks ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

$renderTokenInput = static function () use ($escape): string {
    if (function_exists('inputTokenKeamanan')) {
        $html = (string) inputTokenKeamanan();
        if (str_contains($html, 'name="token_keamanan_form"')) {
            return $html;
        }
    }

    $tokenNilai = '';
    if (function_exists('buatTokenKeamanan')) {
        $tokenNilai = (string) buatTokenKeamanan();
    } elseif (!empty($_SESSION['token_keamanan_form']) && is_string($_SESSION['token_keamanan_form'])) {
        $tokenNilai = $_SESSION['token_keamanan_form'];
    }

    return '<input type="hidden" name="token_keamanan_form" value="' . $escape($tokenNilai) . '">';
};

$renderBadgeStatus = static function (string $status) use ($escape): string {
    $s = strtolower(trim($status));
    if (in_array($s, ['aktif', 'active', '1'], true)) {
        return '<span class="badge rounded-pill text-bg-success">Aktif</span>';
    }
    if (in_array($s, ['menunggu', 'menunggu_persetujuan', 'pending'], true)) {
        return '<span class="badge rounded-pill text-bg-warning text-dark">Menunggu</span>';
    }
    if ($s !== '') {
        return '<span class="badge rounded-pill text-bg-secondary">' . $escape(ucfirst($status)) . '</span>';
    }
    return '<span class="badge rounded-pill text-bg-secondary">-</span>';
};

$notifHalaman = null;
if (!empty($_SESSION['notif_akun_pengguna']) && is_array($_SESSION['notif_akun_pengguna'])) {
    $tipeNotif  = strtolower(trim((string) ($_SESSION['notif_akun_pengguna']['tipe'] ?? 'success')));
    $pesanNotif = trim((string) ($_SESSION['notif_akun_pengguna']['pesan'] ?? ''));
    unset($_SESSION['notif_akun_pengguna']);

    if ($pesanNotif !== '') {
        $notifHalaman = [
            'class' => match ($tipeNotif) {
                'danger', 'error', 'gagal' => 'alert-danger',
                'warning', 'peringatan'    => 'alert-warning',
                'info'                     => 'alert-info',
                default                    => 'alert-success',
            },
            'pesan' => $pesanNotif,
        ];
    }
}

$daftarAkunAdmin         = [];
$daftarAkunGuru          = [];
$daftarAkunWaliMurid     = [];
$daftarAkunKepalaSekolah = [];
$daftarSiswaPilihan      = [];
$pesanErrorDb            = '';

if ($pdo instanceof PDO) {
    try {
        $hasUsers     = $adaTabel($pdo, 'users');
        $kolomUsers   = $hasUsers ? $ambilKolom($pdo, 'users') : [];
        $hasUserRoles = $adaTabel($pdo, 'user_roles');
        $hasRoles     = $adaTabel($pdo, 'roles');
        $hasWaliMurid = $adaTabel($pdo, 'wali_murid');
        $kolomWali    = $hasWaliMurid ? $ambilKolom($pdo, 'wali_murid') : [];
        $hasWms       = $adaTabel($pdo, 'wali_murid_siswa');
        $hasSiswa     = $adaTabel($pdo, 'siswa');
        $kolomSiswa   = $hasSiswa ? $ambilKolom($pdo, 'siswa') : [];

        if ($hasUsers) {
            $ambilAkunPerRole = static function (PDO $dbConn, array $kandidatRole, bool $hasUr, bool $hasR, array $kUsers): array {
                $kolStatus = in_array('status_akun', $kUsers, true) ? 'u.`status_akun`' : "'aktif'";
                $sql = "SELECT DISTINCT u.`id`, u.`username`, u.`nama_lengkap`, {$kolStatus} AS `status_akun`
                        FROM `users` u ";
                $kondisi = [];
                $placeholders = implode(',', array_fill(0, count($kandidatRole), '?'));
                $params = [];

                if ($hasUr && $hasR) {
                    $sql .= 'LEFT JOIN `user_roles` ur ON ur.`user_id` = u.`id`
                             LEFT JOIN `roles` r ON r.`id` = ur.`role_id` ';
                    $kondisi[] = "LOWER(TRIM(COALESCE(r.`nama_role`, ''))) IN ({$placeholders})";
                    foreach ($kandidatRole as $kr) {
                        $params[] = strtolower($kr);
                    }
                }
                if (in_array('role', $kUsers, true)) {
                    $kondisi[] = "LOWER(TRIM(COALESCE(u.`role`, ''))) IN ({$placeholders})";
                    foreach ($kandidatRole as $kr) {
                        $params[] = strtolower($kr);
                    }
                }

                if ($kondisi === []) {
                    return [];
                }

                $sql .= 'WHERE ' . implode(' OR ', $kondisi) . ' ORDER BY u.`id` DESC';
                $stmt = $dbConn->prepare($sql);
                $stmt->execute($params);
                return $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
            };

            $daftarAkunAdmin         = $ambilAkunPerRole($pdo, ['admin'], $hasUserRoles, $hasRoles, $kolomUsers);
            $daftarAkunGuru          = $ambilAkunPerRole($pdo, ['guru'], $hasUserRoles, $hasRoles, $kolomUsers);
            $daftarAkunKepalaSekolah = $ambilAkunPerRole($pdo, ['kepala_sekolah', 'kepala sekolah'], $hasUserRoles, $hasRoles, $kolomUsers);
        }

        $nisByWaliId   = [];
        $nisByUserId   = [];
        $siswaInfoById = [];

        if ($hasSiswa) {
            $kolNamaS = in_array('nama_siswa', $kolomSiswa, true)
                ? 'nama_siswa'
                : (in_array('nama_lengkap', $kolomSiswa, true) ? 'nama_lengkap' : (in_array('nama', $kolomSiswa, true) ? 'nama' : null));
            $selS = ['`id`'];
            if (in_array('nis', $kolomSiswa, true)) {
                $selS[] = '`nis`';
            }
            if ($kolNamaS !== null) {
                $selS[] = "`{$kolNamaS}` AS `nama_siswa`";
            }
            $orderS = $kolNamaS !== null ? ' ORDER BY `nama_siswa` ASC, `id` ASC' : ' ORDER BY `id` ASC';
            $stmtS  = $pdo->query('SELECT ' . implode(', ', $selS) . ' FROM `siswa`' . $orderS);
            if ($stmtS) {
                foreach ($stmtS->fetchAll(PDO::FETCH_ASSOC) as $sRow) {
                    $sid = (int) ($sRow['id'] ?? 0);
                    if ($sid > 0) {
                        $nisBersihS        = trim((string) ($sRow['nis'] ?? ''));
                        $namaBersihS       = trim((string) ($sRow['nama_siswa'] ?? ''));
                        $siswaInfoById[$sid] = [
                            'nis'  => $nisBersihS,
                            'nama' => $namaBersihS,
                        ];
                        $daftarSiswaPilihan[] = [
                            'id'   => $sid,
                            'nis'  => $nisBersihS,
                            'nama' => $namaBersihS !== '' ? $namaBersihS : ('Siswa #' . $sid),
                        ];
                    }
                }
            }
        }

        $widToUid = [];
        if ($hasWaliMurid && in_array('id', $kolomWali, true) && in_array('user_id', $kolomWali, true)) {
            $stmtMapWm = $pdo->query('SELECT `id`, `user_id` FROM `wali_murid`');
            if ($stmtMapWm) {
                foreach ($stmtMapWm->fetchAll(PDO::FETCH_ASSOC) as $mRow) {
                    $widMap = (int) ($mRow['id'] ?? 0);
                    $uidMap = (int) ($mRow['user_id'] ?? 0);
                    if ($widMap > 0) {
                        $widToUid[$widMap] = $uidMap;
                    }
                }
            }
        }

        if ($hasWms && $siswaInfoById !== []) {
            $stmtWms = $pdo->query('SELECT `wali_murid_id`, `siswa_id` FROM `wali_murid_siswa` ORDER BY `id` ASC');
            if ($stmtWms) {
                foreach ($stmtWms->fetchAll(PDO::FETCH_ASSOC) as $relRow) {
                    $widRel = (int) ($relRow['wali_murid_id'] ?? 0);
                    $sidRel = (int) ($relRow['siswa_id'] ?? 0);
                    if ($widRel > 0 && isset($siswaInfoById[$sidRel])) {
                        $nisStr = $siswaInfoById[$sidRel]['nis'];
                        if ($nisStr !== '') {
                            $nisByWaliId[$widRel][] = $nisStr;
                            $uidRel = $widToUid[$widRel] ?? 0;
                            if ($uidRel > 0) {
                                $nisByUserId[$uidRel][] = $nisStr;
                            }
                        }
                    }
                }
            }
        }

        $waliByKey = [];

        if ($hasUsers) {
            $kolStatusWali = in_array('status_akun', $kolomUsers, true) ? 'u.`status_akun`' : "'aktif'";
            $sqlUsersWali  = "SELECT DISTINCT u.`id`, u.`username`, u.`nama_lengkap`, {$kolStatusWali} AS `status_akun`
                              FROM `users` u ";
            $kondisiRoleWali = [];
            if ($hasUserRoles && $hasRoles) {
                $sqlUsersWali .= 'LEFT JOIN `user_roles` ur ON ur.`user_id` = u.`id`
                                  LEFT JOIN `roles` r ON r.`id` = ur.`role_id` ';
                $kondisiRoleWali[] = "LOWER(TRIM(COALESCE(r.`nama_role`, ''))) IN ('wali_murid', 'wali murid', 'wali')";
            }
            if (in_array('role', $kolomUsers, true)) {
                $kondisiRoleWali[] = "LOWER(TRIM(COALESCE(u.`role`, ''))) IN ('wali_murid', 'wali murid', 'wali')";
            }

            if ($kondisiRoleWali !== []) {
                $sqlUsersWali .= 'WHERE ' . implode(' OR ', $kondisiRoleWali) . ' ORDER BY u.`id` DESC';
                $stmtWali = $pdo->query($sqlUsersWali);
                if ($stmtWali) {
                    foreach ($stmtWali->fetchAll(PDO::FETCH_ASSOC) as $uRow) {
                        $uid             = (int) ($uRow['id'] ?? 0);
                        $key             = $uid > 0 ? 'uid_' . $uid : 'usr_' . (string) ($uRow['username'] ?? '');
                        $nisArr          = $uid > 0 ? array_values(array_unique($nisByUserId[$uid] ?? [])) : [];
                        $waliByKey[$key] = [
                            'id'           => $uid,
                            'username'     => (string) ($uRow['username'] ?? '-'),
                            'nama_lengkap' => (string) ($uRow['nama_lengkap'] ?? '-'),
                            'nis_anak'     => implode(', ', $nisArr),
                            'status_akun'  => (string) ($uRow['status_akun'] ?? 'aktif'),
                        ];
                    }
                }
            }
        }

        $daftarAkunWaliMurid = array_values($waliByKey);
    } catch (Throwable $e) {
        $pesanErrorDb = 'Error memuat data akun: ' . $e->getMessage();
    }
}

$lihatTipe = isset($_GET['lihat']) && in_array($_GET['lihat'], $peranValid, true)
    ? (string) $_GET['lihat']
    : '';

$sedangLihatDetail = ($lihatTipe !== '');
?>

<div class="d-flex flex-column gap-4 ak-reveal ak-visible">
  <?php if ($notifHalaman !== null): ?>
    <div id="notifAkunBerhasil" class="alert <?= $escape($notifHalaman['class']); ?> alert-dismissible fade show rounded-3 shadow-sm mb-0" role="alert">
      <i class="bi bi-check-circle-fill me-2"></i><?= $escape($notifHalaman['pesan']); ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
  <?php endif; ?>

  <?php if ($pesanErrorDb !== ''): ?>
    <div class="alert alert-danger rounded-3 small mb-0" role="alert">
      <?= $escape($pesanErrorDb); ?>
    </div>
  <?php endif; ?>

  <?php if (!$sedangLihatDetail): ?>
    <section class="card akademika-card border-0 shadow-sm rounded-4">
      <div class="card-header bg-tosca-gradient text-tosca-dark py-3 px-4 rounded-top-4">
        <h1 class="h5 fw-bold mb-0">
          <i class="bi bi-person-plus-fill me-2"></i>Buat Akun Pengguna
        </h1>
      </div>
      <div class="card-body p-4">
        <form id="formBuatAkun" action="index.php?halaman=akun_pengguna" method="post" autocomplete="off">
          <?= $renderTokenInput(); ?>
          <input type="hidden" name="aksi" value="buat_akun">

          <div class="row g-3 align-items-end">
            <div class="col-md-4">
              <label for="peran_akun" class="form-label small fw-semibold">Peran Akun</label>
              <select id="peran_akun" name="peran" class="form-select rounded-3" required>
                <option value="guru">Guru (ID Guru)</option>
                <option value="wali_murid">Wali Murid (ID Wali Murid)</option>
                <option value="kepala_sekolah">Kepala Sekolah (ID Kepala Sekolah)</option>
                <option value="admin">Admin (ID Admin)</option>
              </select>
            </div>
            <div class="col-md-4">
              <label id="label_username_akun" for="username_akun" class="form-label small fw-semibold">ID Guru</label>
              <input type="text" id="username_akun" name="username" class="form-control rounded-3" placeholder="Masukkan ID Guru" required>
            </div>
            <div class="col-md-4">
              <label id="label_nama_lengkap_akun" for="nama_lengkap_akun" class="form-label small fw-semibold">Nama Lengkap</label>
              <input type="text" id="nama_lengkap_akun" name="nama_lengkap" class="form-control rounded-3" placeholder="Masukkan nama lengkap" required>
            </div>

            <div class="col-md-6 d-none" id="wrapper_nama_siswa">
              <label for="siswa_id_wali" class="form-label small fw-semibold">Pilih Siswa</label>
              <select id="siswa_id_wali" name="siswa_id" class="form-select rounded-3">
                <option value="">-- Pilih Siswa (NIS - Nama Lengkap) --</option>
                <?php foreach ($daftarSiswaPilihan as $sw): ?>
                  <?php
                    $nisLabel  = $sw['nis'] !== '' ? $sw['nis'] . ' - ' : '';
                    $teksSiswa = $nisLabel . $sw['nama'];
                  ?>
                  <option
                    value="<?= (int) $sw['id']; ?>"
                    data-nis="<?= $escape($sw['nis']); ?>"
                    data-nama="<?= $escape($sw['nama']); ?>"
                  >
                    <?= $escape($teksSiswa); ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <input type="hidden" id="nama_lengkap_siswa_akun" name="nama_lengkap_siswa" value="">
              <div id="info_nis_terpilih" class="form-text small text-muted mt-1">
                NIS Siswa terpilih: <strong id="teks_nis_terpilih">-</strong>
              </div>
            </div>

            <div class="col-md-6" id="wrapper_password_akun">
              <label for="password_akun" class="form-label small fw-semibold">Password</label>
              <input type="password" id="password_akun" name="password" class="form-control rounded-3" placeholder="Masukkan password awal" required>
            </div>

            <div class="col-md-6" id="wrapper_submit_akun">
              <button type="submit" class="btn btn-tosca w-100 fw-semibold rounded-3 py-2">
                <i class="bi bi-check-circle me-1"></i> Simpan Akun
              </button>
            </div>
          </div>
        </form>
      </div>
    </section>

    <script>
      document.addEventListener('DOMContentLoaded', function () {
        var selectPeran = document.getElementById('peran_akun');
        var labelUsername = document.getElementById('label_username_akun');
        var inputUsername = document.getElementById('username_akun');
        var labelNamaLengkap = document.getElementById('label_nama_lengkap_akun');
        var inputNamaLengkap = document.getElementById('nama_lengkap_akun');
        var wrapNamaSiswa = document.getElementById('wrapper_nama_siswa');
        var selectSiswaWali = document.getElementById('siswa_id_wali');
        var inputNamaSiswaHidden = document.getElementById('nama_lengkap_siswa_akun');
        var teksNisTerpilih = document.getElementById('teks_nis_terpilih');
        var wrapPassword = document.getElementById('wrapper_password_akun');
        var wrapSubmit = document.getElementById('wrapper_submit_akun');

        function sinkronkanSiswaTerpilih() {
          if (!selectSiswaWali) return;
          var opsiAktif = selectSiswaWali.options[selectSiswaWali.selectedIndex];
          var nisVal = opsiAktif ? (opsiAktif.getAttribute('data-nis') || '') : '';
          var namaVal = opsiAktif ? (opsiAktif.getAttribute('data-nama') || '') : '';

          if (inputNamaSiswaHidden) {
            inputNamaSiswaHidden.value = namaVal;
          }
          if (teksNisTerpilih) {
            teksNisTerpilih.textContent = nisVal !== '' ? nisVal : '-';
          }
        }

        if (selectSiswaWali) {
          selectSiswaWali.addEventListener('change', sinkronkanSiswaTerpilih);
        }

        var perRole = {
          guru: {
            labelUsername: 'ID Guru',
            placeholderUsername: 'Masukkan ID Guru',
            labelNama: 'Nama Lengkap',
            placeholderNama: 'Masukkan nama lengkap',
            waliMurid: false
          },
          wali_murid: {
            labelUsername: 'ID Wali Murid',
            placeholderUsername: 'Masukkan ID Wali Murid',
            labelNama: 'Nama Lengkap Orang Tua',
            placeholderNama: 'Masukkan nama lengkap orang tua',
            waliMurid: true
          },
          kepala_sekolah: {
            labelUsername: 'ID Kepala Sekolah',
            placeholderUsername: 'Masukkan ID Kepala Sekolah',
            labelNama: 'Nama Lengkap',
            placeholderNama: 'Masukkan nama lengkap',
            waliMurid: false
          },
          admin: {
            labelUsername: 'ID Admin',
            placeholderUsername: 'Masukkan ID Admin',
            labelNama: 'Nama Lengkap',
            placeholderNama: 'Masukkan nama lengkap',
            waliMurid: false
          }
        };

        function perbaruiKolomPeran() {
          var role = selectPeran ? selectPeran.value : 'guru';
          var cfg = perRole[role] || perRole.guru;

          if (labelUsername) labelUsername.textContent = cfg.labelUsername;
          if (inputUsername) inputUsername.placeholder = cfg.placeholderUsername;
          if (labelNamaLengkap) labelNamaLengkap.textContent = cfg.labelNama;
          if (inputNamaLengkap) inputNamaLengkap.placeholder = cfg.placeholderNama;

          var isWali = Boolean(cfg.waliMurid);
          if (wrapNamaSiswa) wrapNamaSiswa.classList.toggle('d-none', !isWali);
          if (selectSiswaWali) {
            selectSiswaWali.required = isWali;
            if (!isWali) {
              selectSiswaWali.value = '';
              sinkronkanSiswaTerpilih();
            }
          }

          if (wrapPassword && wrapSubmit) {
            wrapPassword.className = isWali ? 'col-md-6' : 'col-md-6';
            wrapSubmit.className = isWali ? 'col-md-12' : 'col-md-6';
          }
        }

        if (selectPeran) {
          selectPeran.addEventListener('change', perbaruiKolomPeran);
          perbaruiKolomPeran();
        }
      });
    </script>

    <section class="card akademika-card border-0 shadow-sm rounded-4">
      <div class="card-body p-4">
        <h2 class="h5 fw-bold mb-1">Data Akun Berdasarkan Peran</h2>
        <p class="text-muted small mb-4">
          Klik salah satu kotak di bawah untuk menampilkan, mengedit, atau menghapus data akun berdasarkan peran.
        </p>

        <div class="row g-3">
          <div class="col-md-3">
            <a href="index.php?halaman=akun_pengguna&lihat=guru" class="text-decoration-none text-dark">
              <div class="border rounded-4 p-4 h-100 text-center shadow-sm">
                <div class="h5 fw-bold mb-2">
                  <i class="bi bi-person-video3 me-1"></i> Akun Guru
                </div>
                <div class="small text-muted">
                  <?= count($daftarAkunGuru); ?> Akun Terdaftar &middot; ID Guru
                </div>
              </div>
            </a>
          </div>

          <div class="col-md-3">
            <a href="index.php?halaman=akun_pengguna&lihat=wali_murid" class="text-decoration-none text-dark">
              <div class="border rounded-4 p-4 h-100 text-center shadow-sm">
                <div class="h5 fw-bold mb-2">
                  <i class="bi bi-people-fill me-1"></i> Akun Wali Murid
                </div>
                <div class="small text-muted">
                  <?= count($daftarAkunWaliMurid); ?> Akun Terdaftar &middot; ID Wali Murid
                </div>
              </div>
            </a>
          </div>

          <div class="col-md-3">
            <a href="index.php?halaman=akun_pengguna&lihat=kepala_sekolah" class="text-decoration-none text-dark">
              <div class="border rounded-4 p-4 h-100 text-center shadow-sm">
                <div class="h5 fw-bold mb-2">
                  <i class="bi bi-award me-1"></i> Akun Kepala Sekolah
                </div>
                <div class="small text-muted">
                  <?= count($daftarAkunKepalaSekolah); ?> Akun Terdaftar &middot; ID Kepala Sekolah
                </div>
              </div>
            </a>
          </div>

          <div class="col-md-3">
            <a href="index.php?halaman=akun_pengguna&lihat=admin" class="text-decoration-none text-dark">
              <div class="border rounded-4 p-4 h-100 text-center shadow-sm">
                <div class="h5 fw-bold mb-2">
                  <i class="bi bi-shield-lock me-1"></i> Akun Admin
                </div>
                <div class="small text-muted">
                  <?= count($daftarAkunAdmin); ?> Akun Terdaftar &middot; ID Admin
                </div>
              </div>
            </a>
          </div>
        </div>
      </div>
    </section>
  <?php else: ?>
    <?php
      if ($lihatTipe === 'guru') {
          $judulDetail = 'Data Akun Guru';
          $dataDetail  = $daftarAkunGuru;
      } elseif ($lihatTipe === 'wali_murid') {
          $judulDetail = 'Data Akun Wali Murid';
          $dataDetail  = $daftarAkunWaliMurid;
      } elseif ($lihatTipe === 'kepala_sekolah') {
          $judulDetail = 'Data Akun Kepala Sekolah';
          $dataDetail  = $daftarAkunKepalaSekolah;
      } else {
          $judulDetail = 'Data Akun Admin';
          $dataDetail  = $daftarAkunAdmin;
      }
      $kolSpan = $lihatTipe === 'wali_murid' ? '6' : '5';
    ?>
    <section class="card akademika-card border-0 shadow-sm rounded-4">
      <div class="card-header bg-tosca-gradient text-tosca-dark py-3 px-4 rounded-top-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <h2 class="h5 fw-bold mb-0"><?= $escape($judulDetail); ?></h2>
        <div class="d-flex align-items-center gap-2">
          <span class="badge rounded-pill bg-light text-dark px-3 py-2">
            <?= count($dataDetail); ?> Akun
          </span>
          <a href="index.php?halaman=akun_pengguna" class="btn btn-light btn-sm fw-semibold rounded-3">
            &larr; Kembali ke buat akun
          </a>
        </div>
      </div>

      <div class="card-body p-4">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
              <tr>
                <th style="width: 70px;">No</th>
                <th>ID / Username</th>
                <th>Nama Lengkap</th>
                <?php if ($lihatTipe === 'wali_murid'): ?>
                  <th>NIS Anak</th>
                <?php endif; ?>
                <th>Status</th>
                <th class="text-end" style="width: 170px;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($dataDetail === []): ?>
                <tr>
                  <td colspan="<?= $kolSpan; ?>" class="text-center text-muted py-4">
                    Belum ada data akun.
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($dataDetail as $idx => $akun): ?>
                  <?php
                    $idAkun     = (int) ($akun['id'] ?? 0);
                    $usrAkun    = (string) ($akun['username'] ?? '-');
                    $namaAkun   = (string) ($akun['nama_lengkap'] ?? '-');
                    $statusAkun = strtolower(trim((string) ($akun['status_akun'] ?? 'aktif')));
                  ?>
                  <tr>
                    <td><?= $idx + 1; ?></td>
                    <td class="fw-semibold"><?= $escape($usrAkun); ?></td>
                    <td><?= $escape($namaAkun); ?></td>
                    <?php if ($lihatTipe === 'wali_murid'): ?>
                      <td><?= $escape((string) ($akun['nis_anak'] ?? '-')); ?></td>
                    <?php endif; ?>
                    <td><?= $renderBadgeStatus($statusAkun); ?></td>
                    <td class="text-end">
                      <div class="d-inline-flex gap-1">
                        <button
                          type="button"
                          class="btn btn-sm btn-outline-primary rounded-3 btn-edit-akun"
                          data-id="<?= $idAkun; ?>"
                          data-username="<?= $escape($usrAkun); ?>"
                          data-nama="<?= $escape($namaAkun); ?>"
                          data-status="<?= $statusAkun === 'nonaktif' ? 'nonaktif' : 'aktif'; ?>"
                        >
                          Edit
                        </button>

                        <form method="post" action="index.php?halaman=akun_pengguna&lihat=<?= $escape($lihatTipe); ?>" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus akun <?= $escape(addslashes($usrAkun)); ?>?');">
                          <?= $renderTokenInput(); ?>
                          <input type="hidden" name="aksi" value="hapus_akun">
                          <input type="hidden" name="lihat_balik" value="<?= $escape($lihatTipe); ?>">
                          <input type="hidden" name="id_akun" value="<?= $idAkun; ?>">
                          <button type="submit" class="btn btn-sm btn-outline-danger rounded-3">
                            Hapus
                          </button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </section>
  <?php endif; ?>
</div>

<?php if ($sedangLihatDetail): ?>
  <style>
    #modalEditAkun {
      z-index: 1065 !important;
    }
    .modal-backdrop {
      z-index: 1060 !important;
    }
  </style>

  <div class="modal fade" id="modalEditAkun" tabindex="-1" aria-labelledby="modalEditAkunLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content rounded-4 border-0 shadow">
        <form method="post" action="index.php?halaman=akun_pengguna&lihat=<?= $escape($lihatTipe); ?>" autocomplete="off">
          <?= $renderTokenInput(); ?>
          <input type="hidden" name="aksi" value="edit_akun">
          <input type="hidden" name="lihat_balik" value="<?= $escape($lihatTipe); ?>">
          <input type="hidden" name="id_akun" id="edit_id_akun" value="">

          <div class="modal-header bg-tosca-gradient text-tosca-dark rounded-top-4">
            <h5 class="modal-title fw-bold" id="modalEditAkunLabel">Edit Akun</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>

          <div class="modal-body p-4 d-flex flex-column gap-3">
            <div>
              <label for="edit_username_akun" class="form-label small fw-semibold">ID / Username (Tidak Bisa Diedit)</label>
              <input type="text" id="edit_username_akun" class="form-control rounded-3 bg-light" readonly disabled>
            </div>

            <div>
              <label for="edit_nama_lengkap_akun" class="form-label small fw-semibold">Nama Lengkap</label>
              <input type="text" id="edit_nama_lengkap_akun" name="nama_lengkap" class="form-control rounded-3" required>
            </div>

            <div>
              <label for="edit_status_akun" class="form-label small fw-semibold">Status Akun</label>
              <select id="edit_status_akun" name="status_akun" class="form-select rounded-3">
                <option value="aktif">Aktif</option>
                <option value="nonaktif">Nonaktif</option>
              </select>
            </div>

            <div>
              <label for="edit_password_baru" class="form-label small fw-semibold">Password Baru (Opsional)</label>
              <input type="password" id="edit_password_baru" name="password_baru" class="form-control rounded-3" placeholder="Kosongkan jika tidak ingin mengganti password">
            </div>
          </div>

          <div class="modal-footer border-0 pt-0 px-4 pb-4">
            <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-tosca fw-semibold rounded-3">Simpan Perubahan</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script>
    document.addEventListener('DOMContentLoaded', function () {
      var modalEl = document.getElementById('modalEditAkun');
      if (!modalEl) return;

      document.querySelectorAll('.btn-edit-akun').forEach(function (btn) {
        btn.addEventListener('click', function () {
          document.getElementById('edit_id_akun').value = btn.getAttribute('data-id') || '';
          document.getElementById('edit_username_akun').value = btn.getAttribute('data-username') || '';
          document.getElementById('edit_nama_lengkap_akun').value = btn.getAttribute('data-nama') || '';
          document.getElementById('edit_status_akun').value = btn.getAttribute('data-status') || 'aktif';
          document.getElementById('edit_password_baru').value = '';

          if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
          }
        });
      });
    });
  </script>
<?php endif; ?>