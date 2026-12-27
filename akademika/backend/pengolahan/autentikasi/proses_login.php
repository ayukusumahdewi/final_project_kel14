<?php

declare(strict_types=1);

$muatFile = static function (array $kandidat): void {
    foreach ($kandidat as $path) {
        if (is_file($path)) {
            require_once $path;
            return;
        }
    }
};

$muatFile([
    __DIR__ . '/../bantuan/token_keamanan.php',
    __DIR__ . '/../../bantuan/token_keamanan.php',
]);

$muatFile([
    __DIR__ . '/../bantuan/validasi.php',
    __DIR__ . '/../../bantuan/validasi.php',
]);

$muatFile([
    __DIR__ . '/../bantuan/functions.php',
    __DIR__ . '/../../bantuan/functions.php',
]);

$muatFile([
    __DIR__ . '/../konfigurasi/Database.php',
    __DIR__ . '/../../konfigurasi/Database.php',
]);

$muatFile([
    __DIR__ . '/../kelas/User.php',
    __DIR__ . '/../../kelas/User.php',
]);

$muatFile([
    __DIR__ . '/../kelas/LogAktivitas.php',
    __DIR__ . '/../../kelas/LogAktivitas.php',
]);

if (function_exists('mulaiSessionAman')) {
    mulaiSessionAman();
} elseif (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$alihkanLogin = static function (?string $tipe = null, ?string $pesan = null): never {
    if ($tipe !== null && $pesan !== null) {
        if (function_exists('setFlashPesan')) {
            setFlashPesan($tipe, $pesan);
        } else {
            $_SESSION['error_login'] = $pesan;
        }
    }
    if (function_exists('redirectKe')) {
        redirectKe('../../../login.php');
    }
    header('Location: ../../../login.php');
    exit;
};

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    $alihkanLogin();
}

$token = $_POST['token_keamanan_form'] ?? null;
if (function_exists('validasiTokenKeamanan') && !validasiTokenKeamanan(is_string($token) ? $token : null)) {
    $alihkanLogin('danger', 'Token keamanan form tidak valid. Silakan muat ulang halaman login.');
}

$rawUsername = (string) ($_POST['username'] ?? $_POST['identifier'] ?? '');
$username    = function_exists('bersihkanTeks') ? bersihkanTeks($rawUsername) : trim($rawUsername);
$password    = (string) ($_POST['password'] ?? '');

$kosong = function_exists('wajibDiisi') ? !wajibDiisi($username) : ($username === '');
if ($kosong || $password === '') {
    $alihkanLogin('danger', 'ID / Username dan password wajib diisi.');
}

$normalisasiRole = static function (mixed $rawRole): string {
    if (is_array($rawRole)) {
        $rawRole = implode(',', array_map('strval', $rawRole));
    }
    $teks = trim((string) $rawRole);
    if ($teks === '') {
        return '';
    }
    if (str_starts_with($teks, '[')) {
        $decoded = json_decode($teks, true);
        if (is_array($decoded) && $decoded !== []) {
            $teks = (string) ($decoded[0] ?? '');
        }
    }
    if (str_contains($teks, ',')) {
        $parts = array_map('trim', explode(',', $teks));
        $teks  = (string) ($parts[0] ?? '');
    }
    $bersih = str_replace(['-', ' '], '_', strtolower(trim($teks, " \t\n\r\0\x0B\"'")));
    return match ($bersih) {
        'guru', 'teacher'                                => 'guru',
        'wali_murid', 'walimurid', 'wali', 'orang_tua'   => 'wali_murid',
        'kepala_sekolah', 'kepsek', 'headmaster'         => 'kepala_sekolah',
        'admin', 'administrator'                         => 'admin',
        default                                          => $bersih,
    };
};

try {
    $db        = new Database();
    $pdo       = $db->getKoneksi();
    $userModel = new User($pdo);
    $logModel  = class_exists('LogAktivitas') ? new LogAktivitas($pdo) : null;

    $user = $userModel->verifikasiLogin($username, $password);
    if (!is_array($user) || $user === []) {
        if ($logModel !== null) {
            $logModel->catat(
                null,
                $username,
                'tamu',
                'LOGIN_GAGAL',
                'Percobaan login gagal untuk identitas: ' . $username,
                $username
            );
        }
        $alihkanLogin('danger', 'ID / Username atau password salah, atau akun belum aktif.');
    }

    $statusAkun = strtolower((string) ($user['status_akun'] ?? 'aktif'));
    if ($statusAkun === 'menunggu') {
        if ($logModel !== null) {
            $logModel->catat(
                isset($user['id']) ? (int) $user['id'] : null,
                (string) ($user['nama_lengkap'] ?? $username),
                'tamu',
                'LOGIN_MENUNGGU_ACC',
                'Percobaan login akun menunggu ACC admin: ' . $username,
                $username
            );
        }
        $alihkanLogin('warning', 'Akun Anda masih menunggu persetujuan (ACC) dari admin.');
    }

    if ($statusAkun === 'ditolak') {
        if ($logModel !== null) {
            $logModel->catat(
                isset($user['id']) ? (int) $user['id'] : null,
                (string) ($user['nama_lengkap'] ?? $username),
                'tamu',
                'LOGIN_DITOLAK',
                'Percobaan login akun yang ditolak: ' . $username,
                $username
            );
        }
        $alihkanLogin('danger', 'Pengajuan akun Anda telah ditolak oleh admin.');
    }

    $userId           = (int) ($user['id'] ?? $user['id_user'] ?? 0);
    $daftarRole       = method_exists($userModel, 'ambilDaftarRole') ? $userModel->ambilDaftarRole($userId) : [];
    $namaRoleDimiliki = [];

    if (is_array($daftarRole)) {
        foreach ($daftarRole as $r) {
            $nilaiRole = is_array($r) ? ($r['nama_role'] ?? ($r['role'] ?? '')) : $r;
            $normRole  = $normalisasiRole($nilaiRole);
            if ($normRole !== '') {
                $namaRoleDimiliki[] = $normRole;
            }
        }
    }

    if ($namaRoleDimiliki === []) {
        foreach (['role', 'role_aktif', 'daftar_role', 'level', 'hak_akses'] as $kolR) {
            $normKol = $normalisasiRole($user[$kolR] ?? '');
            if ($normKol !== '') {
                $namaRoleDimiliki[] = $normKol;
            }
        }
    }

    $namaRoleDimiliki = array_values(array_unique($namaRoleDimiliki));

    if (
        $namaRoleDimiliki === []
        && (strtolower($username) === 'admin' || strtolower((string) ($user['username'] ?? '')) === 'admin' || $userId === 1)
    ) {
        $namaRoleDimiliki = ['admin'];
    }

    $rawPilihan  = (string) ($_POST['role_pilihan'] ?? $_POST['login_sebagai'] ?? '');
    $pilihanRole = $normalisasiRole(function_exists('bersihkanTeks') ? bersihkanTeks($rawPilihan) : trim($rawPilihan));
    $jalurLogin  = strtolower(trim((string) ($_POST['jalur_login'] ?? '')));

    $roleTerpilih = null;

    if ($jalurLogin === 'wali_murid' || $pilihanRole === 'wali_murid') {
        if (!in_array('wali_murid', $namaRoleDimiliki, true)) {
            $alihkanLogin('danger', 'Akun ini tidak terdaftar sebagai Wali Murid.');
        }
        $roleTerpilih = 'wali_murid';
    } elseif ($pilihanRole === 'admin') {
        if (!in_array('admin', $namaRoleDimiliki, true)) {
            $alihkanLogin('danger', 'Akun ini tidak memiliki akses sebagai Admin.');
        }
        $roleTerpilih = 'admin';
    } elseif ($pilihanRole === 'kepala_sekolah') {
        if (!in_array('kepala_sekolah', $namaRoleDimiliki, true)) {
            $alihkanLogin('danger', 'Akun ini tidak memiliki akses sebagai Kepala Sekolah.');
        }
        $roleTerpilih = 'kepala_sekolah';
    } elseif ($pilihanRole === 'guru') {
        if (!in_array('guru', $namaRoleDimiliki, true)) {
            $alihkanLogin('danger', 'Akun ini tidak memiliki akses sebagai Guru.');
        }
        $roleTerpilih = 'guru';
    } else {
        $roleTerpilih = $namaRoleDimiliki[0] ?? null;
    }

    if (!is_string($roleTerpilih) || $roleTerpilih === '') {
        $alihkanLogin('danger', 'Peran aktif akun tidak ditemukan.');
    }

    session_regenerate_id(true);

    $sekarang       = time();
    $namaTampilUser = (string) ($user['nama_lengkap'] ?? ($user['nama'] ?? ($user['username'] ?? $username)));
    $usernameFinal  = (string) ($user['username'] ?? $username);

    $_SESSION['user_id']          = $userId;
    $_SESSION['username']         = $usernameFinal;
    $_SESSION['nama_lengkap']     = $namaTampilUser;
    $_SESSION['daftar_role']      = $namaRoleDimiliki;
    $_SESSION['role_aktif']       = $roleTerpilih;
    $_SESSION['role']             = $roleTerpilih;
    $_SESSION['waktu_login_awal']   = $sekarang;
    $_SESSION['aktivitas_terakhir'] = $sekarang;
    $_SESSION['last_activity']      = $sekarang;

    if (method_exists($userModel, 'perbaruiTerakhirLogin')) {
        $userModel->perbaruiTerakhirLogin($userId);
    }

    if ($logModel !== null) {
        $logModel->catat(
            $userId,
            $namaTampilUser,
            $roleTerpilih,
            'LOGIN',
            'Pengguna berhasil login dengan peran aktif: ' . $roleTerpilih,
            $usernameFinal
        );
    }

    if (function_exists('setFlashPesan')) {
        setFlashPesan('success', 'Selamat datang kembali, ' . $namaTampilUser . '!');
    }

    if (function_exists('redirectKe')) {
        redirectKe('../../../index.php');
    }
    header('Location: ../../../index.php');
    exit;
} catch (Throwable $e) {
    error_log('Error proses_login.php: ' . $e->getMessage());
    $alihkanLogin('danger', 'Terjadi kesalahan pada server saat memproses login.');
}