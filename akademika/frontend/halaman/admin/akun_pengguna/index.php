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

$pilihKolom = static function (array $kolom, array $kandidat): ?string {
    foreach ($kandidat as $k) {
        if (in_array($k, $kolom, true)) {
            return $k;
        }
    }
    return null;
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
            $namaLengkap = trim((string) ($_POST['nama_lengkap'] ?? ''));
            $username    = trim((string) ($_POST['username'] ?? ''));
            $password    = (string) ($_POST['password'] ?? ($_POST['password_awal'] ?? ''));
            $roleTujuan  = strtolower(trim((string) ($_POST['peran'] ?? ($_POST['role_tujuan'] ?? ''))));

            $labelIdPeran = 'Username / ID';

            if ($namaLengkap === '' || $username === '' || $password === '') {
                throw new RuntimeException("Peran, {$labelIdPeran}, nama lengkap, dan password wajib diisi.");
            }
            if (!preg_match('/^[a-zA-Z0-9_.-]{3,60}$/', $username)) {
                throw new RuntimeException("{$labelIdPeran} hanya boleh berisi huruf, angka, titik, strip, atau underscore (3-60 karakter).");
            }
            if (strlen($password) < 6) {
                throw new RuntimeException('Password awal minimal 6 karakter.');
            }
            if (!in_array($roleTujuan, $peranValid, true)) {
                throw new RuntimeException('Pilih peran akun yang valid.');
            }

            // Cek duplikat Username / ID (case-insensitive)
            $stmtCari = $pdo->prepare('SELECT `id` FROM `users` WHERE LOWER(`username`) = LOWER(:username) LIMIT 1');
            $stmtCari->execute(['username' => $username]);
            $existingUserId = (int) ($stmtCari->fetchColumn() ?: 0);

            if ($existingUserId > 0) {
                throw new RuntimeException("Username / ID \"{$username}\" sudah terdaftar. Silakan gunakan Username / ID lain.");
            }

            $hashPassword = password_hash($password, PASSWORD_DEFAULT);

            $pdo->beginTransaction();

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

            // Hanya membuat akun di `users` (dan relasi peran di `user_roles` jika ada);
            // tidak otomatis menyisipkan data ke `wali_murid` atau `wali_murid_siswa`.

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

            $pdo->commit();
            $setFlash('success', "Akun \"{$usernameTetap}\" berhasil diperbarui (Username / ID tetap tidak diubah).");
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
$daftarSiswaWali         = [];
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
        $kolomWms     = $hasWms ? $ambilKolom($pdo, 'wali_murid_siswa') : [];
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

        $nisByUserId   = [];
        $siswaInfoById = [];

        if ($hasSiswa) {
            $kolPkS   = $pilihKolom($kolomSiswa, ['id', 'id_siswa']);
            $kolNamaS = $pilihKolom($kolomSiswa, ['nama_siswa', 'nama_lengkap', 'nama']);
            $kolNisS  = $pilihKolom($kolomSiswa, ['nis', 'nisn']);

            if ($kolPkS !== null && $kolNamaS !== null) {
                $selS = ["`{$kolPkS}` AS `id`", "`{$kolNamaS}` AS `nama_siswa`"];
                $selS[] = $kolNisS !== null ? "`{$kolNisS}` AS `nis`" : "'' AS `nis`";
                $stmtS = $pdo->query('SELECT ' . implode(', ', $selS) . " FROM `siswa` ORDER BY `{$kolNamaS}` ASC");
                if ($stmtS) {
                    foreach ($stmtS->fetchAll(PDO::FETCH_ASSOC) as $sRow) {
                        $sidStr = trim((string) ($sRow['id'] ?? ''));
                        $nisStr = trim((string) ($sRow['nis'] ?? ''));
                        $namaS  = trim((string) ($sRow['nama_siswa'] ?? ''));
                        if ($sidStr !== '') {
                            $siswaInfoById[$sidStr] = [
                                'nis'  => $nisStr,
                                'nama' => $namaS,
                            ];
                            $daftarSiswaWali[] = [
                                'id'         => $sidStr,
                                'nis'        => $nisStr,
                                'nama_siswa' => $namaS,
                            ];
                        }
                    }
                }
            }
        }

        $widToUid  = [];
        $kolPkW    = $pilihKolom($kolomWali, ['id', 'id_wali_murid', 'id_wali']);
        $kolUserW  = $pilihKolom($kolomWali, ['user_id', 'id_user']);
        $kolSiswaW = $pilihKolom($kolomWali, ['siswa_id', 'id_siswa', 'anak_id']);

        if ($hasWaliMurid && $kolPkW !== null && $kolUserW !== null) {
            $stmtMapWm = $pdo->query("SELECT `{$kolPkW}` AS `wid`, `{$kolUserW}` AS `uid`" . ($kolSiswaW !== null ? ", `{$kolSiswaW}` AS `sid`" : '') . ' FROM `wali_murid`');
            if ($stmtMapWm) {
                foreach ($stmtMapWm->fetchAll(PDO::FETCH_ASSOC) as $mRow) {
                    $widMap = trim((string) ($mRow['wid'] ?? ''));
                    $uidMap = (int) ($mRow['uid'] ?? 0);
                    $sidMap = trim((string) ($mRow['sid'] ?? ''));
                    if ($widMap !== '') {
                        $widToUid[$widMap] = $uidMap;
                    }
                    if ($uidMap > 0 && $sidMap !== '' && isset($siswaInfoById[$sidMap]) && $siswaInfoById[$sidMap]['nis'] !== '') {
                        $nisByUserId[$uidMap][] = $siswaInfoById[$sidMap]['nis'];
                    }
                }
            }
        }

        $kolWaliR  = $pilihKolom($kolomWms, ['wali_murid_id', 'id_wali_murid', 'id_wali']);
        $kolSiswaR = $pilihKolom($kolomWms, ['siswa_id', 'id_siswa']);
        if ($hasWms && $kolWaliR !== null && $kolSiswaR !== null && $siswaInfoById !== []) {
            $stmtWms = $pdo->query("SELECT `{$kolWaliR}` AS `wid`, `{$kolSiswaR}` AS `sid` FROM `wali_murid_siswa`");
            if ($stmtWms) {
                foreach ($stmtWms->fetchAll(PDO::FETCH_ASSOC) as $relRow) {
                    $widRel = trim((string) ($relRow['wid'] ?? ''));
                    $sidRel = trim((string) ($relRow['sid'] ?? ''));
                    if ($widRel !== '' && isset($siswaInfoById[$sidRel])) {
                        $nisStr = $siswaInfoById[$sidRel]['nis'];
                        if ($nisStr !== '') {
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
                <option value="guru">Guru</option>
                <option value="wali_murid">Wali Murid</option>
                <option value="kepala_sekolah">Kepala Sekolah</option>
                <option value="admin">Admin</option>
              </select>
            </div>
            <div class="col-md-4">
              <label id="label_username_akun" for="username_akun" class="form-label small fw-semibold">Username / ID</label>
              <input type="text" id="username_akun" name="username" class="form-control rounded-3" placeholder="Masukkan Username / ID" required>
            </div>
            <div class="col-md-4">
              <label id="label_nama_lengkap_akun" for="nama_lengkap_akun" class="form-label small fw-semibold">Nama Lengkap</label>
              <input type="text" id="nama_lengkap_akun" name="nama_lengkap" class="form-control rounded-3" placeholder="Masukkan nama lengkap" required>
            </div>

            <div class="col-md-6" id="wrapper_nis_nama_anak" style="display: none;">
              <label for="siswa_id_anak" class="form-label small fw-semibold">NIS &amp; Nama Anak</label>
              <select id="siswa_id_anak" name="siswa_id" class="form-select rounded-3">
                <option value="">-- Pilih NIS &amp; Nama Anak --</option>
                <?php foreach ($daftarSiswaWali as $swItem): ?>
                  <?php
                    $idSw    = (string) ($swItem['id'] ?? '');
                    $nisSw   = (string) ($swItem['nis'] ?? '');
                    $namaSw  = (string) ($swItem['nama_siswa'] ?? '');
                    $labelSw = $nisSw !== '' ? "{$nisSw} - {$namaSw}" : $namaSw;
                  ?>
                  <option value="<?= $escape($idSw); ?>" data-nis="<?= $escape($nisSw); ?>">
                    <?= $escape($labelSw); ?>
                  </option>
                <?php endforeach; ?>
              </select>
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
        var wrapperAnak = document.getElementById('wrapper_nis_nama_anak');
        var selectAnak = document.getElementById('siswa_id_anak');

        var perRole = {
          guru: {
            labelUsername: 'Username / ID',
            placeholderUsername: 'Masukkan Username / ID',
            labelNama: 'Nama Lengkap',
            placeholderNama: 'Masukkan nama lengkap'
          },
          wali_murid: {
            labelUsername: 'Username / ID',
            placeholderUsername: 'Masukkan Username / ID',
            labelNama: 'Nama Lengkap Orang Tua',
            placeholderNama: 'Masukkan nama lengkap orang tua'
          },
          kepala_sekolah: {
            labelUsername: 'Username / ID',
            placeholderUsername: 'Masukkan Username / ID',
            labelNama: 'Nama Lengkap',
            placeholderNama: 'Masukkan nama lengkap'
          },
          admin: {
            labelUsername: 'Username / ID',
            placeholderUsername: 'Masukkan Username / ID',
            labelNama: 'Nama Lengkap',
            placeholderNama: 'Masukkan nama lengkap'
          }
        };

        function perbaruiKolomPeran() {
          var role = selectPeran ? selectPeran.value : 'guru';
          var cfg = perRole[role] || perRole.guru;

          if (labelUsername) labelUsername.textContent = cfg.labelUsername;
          if (inputUsername) inputUsername.placeholder = cfg.placeholderUsername;
          if (labelNamaLengkap) labelNamaLengkap.textContent = cfg.labelNama;
          if (inputNamaLengkap) inputNamaLengkap.placeholder = cfg.placeholderNama;

          if (wrapperAnak) {
            var isWali = role === 'wali_murid';
            wrapperAnak.style.display = isWali ? '' : 'none';
            if (!isWali && selectAnak) {
              selectAnak.value = '';
            }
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
                  <?= count($daftarAkunGuru); ?> Akun Terdaftar &middot; Username / ID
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
                  <?= count($daftarAkunWaliMurid); ?> Akun Terdaftar &middot; Username / ID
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
                  <?= count($daftarAkunKepalaSekolah); ?> Akun Terdaftar &middot; Username / ID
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
                  <?= count($daftarAkunAdmin); ?> Akun Terdaftar &middot; Username / ID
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
                <th>Username / ID</th>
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
              <label for="edit_username_akun" class="form-label small fw-semibold">Username / ID (Tidak Bisa Diedit)</label>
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