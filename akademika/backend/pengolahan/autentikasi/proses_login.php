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

mulaiSessionAman();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectKe('../../../login.php');
}

$token = $_POST['token_keamanan_form'] ?? null;
if (!validasiTokenKeamanan(is_string($token) ? $token : null)) {
    setFlashPesan('danger', 'Token keamanan form tidak valid. Silakan muat ulang halaman login.');
    redirectKe('../../../login.php');
}

$username = bersihkanTeks($_POST['username'] ?? $_POST['identifier'] ?? '');
$password = (string) ($_POST['password'] ?? '');

if (!wajibDiisi($username) || $password === '') {
    setFlashPesan('danger', 'Username dan password wajib diisi.');
    redirectKe('../../../login.php');
}

$db        = new Database();
$pdo       = $db->getKoneksi();
$userModel = new User($pdo);
$logModel  = new LogAktivitas($pdo);

$user = $userModel->verifikasiLogin($username, $password);
if ($user === null) {
    $logModel->catat(
        null,
        $username,
        'tamu',
        'LOGIN_GAGAL',
        'Percobaan login gagal untuk username: ' . $username,
        $username
    );
    setFlashPesan('danger', 'Username atau password salah, atau akun belum aktif.');
    redirectKe('../../../login.php');
}

$statusAkun = strtolower((string) ($user['status_akun'] ?? 'aktif'));
if ($statusAkun === 'menunggu') {
    $logModel->catat(
        isset($user['id']) ? (int) $user['id'] : null,
        (string) ($user['nama_lengkap'] ?? $username),
        'tamu',
        'LOGIN_MENUNGGU_ACC',
        'Percobaan login akun menunggu ACC admin: ' . $username,
        $username
    );
    setFlashPesan('warning', 'Akun Anda masih menunggu persetujuan (ACC) dari admin.');
    redirectKe('../../../login.php');
}

if ($statusAkun === 'ditolak') {
    $logModel->catat(
        isset($user['id']) ? (int) $user['id'] : null,
        (string) ($user['nama_lengkap'] ?? $username),
        'tamu',
        'LOGIN_DITOLAK',
        'Percobaan login akun yang ditolak: ' . $username,
        $username
    );
    setFlashPesan('danger', 'Pengajuan akun Anda telah ditolak oleh admin.');
    redirectKe('../../../login.php');
}

$userId           = (int) $user['id'];
$daftarRole       = $userModel->ambilDaftarRole($userId);
$namaRoleDimiliki = array_values(array_unique(array_filter(array_map(
    static fn(array $r): string => strtolower(trim((string) ($r['nama_role'] ?? ''))),
    $daftarRole
))));

if ($namaRoleDimiliki === [] && (strtolower($username) === 'admin' || strtolower((string) ($user['username'] ?? '')) === 'admin' || $userId === 1)) {
    $namaRoleDimiliki = ['admin'];
}

$pilihanRole = strtolower(bersihkanTeks($_POST['role_pilihan'] ?? $_POST['login_sebagai'] ?? ''));
$jalurLogin  = strtolower(bersihkanTeks($_POST['jalur_login'] ?? ''));

$roleTerpilih = null;

if ($jalurLogin === 'wali_murid' || $pilihanRole === 'wali_murid') {
    if (!in_array('wali_murid', $namaRoleDimiliki, true)) {
        setFlashPesan('danger', 'Akun ini tidak terdaftar sebagai Wali Murid.');
        redirectKe('../../../login.php');
    }
    $roleTerpilih = 'wali_murid';
} elseif ($pilihanRole === 'admin') {
    if (!in_array('admin', $namaRoleDimiliki, true)) {
        setFlashPesan('danger', 'Akun ini tidak memiliki akses sebagai Admin.');
        redirectKe('../../../login.php');
    }
    $roleTerpilih = 'admin';
} elseif ($pilihanRole === 'kepala_sekolah') {
    if (!in_array('kepala_sekolah', $namaRoleDimiliki, true)) {
        setFlashPesan('danger', 'Akun ini tidak memiliki akses sebagai Kepala Sekolah.');
        redirectKe('../../../login.php');
    }
    $roleTerpilih = 'kepala_sekolah';
} elseif ($pilihanRole === 'guru') {
    if (in_array('guru', $namaRoleDimiliki, true)) {
        $roleTerpilih = 'guru';
    } elseif (in_array('kepala_sekolah', $namaRoleDimiliki, true)) {
        $roleTerpilih = 'kepala_sekolah';
    } else {
        setFlashPesan('danger', 'Akun ini tidak memiliki akses sebagai Guru.');
        redirectKe('../../../login.php');
    }
} else {
    $roleTerpilih = $namaRoleDimiliki[0] ?? null;
}

if (!is_string($roleTerpilih) || $roleTerpilih === '') {
    setFlashPesan('danger', 'Peran aktif akun tidak ditemukan.');
    redirectKe('../../../login.php');
}

session_regenerate_id(true);

$sekarang = time();
$_SESSION['user_id']          = $userId;
$_SESSION['username']         = (string) $user['username'];
$_SESSION['nama_lengkap']     = (string) $user['nama_lengkap'];
$_SESSION['daftar_role']      = $namaRoleDimiliki;
$_SESSION['role_aktif']       = $roleTerpilih;
$_SESSION['waktu_login_awal']   = $sekarang;
$_SESSION['aktivitas_terakhir'] = $sekarang;
$_SESSION['last_activity']      = $sekarang;

$userModel->perbaruiTerakhirLogin($userId);
$logModel->catat(
    $userId,
    (string) $user['nama_lengkap'],
    $roleTerpilih,
    'LOGIN',
    'Pengguna berhasil login dengan peran aktif: ' . $roleTerpilih,
    (string) $user['username']
);

setFlashPesan('success', 'Selamat datang kembali, ' . (string) $user['nama_lengkap'] . '!');
redirectKe('../../../index.php');