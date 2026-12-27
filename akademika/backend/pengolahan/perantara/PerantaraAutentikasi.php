<?php

declare(strict_types=1);

require_once __DIR__ . '/../bantuan/token_keamanan.php';
require_once __DIR__ . '/../bantuan/functions.php';

class PerantaraAutentikasi
{
    public static function wajibLogin(string $loginUrl = 'login.php'): void
    {
        mulaiSessionAman();

        if (
            empty($_SESSION['user_id']) ||
            empty($_SESSION['role_aktif']) ||
            !is_string($_SESSION['role_aktif'])
        ) {
            setFlashPesan('warning', 'Silakan login terlebih dahulu untuk mengakses halaman AKADEMIKA.');
            redirectKe($loginUrl);
        }

        // --- TARUH CEK BATAS WAKTU DI SINI ---
        $batasIdleDetik = 300; // 300 detik = 5 menit (ubah sesuai kebutuhan)

        if (
            isset($_SESSION['last_activity']) &&
            is_numeric($_SESSION['last_activity']) &&
            (time() - (int) $_SESSION['last_activity']) > $batasIdleDetik
        ) {
            $_SESSION = [];

            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(
                    session_name(),
                    '',
                    time() - 42000,
                    $params['path'],
                    $params['domain'],
                    (bool) $params['secure'],
                    (bool) $params['httponly']
                );
            }

            session_destroy();

            mulaiSessionAman();
            setFlashPesan('warning', 'Sesi Anda berakhir karena tidak ada aktivitas. Silakan login kembali.');
            redirectKe($loginUrl);
        }

        $_SESSION['last_activity'] = time();
    }

    public static function sudahLoginArahkan(string $dashboardUrl = 'index.php'): void
    {
        mulaiSessionAman();

        if (!empty($_SESSION['user_id']) && !empty($_SESSION['role_aktif'])) {
            redirectKe($dashboardUrl);
        }
    }
}