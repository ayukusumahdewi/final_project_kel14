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
    }

    public static function sudahLoginArahkan(string $dashboardUrl = 'index.php'): void
    {
        mulaiSessionAman();

        if (!empty($_SESSION['user_id']) && !empty($_SESSION['role_aktif'])) {
            redirectKe($dashboardUrl);
        }
    }
}