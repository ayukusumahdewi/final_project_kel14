<?php

declare(strict_types=1);

class PerantaraPeran
{
    public static function roleAktif(): string
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $role = $_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? '');
        return strtolower(trim((string) $role));
    }

    /**
     * @param array<int, string> $roleDiizinkan
     */
    public static function wajibRole(array $roleDiizinkan, string $redirectUrl = 'index.php'): void
    {
        $roleSaatIni = self::roleAktif();
        $daftarIzin  = array_map(
            static fn(string $r): string => strtolower(trim($r)),
            $roleDiizinkan
        );

        if ($roleSaatIni === '' || !in_array($roleSaatIni, $daftarIzin, true)) {
            if (function_exists('setFlashPesan')) {
                setFlashPesan('danger', 'Akses ditolak. Anda tidak memiliki izin untuk halaman ini.');
            }
            if (function_exists('redirectKe')) {
                redirectKe($redirectUrl);
            }
            header('Location: ' . $redirectUrl);
            exit;
        }
    }
}