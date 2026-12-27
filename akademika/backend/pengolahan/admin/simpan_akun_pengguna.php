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
    }
    $_SESSION['flash_pesan'] = ['tipe' => $tipe, 'pesan' => $teks];
    $_SESSION['flash']       = ['tipe' => $tipe, 'pesan' => $teks];
};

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
    $setPesan('danger', 'Token keamanan tidak valid. Silakan muat ulang halaman dan coba lagi.');
    header('Location: ' . $redirectUrl);
    exit;
}

$namaLengkap  = trim((string) ($_POST['nama_lengkap'] ?? ($_POST['nama_wali'] ?? ($_POST['nama'] ?? ''))));
$username     = trim((string) ($_POST['username'] ?? ($_POST['nis'] ?? ($_POST['nip'] ?? ($_POST['id_pengguna'] ?? '')))));
$nisAnak      = trim((string) ($_POST['nis_anak'] ?? ''));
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
    $setPesan('danger', 'Peran, ID / Username, Nama Lengkap, dan Password wajib diisi.');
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
    if (!$adaTabel($pdo, 'users')) {
        throw new RuntimeException('Tabel users belum tersedia di database.');
    }

    $kolUsers  = $ambilKolom($pdo, 'users');
    $kolPkUser = in_array('id', $kolUsers, true) ? 'id' : (in_array('id_user', $kolUsers, true) ? 'id_user' : null);
    if ($kolPkUser === null || !in_array('username', $kolUsers, true)) {
        throw new RuntimeException('Struktur kolom tabel users tidak sesuai.');
    }

    // Jika peran wali murid dan NIS anak diisi, cari data siswa terlebih dahulu
    $siswaIdTerkait = 0;
    $kelasIdSiswa   = null;
    $tingkatSiswa   = null;

    if ($roleTujuan === 'wali_murid' && $nisAnak !== '') {
        if (!$adaTabel($pdo, 'siswa')) {
            throw new RuntimeException('Tabel siswa belum tersedia di database.');
        }
        $kolSiswa = $ambilKolom($pdo, 'siswa');
        if (!in_array('nis', $kolSiswa, true)) {
            throw new RuntimeException('Kolom nis pada tabel siswa tidak ditemukan.');
        }

        $selSiswa = ['`id`'];
        if (in_array('kelas_id', $kolSiswa, true)) {
            $selSiswa[] = '`kelas_id`';
        }
        if (in_array('tingkat', $kolSiswa, true)) {
            $selSiswa[] = '`tingkat`';
        }

        $stmtSiswa = $pdo->prepare(
            'SELECT ' . implode(', ', $selSiswa) . ' FROM `siswa` WHERE TRIM(`nis`) = :nis LIMIT 1'
        );
        $stmtSiswa->execute([':nis' => $nisAnak]);
        $rowSiswa = $stmtSiswa->fetch(PDO::FETCH_ASSOC);

        if (!$rowSiswa) {
            throw new RuntimeException("Siswa dengan NIS \"{$nisAnak}\" tidak ditemukan. Periksa kembali NIS anak.");
        }

        $siswaIdTerkait = (int) ($rowSiswa['id'] ?? 0);
        if (array_key_exists('kelas_id', $rowSiswa) && $rowSiswa['kelas_id'] !== null && $rowSiswa['kelas_id'] !== '') {
            $kelasIdSiswa = (int) $rowSiswa['kelas_id'];
        }
        if (array_key_exists('tingkat', $rowSiswa) && $rowSiswa['tingkat'] !== null && trim((string) $rowSiswa['tingkat']) !== '') {
            $tingkatSiswa = trim((string) $rowSiswa['tingkat']);
        }
    }

    $hashPassword = password_hash($passwordAwal, PASSWORD_DEFAULT);

    $stmtCari = $pdo->prepare("SELECT `{$kolPkUser}` AS `id` FROM `users` WHERE LOWER(`username`) = LOWER(:username) LIMIT 1");
    $stmtCari->execute([':username' => $username]);
    $existingUserId = (int) ($stmtCari->fetchColumn() ?: 0);

    $pdo->beginTransaction();

    if ($existingUserId > 0) {
        $setPartsU = [];
        $paramsU   = [':id' => $existingUserId];

        if (in_array('nama_lengkap', $kolUsers, true)) {
            $setPartsU[]              = '`nama_lengkap` = :nama_lengkap';
            $paramsU[':nama_lengkap'] = $namaLengkap;
        } elseif (in_array('nama', $kolUsers, true)) {
            $setPartsU[]      = '`nama` = :nama';
            $paramsU[':nama'] = $namaLengkap;
        }

        if (in_array('password', $kolUsers, true)) {
            $setPartsU[]              = '`password` = :password_val';
            $paramsU[':password_val'] = $hashPassword;
        }

        if (in_array('role', $kolUsers, true)) {
            $setPartsU[]          = '`role` = :role_val';
            $paramsU[':role_val'] = $roleTujuan;
        }

        if (in_array('role_aktif', $kolUsers, true)) {
            $setPartsU[]                = '`role_aktif` = :role_aktif_val';
            $paramsU[':role_aktif_val'] = $roleTujuan;
        }

        if (in_array('daftar_role', $kolUsers, true)) {
            $setPartsU[]                 = '`daftar_role` = :daftar_role_val';
            $paramsU[':daftar_role_val'] = $roleTujuan;
        }

        if (in_array('status_akun', $kolUsers, true)) {
            $setPartsU[] = "`status_akun` = 'aktif'";
        }

        if (in_array('status_aktif', $kolUsers, true)) {
            $setPartsU[] = '`status_aktif` = 1';
        }

        if ($setPartsU !== []) {
            $pdo->prepare('UPDATE `users` SET ' . implode(', ', $setPartsU) . " WHERE `{$kolPkUser}` = :id")
                ->execute($paramsU);
        }
        $userId = $existingUserId;
    } else {
        $insColsU = ['`username`'];
        $insValsU = [':username'];
        $paramsU  = [':username' => $username];

        if (in_array('nama_lengkap', $kolUsers, true)) {
            $insColsU[]               = '`nama_lengkap`';
            $insValsU[]               = ':nama_lengkap';
            $paramsU[':nama_lengkap'] = $namaLengkap;
        } elseif (in_array('nama', $kolUsers, true)) {
            $insColsU[]       = '`nama`';
            $insValsU[]       = ':nama';
            $paramsU[':nama'] = $namaLengkap;
        }

        if (in_array('password', $kolUsers, true)) {
            $insColsU[]               = '`password`';
            $insValsU[]               = ':password_val';
            $paramsU[':password_val'] = $hashPassword;
        }

        if (in_array('role', $kolUsers, true)) {
            $insColsU[]           = '`role`';
            $insValsU[]           = ':role_val';
            $paramsU[':role_val'] = $roleTujuan;
        }

        if (in_array('role_aktif', $kolUsers, true)) {
            $insColsU[]                 = '`role_aktif`';
            $insValsU[]                 = ':role_aktif_val';
            $paramsU[':role_aktif_val'] = $roleTujuan;
        }

        if (in_array('daftar_role', $kolUsers, true)) {
            $insColsU[]                  = '`daftar_role`';
            $insValsU[]                  = ':daftar_role_val';
            $paramsU[':daftar_role_val'] = $roleTujuan;
        }

        if (in_array('status_akun', $kolUsers, true)) {
            $insColsU[] = '`status_akun`';
            $insValsU[] = "'aktif'";
        }

        if (in_array('status_aktif', $kolUsers, true)) {
            $insColsU[] = '`status_aktif`';
            $insValsU[] = '1';
        }

        $pdo->prepare('INSERT INTO `users` (' . implode(', ', $insColsU) . ') VALUES (' . implode(', ', $insValsU) . ')')
            ->execute($paramsU);
        $userId = (int) $pdo->lastInsertId();
    }

    if ($userId > 0 && $adaTabel($pdo, 'roles') && $adaTabel($pdo, 'user_roles')) {
        $kolRoles = $ambilKolom($pdo, 'roles');
        $kolUr    = $ambilKolom($pdo, 'user_roles');
        $kolPkR   = in_array('id', $kolRoles, true) ? 'id' : (in_array('id_role', $kolRoles, true) ? 'id_role' : null);

        if ($kolPkR !== null && in_array('nama_role', $kolRoles, true) && in_array('user_id', $kolUr, true) && in_array('role_id', $kolUr, true)) {
            $stmtRole = $pdo->prepare("SELECT `{$kolPkR}` AS `id` FROM `roles` WHERE LOWER(TRIM(`nama_role`)) = LOWER(TRIM(:nama_role)) LIMIT 1");
            $stmtRole->execute([':nama_role' => $roleTujuan]);
            $roleId = (int) ($stmtRole->fetchColumn() ?: 0);

            if ($roleId <= 0) {
                $keteranganRole = match ($roleTujuan) {
                    'wali_murid'     => 'Akun Wali Murid',
                    'kepala_sekolah' => 'Akun Kepala Sekolah',
                    default          => 'Akun Guru',
                };
                if (in_array('keterangan', $kolRoles, true)) {
                    $pdo->prepare('INSERT INTO `roles` (`nama_role`, `keterangan`) VALUES (:nama_role, :keterangan)')
                        ->execute([':nama_role' => $roleTujuan, ':keterangan' => $keteranganRole]);
                } else {
                    $pdo->prepare('INSERT INTO `roles` (`nama_role`) VALUES (:nama_role)')
                        ->execute([':nama_role' => $roleTujuan]);
                }
                $roleId = (int) $pdo->lastInsertId();
            }

            if ($roleId > 0) {
                $stmtCekUr = $pdo->prepare('SELECT COUNT(*) FROM `user_roles` WHERE `user_id` = :user_id AND `role_id` = :role_id');
                $stmtCekUr->execute([':user_id' => $userId, ':role_id' => $roleId]);
                if ((int) $stmtCekUr->fetchColumn() === 0) {
                    $pdo->prepare('INSERT INTO `user_roles` (`user_id`, `role_id`) VALUES (:user_id, :role_id)')
                        ->execute([':user_id' => $userId, ':role_id' => $roleId]);
                }
            }
        }
    }

    if ($userId > 0 && $roleTujuan === 'wali_murid' && $adaTabel($pdo, 'wali_murid')) {
        $kolWm = $ambilKolom($pdo, 'wali_murid');
        if (in_array('user_id', $kolWm, true)) {
            $kolPkWm = in_array('id', $kolWm, true) ? 'id' : null;
            $stmtCekWm = $pdo->prepare('SELECT ' . ($kolPkWm !== null ? "`{$kolPkWm}`" : '1') . ' FROM `wali_murid` WHERE `user_id` = :uid LIMIT 1');
            $stmtCekWm->execute([':uid' => $userId]);
            $adaWm = $stmtCekWm->fetchColumn();

            $kolNamaWm = in_array('nama_wali', $kolWm, true)
                ? 'nama_wali'
                : (in_array('nama_wali_murid', $kolWm, true) ? 'nama_wali_murid' : (in_array('nama_lengkap', $kolWm, true) ? 'nama_lengkap' : null));

            $waliMuridId = 0;

            if ($adaWm !== false && $kolPkWm !== null) {
                $waliMuridId = (int) $adaWm;
                $setWm       = [];
                $paramsWmUpd = [':id' => $waliMuridId];

                if ($kolNamaWm !== null) {
                    $setWm[]            = "`{$kolNamaWm}` = :nama";
                    $paramsWmUpd[':nama'] = $namaLengkap;
                }
                if ($kelasIdSiswa !== null && in_array('kelas_id', $kolWm, true)) {
                    $setWm[]                = '`kelas_id` = :kelas_id';
                    $paramsWmUpd[':kelas_id'] = $kelasIdSiswa;
                }
                if ($tingkatSiswa !== null && in_array('tingkat', $kolWm, true)) {
                    $setWm[]                = '`tingkat` = :tingkat';
                    $paramsWmUpd[':tingkat'] = $tingkatSiswa;
                }

                if ($setWm !== []) {
                    $pdo->prepare('UPDATE `wali_murid` SET ' . implode(', ', $setWm) . " WHERE `{$kolPkWm}` = :id")
                        ->execute($paramsWmUpd);
                }
            } elseif ($adaWm === false) {
                $insColsWm = ['`user_id`'];
                $insValsWm = [':uid'];
                $paramsWm  = [':uid' => $userId];

                if ($kolNamaWm !== null) {
                    $insColsWm[]       = "`{$kolNamaWm}`";
                    $insValsWm[]       = ':nama';
                    $paramsWm[':nama'] = $namaLengkap;
                }
                if (in_array('hubungan', $kolWm, true)) {
                    $insColsWm[]           = '`hubungan`';
                    $insValsWm[]           = ':hubungan';
                    $paramsWm[':hubungan'] = 'Wali';
                }
                if ($kelasIdSiswa !== null && in_array('kelas_id', $kolWm, true)) {
                    $insColsWm[]           = '`kelas_id`';
                    $insValsWm[]           = ':kelas_id';
                    $paramsWm[':kelas_id'] = $kelasIdSiswa;
                }
                if ($tingkatSiswa !== null && in_array('tingkat', $kolWm, true)) {
                    $insColsWm[]          = '`tingkat`';
                    $insValsWm[]          = ':tingkat';
                    $paramsWm[':tingkat'] = $tingkatSiswa;
                }

                $pdo->prepare('INSERT INTO `wali_murid` (' . implode(', ', $insColsWm) . ') VALUES (' . implode(', ', $insValsWm) . ')')
                    ->execute($paramsWm);
                $waliMuridId = (int) $pdo->lastInsertId();
            }

            // Simpan relasi anak ke tabel wali_murid_siswa jika NIS anak diisi
            if ($waliMuridId > 0 && $siswaIdTerkait > 0 && $adaTabel($pdo, 'wali_murid_siswa')) {
                $kolWms = $ambilKolom($pdo, 'wali_murid_siswa');
                if (in_array('wali_murid_id', $kolWms, true) && in_array('siswa_id', $kolWms, true)) {
                    $stmtCekWms = $pdo->prepare(
                        'SELECT COUNT(*) FROM `wali_murid_siswa` WHERE `wali_murid_id` = :wid AND `siswa_id` = :sid'
                    );
                    $stmtCekWms->execute([':wid' => $waliMuridId, ':sid' => $siswaIdTerkait]);
                    if ((int) $stmtCekWms->fetchColumn() === 0) {
                        $pdo->prepare(
                            'INSERT INTO `wali_murid_siswa` (`wali_murid_id`, `siswa_id`) VALUES (:wid, :sid)'
                        )->execute([':wid' => $waliMuridId, ':sid' => $siswaIdTerkait]);
                    }
                }
            }
        }
    }

    $pdo->commit();

    $labelPeran = match ($roleTujuan) {
        'wali_murid'     => 'Wali Murid',
        'kepala_sekolah' => 'Kepala Sekolah',
        default          => 'Guru',
    };
    $infoAnak = ($roleTujuan === 'wali_murid' && $nisAnak !== '') ? " (terhubung ke NIS anak {$nisAnak})" : '';
    $setPesan('success', "Akun {$labelPeran} dengan username/ID \"{$username}\"{$infoAnak} berhasil disimpan.");
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $setPesan('danger', 'Gagal menyimpan akun: ' . $e->getMessage());
}

header('Location: ' . $redirectUrl);
exit;