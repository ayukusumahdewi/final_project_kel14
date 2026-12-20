<?php

declare(strict_types=1);

ini_set('display_errors', '1');
error_reporting(E_ALL);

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
if (!empty($_POST['redirect_ke']) && is_string($_POST['redirect_ke'])) {
    $halamanTujuan = trim($_POST['redirect_ke']);
    if (preg_match('/^[a-zA-Z0-9_]+$/', $halamanTujuan)) {
        $redirectUrl = '../../../index.php?halaman=' . $halamanTujuan;
    }
}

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
        setFlashPesan('danger', 'Akses ditolak. Hanya Admin yang dapat menyimpan akun.');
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

$namaLengkap  = trim((string) ($_POST['nama_lengkap'] ?? ''));
$username     = trim((string) ($_POST['username'] ?? ($_POST['nis'] ?? ($_POST['nip'] ?? ''))));
$passwordAwal = (string) ($_POST['password_awal'] ?? ($_POST['password'] ?? ''));
$roleTujuan   = strtolower(trim((string) ($_POST['role_tujuan'] ?? ($_POST['role'] ?? ($_POST['peran'] ?? '')))));

if (str_contains($roleTujuan, 'wali')) {
    $roleTujuan = 'wali_murid';
} elseif (str_contains($roleTujuan, 'guru')) {
    $roleTujuan = 'guru';
}

if ($namaLengkap === '' || $username === '' || $passwordAwal === '') {
    if (function_exists('setFlashPesan')) {
        setFlashPesan('danger', 'Peran, NIP/NIS (Username), Nama Lengkap, dan Password wajib diisi.');
    }
    $kembali($redirectUrl);
}

if (!in_array($roleTujuan, ['guru', 'wali_murid'], true)) {
    if (function_exists('setFlashPesan')) {
        setFlashPesan('danger', 'Peran akun tidak valid. Pilih Guru atau Wali Murid.');
    }
    $kembali($redirectUrl);
}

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

    $kolomUsers = [];
    foreach ($pdo->query('SHOW COLUMNS FROM `users`')->fetchAll(PDO::FETCH_ASSOC) as $col) {
        if (!empty($col['Field'])) {
            $kolomUsers[] = (string) $col['Field'];
        }
    }

    $kolNama = in_array('nama_lengkap', $kolomUsers, true) ? 'nama_lengkap' : 'nama';
    $kolPw   = in_array('password', $kolomUsers, true) ? 'password' : 'password_hash';
    $hashPw  = password_hash($passwordAwal, PASSWORD_DEFAULT);

    $pdo->beginTransaction();

    $stmtCari = $pdo->prepare('SELECT `id` FROM `users` WHERE LOWER(`username`) = LOWER(:username) LIMIT 1');
    $stmtCari->execute([':username' => $username]);
    $userId = (int) ($stmtCari->fetchColumn() ?: 0);

    if ($userId > 0) {
        $setSql = ["`{$kolNama}` = :nama", "`{$kolPw}` = :pw"];
        $params = [':nama' => $namaLengkap, ':pw' => $hashPw, ':id' => $userId];
        if (in_array('role', $kolomUsers, true)) {
            $setSql[] = '`role` = :role';
            $params[':role'] = $roleTujuan;
        }
        if (in_array('status_akun', $kolomUsers, true)) {
            $setSql[] = "`status_akun` = 'aktif'";
        }
        $stmtUpd = $pdo->prepare('UPDATE `users` SET ' . implode(', ', $setSql) . ' WHERE `id` = :id');
        $stmtUpd->execute($params);
    } else {
        $cols = ['username', $kolNama, $kolPw];
        $vals = [':username' => $username, ':nama' => $namaLengkap, ':pw' => $hashPw];
        if (in_array('role', $kolomUsers, true)) {
            $cols[] = 'role';
            $vals[':role'] = $roleTujuan;
        }
        if (in_array('status_akun', $kolomUsers, true)) {
            $cols[] = 'status_akun';
            $vals[':status_akun'] = 'aktif';
        }
        $placeholders = array_map(static fn(string $c): string => ':' . $c, $cols);
        $sqlIns = sprintf(
            'INSERT INTO `users` (%s) VALUES (%s)',
            implode(', ', array_map(static fn(string $c): string => "`{$c}`", $cols)),
            implode(', ', $placeholders)
        );
        $stmtIns = $pdo->prepare($sqlIns);
        $stmtIns->execute($vals);
        $userId = (int) $pdo->lastInsertId();
    }

    if ($userId > 0 && $roleTujuan === 'wali_murid') {
        $cekWm = $pdo->query("SHOW TABLES LIKE 'wali_murid'");
        if ($cekWm && $cekWm->fetchColumn()) {
            $stmtCekWm = $pdo->prepare('SELECT `id` FROM `wali_murid` WHERE `user_id` = :uid LIMIT 1');
            $stmtCekWm->execute([':uid' => $userId]);
            if (!$stmtCekWm->fetchColumn()) {
                $kolWm = [];
                foreach ($pdo->query('SHOW COLUMNS FROM `wali_murid`')->fetchAll(PDO::FETCH_ASSOC) as $col) {
                    if (!empty($col['Field'])) {
                        $kolWm[] = (string) $col['Field'];
                    }
                }
                $wmCols = [];
                $wmVals = [];
                if (in_array('user_id', $kolWm, true)) {
                    $wmCols[] = 'user_id';
                    $wmVals[':user_id'] = $userId;
                }
                if (in_array('nama_wali', $kolWm, true)) {
                    $wmCols[] = 'nama_wali';
                    $wmVals[':nama_wali'] = $namaLengkap;
                }
                if (in_array('hubungan', $kolWm, true)) {
                    $wmCols[] = 'hubungan';
                    $wmVals[':hubungan'] = 'Wali';
                }
                if ($wmCols !== []) {
                    $sqlWm = sprintf(
                        'INSERT INTO `wali_murid` (%s) VALUES (%s)',
                        implode(', ', array_map(static fn(string $c): string => "`{$c}`", $wmCols)),
                        implode(', ', array_map(static fn(string $c): string => ':' . $c, $wmCols))
                    );
                    $pdo->prepare($sqlWm)->execute($wmVals);
                }
            }
        }
    }

    $pdo->commit();

    if (function_exists('setFlashPesan')) {
        setFlashPesan('success', 'Akun ' . $username . ' (' . $namaLengkap . ') berhasil disimpan.');
    }
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if (function_exists('setFlashPesan')) {
        setFlashPesan('danger', 'Gagal menyimpan akun: ' . $e->getMessage());
    }
}

$kembali($redirectUrl);