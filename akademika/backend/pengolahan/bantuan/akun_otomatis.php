<?php

declare(strict_types=1);

/**
 * Mengubah tanggal lahir (mis. YYYY-MM-DD) menjadi format DDMMYYYY (contoh: 15081990).
 */
function formatTanggalLahirPassword(string $tanggalLahir): string
{
    $bersih = trim($tanggalLahir);
    if ($bersih === '') {
        return '123456';
    }

    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $bersih);
    if ($dt instanceof DateTimeImmutable) {
        return $dt->format('dmY');
    }

    $ts = strtotime($bersih);
    if ($ts !== false) {
        return date('dmY', $ts);
    }

    $angkaSaja = preg_replace('/\D+/', '', $bersih) ?? '';
    return strlen($angkaSaja) >= 6 ? $angkaSaja : '123456';
}

/**
 * Membuat atau memperbarui akun login di tabel `users` berdasarkan identifier (NIP/NIS) dan tanggal lahir.
 * Role didukung: 'guru' atau 'wali_murid'.
 */
function sinkronkanAkunOtomatis(
    PDO $pdo,
    string $identifier,
    string $namaLengkap,
    string $tanggalLahir,
    string $roleTujuan
): array {
    $username   = trim($identifier);
    $namaBersih = trim($namaLengkap) !== '' ? trim($namaLengkap) : $username;
    $roleBersih = strtolower(trim($roleTujuan));

    if ($username === '') {
        return ['sukses' => false, 'pesan' => 'NIP/NIS kosong, akun otomatis dilewati.'];
    }

    if (!in_array($roleBersih, ['guru', 'wali_murid'], true)) {
        return ['sukses' => false, 'pesan' => 'Peran akun tidak valid.'];
    }

    $ambilKolom = static function (PDO $db, string $tabel): array {
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $tabel)) {
            return [];
        }
        $kolom = [];
        $stmt  = $db->query("SHOW COLUMNS FROM `{$tabel}`");
        if ($stmt) {
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                if (!empty($row['Field'])) {
                    $kolom[] = (string) $row['Field'];
                }
            }
        }
        return $kolom;
    };

    $adaTabel = static function (PDO $db, string $tabel): bool {
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $tabel)) {
            return false;
        }
        $stmt = $db->query("SHOW TABLES LIKE " . $db->quote($tabel));
        return (bool) ($stmt && $stmt->fetchColumn());
    };

    if (!$adaTabel($pdo, 'users')) {
        return ['sukses' => false, 'pesan' => 'Tabel users belum tersedia.'];
    }

    $kolomUsers = $ambilKolom($pdo, 'users');

    $kolomPassword = 'password';
    foreach (['password', 'password_hash', 'kata_sandi'] as $kandidatPw) {
        if (in_array($kandidatPw, $kolomUsers, true)) {
            $kolomPassword = $kandidatPw;
            break;
        }
    }

    $kolomNama = null;
    foreach (['nama_lengkap', 'nama', 'full_name'] as $kandidatNama) {
        if (in_array($kandidatNama, $kolomUsers, true)) {
            $kolomNama = $kandidatNama;
            break;
        }
    }

    $passwordAwal = formatTanggalLahirPassword($tanggalLahir);
    $passwordHash = password_hash($passwordAwal, PASSWORD_DEFAULT);

    $stmtCari = $pdo->prepare('SELECT id FROM `users` WHERE LOWER(`username`) = LOWER(:username) LIMIT 1');
    $stmtCari->execute(['username' => $username]);
    $userId = (int) ($stmtCari->fetchColumn() ?: 0);

    if ($userId > 0) {
        $setParts = ["`{$kolomPassword}` = :password_val"];
        $params   = [
            'password_val' => $passwordHash,
            'id'           => $userId,
        ];

        if ($kolomNama !== null) {
            $setParts[]      = "`{$kolomNama}` = :nama_val";
            $params['nama_val'] = $namaBersih;
        }
        if (in_array('status_akun', $kolomUsers, true)) {
            $setParts[]            = "`status_akun` = 'aktif'";
        } elseif (in_array('status', $kolomUsers, true)) {
            $setParts[]          = "`status` = 'aktif'";
        }

        $sqlUpdate = 'UPDATE `users` SET ' . implode(', ', $setParts) . ' WHERE `id` = :id';
        $stmtUpd   = $pdo->prepare($sqlUpdate);
        $stmtUpd->execute($params);
    } else {
        $cols = ['username', $kolomPassword];
        $vals = [
            'username'     => $username,
            'password_val' => $passwordHash,
        ];

        if ($kolomNama !== null) {
            $cols[]         = $kolomNama;
            $vals['nama_val'] = $namaBersih;
        }
        if (in_array('status_akun', $kolomUsers, true)) {
            $cols[]                = 'status_akun';
            $vals['status_akun_val'] = 'aktif';
        } elseif (in_array('status', $kolomUsers, true)) {
            $cols[]             = 'status';
            $vals['status_val'] = 'aktif';
        }
        if (in_array('role', $kolomUsers, true)) {
            $cols[]           = 'role';
            $vals['role_val'] = $roleBersih;
        } elseif (in_array('peran', $kolomUsers, true)) {
            $cols[]            = 'peran';
            $vals['peran_val'] = $roleBersih;
        }

        $placeholders = [];
        $execParams   = [];
        foreach ($cols as $col) {
            if ($col === 'username') {
                $placeholders[]          = ':username';
                $execParams['username']  = $vals['username'];
            } elseif ($col === $kolomPassword) {
                $placeholders[]              = ':password_val';
                $execParams['password_val']  = $vals['password_val'];
            } elseif ($col === $kolomNama) {
                $placeholders[]            = ':nama_val';
                $execParams['nama_val']    = $vals['nama_val'];
            } elseif ($col === 'status_akun') {
                $placeholders[]                = ':status_akun_val';
                $execParams['status_akun_val']  = $vals['status_akun_val'];
            } elseif ($col === 'status') {
                $placeholders[]             = ':status_val';
                $execParams['status_val']   = $vals['status_val'];
            } elseif ($col === 'role' || $col === 'peran') {
                $placeholders[]           = ':role_val';
                $execParams['role_val']   = $vals['role_val'];
            }
        }

        $sqlInsert = sprintf(
            'INSERT INTO `users` (%s) VALUES (%s)',
            implode(', ', array_map(static fn(string $c): string => "`{$c}`", $cols)),
            implode(', ', $placeholders)
        );
        $stmtIns = $pdo->prepare($sqlInsert);
        $stmtIns->execute($execParams);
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
                $stmtCekUr->execute(['uid' => $userId, 'role_val' => $roleBersih]);
                if ((int) $stmtCekUr->fetchColumn() === 0) {
                    $stmtInsUr = $pdo->prepare(
                        "INSERT INTO `user_roles` (`user_id`, `{$kolomPeranUr}`) VALUES (:uid, :role_val)"
                    );
                    $stmtInsUr->execute(['uid' => $userId, 'role_val' => $roleBersih]);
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
                    $stmtRole = $pdo->prepare("SELECT `id` FROM `roles` WHERE LOWER(`{$kolomNamaR}`) = LOWER(:role_val) LIMIT 1");
                    $stmtRole->execute(['role_val' => $roleBersih]);
                    $roleId = (int) ($stmtRole->fetchColumn() ?: 0);
                    if ($roleId > 0) {
                        $stmtCekUr = $pdo->prepare('SELECT COUNT(*) FROM `user_roles` WHERE `user_id` = :uid AND `role_id` = :rid');
                        $stmtCekUr->execute(['uid' => $userId, 'rid' => $roleId]);
                        if ((int) $stmtCekUr->fetchColumn() === 0) {
                            $stmtInsUr = $pdo->prepare('INSERT INTO `user_roles` (`user_id`, `role_id`) VALUES (:uid, :rid)');
                            $stmtInsUr->execute(['uid' => $userId, 'rid' => $roleId]);
                        }
                    }
                }
            }
        }
    }

    return [
        'sukses'        => true,
        'user_id'       => $userId,
        'username'      => $username,
        'password_awal' => $passwordAwal,
        'role'          => $roleBersih,
    ];
}