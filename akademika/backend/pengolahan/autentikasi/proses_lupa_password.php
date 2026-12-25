<?php

declare(strict_types=1);

require_once __DIR__ . '/../bantuan/token_keamanan.php';
require_once __DIR__ . '/../bantuan/functions.php';
require_once __DIR__ . '/../konfigurasi/Database.php';

if (function_exists('mulaiSessionAman')) {
    mulaiSessionAman();
} elseif (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$setFlash = static function (string $tipe, string $pesan): void {
    if (function_exists('setFlashPesan')) {
        setFlashPesan($tipe, $pesan);
    } else {
        $_SESSION['flash_pesan'] = ['tipe' => $tipe, 'pesan' => $pesan];
    }
};

$redirectUrl = '../../../login.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $redirectUrl);
    exit;
}

$tokenPost = null;
foreach (['token_keamanan_form', 'csrf_token', 'token'] as $fieldToken) {
    if (isset($_POST[$fieldToken]) && is_string($_POST[$fieldToken])) {
        $tokenPost = $_POST[$fieldToken];
        break;
    }
}

$tokenValid = function_exists('validasiTokenKeamanan') ? (bool) validasiTokenKeamanan($tokenPost) : true;
if (!$tokenValid) {
    $setFlash('danger', 'Token keamanan tidak valid. Silakan muat ulang halaman lalu coba lagi.');
    header('Location: ' . $redirectUrl);
    exit;
}

$aksi     = trim((string) ($_POST['aksi'] ?? 'ajukan'));
$username = trim((string) ($_POST['username'] ?? ''));

if ($username === '') {
    $setFlash('danger', 'Username / NIP / NIS wajib diisi.');
    header('Location: ' . $redirectUrl);
    exit;
}

$pdo = null;
if (class_exists('Database')) {
    try {
        $db = new Database();
        if (method_exists($db, 'getKoneksi')) {
            $conn = $db->getKoneksi();
            if ($conn instanceof PDO) {
                $pdo = $conn;
            }
        } elseif (property_exists($db, 'koneksi') && $db->koneksi instanceof PDO) {
            $pdo = $db->koneksi;
        }
    } catch (Throwable $e) {
        error_log('Koneksi DB proses_lupa_password gagal: ' . $e->getMessage());
        $pdo = null;
    }
}

if (!($pdo instanceof PDO)) {
    $setFlash('danger', 'Koneksi database gagal. Silakan coba beberapa saat lagi.');
    header('Location: ' . $redirectUrl);
    exit;
}

try {
    $kolUsers = [];
    $stmtColUsers = $pdo->query('SHOW COLUMNS FROM `users`');
    if ($stmtColUsers) {
        foreach ($stmtColUsers->fetchAll(PDO::FETCH_ASSOC) as $colRow) {
            if (!empty($colRow['Field'])) {
                $kolUsers[] = (string) $colRow['Field'];
            }
        }
    }

    $kondisiCari = ['LOWER(`username`) = LOWER(:identitas)'];
    if (in_array('nip', $kolUsers, true)) {
        $kondisiCari[] = 'LOWER(COALESCE(`nip`, \'\')) = LOWER(:identitas)';
    }
    if (in_array('nis', $kolUsers, true)) {
        $kondisiCari[] = 'LOWER(COALESCE(`nis`, \'\')) = LOWER(:identitas)';
    }

    $sqlCariUser = 'SELECT `id`, `username` FROM `users` WHERE (' . implode(' OR ', $kondisiCari) . ') LIMIT 1';
    $stmtUser = $pdo->prepare($sqlCariUser);
    $stmtUser->execute([':identitas' => $username]);
    $user = $stmtUser->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        $setFlash('danger', 'Akun dengan username / NIP / NIS tersebut tidak ditemukan.');
        header('Location: ' . $redirectUrl);
        exit;
    }

    $userId       = (int) $user['id'];
    $usernameAsli = (string) $user['username'];

    $stmtReq = $pdo->prepare(
        "SELECT `id`, `status_verifikasi`, `catatan_admin`, `dibuat_pada`, `diperbarui_pada`,
                DATE_ADD(COALESCE(`diperbarui_pada`, `dibuat_pada`), INTERVAL 8 HOUR) AS `batas_waktu`,
                CASE
                    WHEN `status_verifikasi` = 'disetujui'
                         AND NOW() <= DATE_ADD(COALESCE(`diperbarui_pada`, `dibuat_pada`), INTERVAL 8 HOUR)
                    THEN 1
                    ELSE 0
                END AS `masih_berlaku`
         FROM `permintaan_reset_password`
         WHERE `user_id` = :uid
         ORDER BY `id` DESC
         LIMIT 1"
    );
    $stmtReq->execute([':uid' => $userId]);
    $reqTerakhir = $stmtReq->fetch(PDO::FETCH_ASSOC);

    $_SESSION['lupa_pw_state'] = [
        'username' => $usernameAsli,
        'status'   => 'belum_ada',
        'expires'  => null,
        'catatan'  => '',
    ];

    if ($aksi === 'reset_password') {
        $passwordBaru = (string) ($_POST['password_baru'] ?? '');
        $konfirmasiPw = (string) ($_POST['konfirmasi_password'] ?? '');

        $bolehReset = $reqTerakhir
            && (string) $reqTerakhir['status_verifikasi'] === 'disetujui'
            && (int) ($reqTerakhir['masih_berlaku'] ?? 0) === 1;

        if (!$bolehReset) {
            $_SESSION['lupa_pw_state']['status'] = 'kedaluwarsa_atau_belum_disetujui';
            $setFlash('danger', 'Belum ada persetujuan Admin yang aktif (batas waktu 8 jam). Silakan ajukan ulang.');
            header('Location: ' . $redirectUrl);
            exit;
        }

        if (strlen($passwordBaru) < 6) {
            $_SESSION['lupa_pw_state']['status']  = 'disetujui';
            $_SESSION['lupa_pw_state']['expires'] = (string) $reqTerakhir['batas_waktu'];
            $_SESSION['lupa_pw_state']['catatan'] = (string) ($reqTerakhir['catatan_admin'] ?? '');
            $setFlash('danger', 'Password baru minimal 6 karakter.');
            header('Location: ' . $redirectUrl);
            exit;
        }

        if (!hash_equals($passwordBaru, $konfirmasiPw)) {
            $_SESSION['lupa_pw_state']['status']  = 'disetujui';
            $_SESSION['lupa_pw_state']['expires'] = (string) $reqTerakhir['batas_waktu'];
            $_SESSION['lupa_pw_state']['catatan'] = (string) ($reqTerakhir['catatan_admin'] ?? '');
            $setFlash('danger', 'Konfirmasi password baru tidak cocok.');
            header('Location: ' . $redirectUrl);
            exit;
        }

        $pdo->beginTransaction();

        $hashBaru = password_hash($passwordBaru, PASSWORD_DEFAULT);
        $pdo->prepare('UPDATE `users` SET `password` = :pw WHERE `id` = :uid')
            ->execute([':pw' => $hashBaru, ':uid' => $userId]);

        $pdo->prepare("UPDATE `permintaan_reset_password` SET `status_verifikasi` = 'selesai' WHERE `id` = :id")
            ->execute([':id' => (int) $reqTerakhir['id']]);

        $pdo->commit();

        unset($_SESSION['lupa_pw_state']);
        $setFlash('success', 'Password berhasil diganti. Silakan masuk dengan password baru Anda.');
        header('Location: ' . $redirectUrl);
        exit;
    }

    if ($reqTerakhir && (string) $reqTerakhir['status_verifikasi'] === 'menunggu') {
        $_SESSION['lupa_pw_state']['status']  = 'menunggu';
        $_SESSION['lupa_pw_state']['catatan'] = (string) ($reqTerakhir['catatan_admin'] ?? '');
        $setFlash('warning', "Pengajuan reset password untuk username \"{$usernameAsli}\" masih menunggu persetujuan Admin.");
        header('Location: ' . $redirectUrl);
        exit;
    }

    if ($reqTerakhir && (string) $reqTerakhir['status_verifikasi'] === 'disetujui' && (int) ($reqTerakhir['masih_berlaku'] ?? 0) === 1) {
        $_SESSION['lupa_pw_state']['status']  = 'disetujui';
        $_SESSION['lupa_pw_state']['expires'] = (string) $reqTerakhir['batas_waktu'];
        $_SESSION['lupa_pw_state']['catatan'] = (string) ($reqTerakhir['catatan_admin'] ?? '');
        $setFlash('success', "Pengajuan untuk username \"{$usernameAsli}\" sudah disetujui Admin. Silakan ganti password sebelum batas waktu 8 jam berakhir.");
        header('Location: ' . $redirectUrl);
        exit;
    }

    $pdo->prepare(
        "INSERT INTO `permintaan_reset_password` (`user_id`, `username`, `status_verifikasi`)
         VALUES (:uid, :uname, 'menunggu')"
    )->execute([
        ':uid'   => $userId,
        ':uname' => $usernameAsli,
    ]);

    $_SESSION['lupa_pw_state']['status'] = 'menunggu';
    $setFlash('info', "Pengajuan reset password untuk username \"{$usernameAsli}\" terkirim. Menunggu persetujuan Admin (maksimal 8 jam setelah disetujui).");
} catch (Throwable $e) {
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Kesalahan proses_lupa_password: ' . $e->getMessage());
    $setFlash('danger', 'Terjadi kesalahan saat memproses permintaan reset password. Silakan coba lagi.');
}

header('Location: ' . $redirectUrl);
exit;