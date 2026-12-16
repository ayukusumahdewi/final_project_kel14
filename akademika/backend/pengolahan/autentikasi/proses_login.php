<?php

declare(strict_types=1);

require_once __DIR__ . '/../bantuan/token_keamanan.php';
require_once __DIR__ . '/../bantuan/validasi.php';
require_once __DIR__ . '/../bantuan/functions.php';
require_once __DIR__ . '/../konfigurasi/Database.php';
require_once __DIR__ . '/../kelas/User.php';
require_once __DIR__ . '/../kelas/LogAktivitas.php';

mulaiSessionAman();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectKe('../../../login.php');
}

$token = $_POST['token_keamanan_form'] ?? null;
if (!validasiTokenKeamanan(is_string($token) ? $token : null)) {
    setFlashPesan('danger', 'Token keamanan form tidak valid. Silakan muat ulang halaman login.');
    redirectKe('../../../login.php');
}

$jalurLogin = bersihkanTeks($_POST['jalur_login'] ?? 'admin_guru');
$username   = bersihkanTeks($_POST['username'] ?? '');
$password   = (string) ($_POST['password'] ?? '');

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
$namaRoleDimiliki = array_map(static fn(array $r): string => (string) $r['nama_role'], $daftarRole);

$roleTerpilih = null;

if ($jalurLogin === 'wali_murid') {
    if (!in_array('wali_murid', $namaRoleDimiliki, true)) {
        setFlashPesan('danger', 'Akun ini tidak terdaftar sebagai Wali Murid.');
        redirectKe('../../../login.php');
    }
    $roleTerpilih = 'wali_murid';
} else {
    $pilihanKelompok = bersihkanTeks($_POST['login_sebagai'] ?? '');

    if ($pilihanKelompok === 'admin') {
        if (!in_array('admin', $namaRoleDimiliki, true)) {
            setFlashPesan('danger', 'Akun ini tidak memiliki akses sebagai Admin.');
            redirectKe('../../../login.php');
        }
        $roleTerpilih = 'admin';
    } elseif ($pilihanKelompok === 'guru') {
        if (in_array('guru', $namaRoleDimiliki, true)) {
            $roleTerpilih = 'guru';
        } elseif (in_array('kepala_sekolah', $namaRoleDimiliki, true)) {
            $roleTerpilih = 'kepala_sekolah';
        } else {
            setFlashPesan('danger', 'Akun ini tidak memiliki akses pada jalur login Guru/Kepala Sekolah.');
            redirectKe('../../../login.php');
        }
    } else {
        setFlashPesan('danger', 'Silakan pilih jalur login terlebih dahulu (Admin atau Guru).');
        redirectKe('../../../login.php');
    }
}

session_regenerate_id(true);

$_SESSION['user_id']      = $userId;
$_SESSION['username']     = (string) $user['username'];
$_SESSION['nama_lengkap'] = (string) $user['nama_lengkap'];
$_SESSION['daftar_role']  = $namaRoleDimiliki;
$_SESSION['role_aktif']   = $roleTerpilih;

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