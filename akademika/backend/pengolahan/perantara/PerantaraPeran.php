<?php

declare(strict_types=1);

require_once __DIR__ . '/../bantuan/token_keamanan.php';
require_once __DIR__ . '/../bantuan/functions.php';
require_once __DIR__ . '/../konfigurasi/Database.php';
require_once __DIR__ . '/../kelas/Guru.php';
require_once __DIR__ . '/PerantaraAutentikasi.php';

class PerantaraPeran
{
    public static function roleAktif(): string
    {
        mulaiSessionAman();
        return (string) ($_SESSION['role_aktif'] ?? '');
    }

    public static function wajibRole(array $daftarRoleDiizinkan, string $redirectUrl = 'index.php'): void
    {
        PerantaraAutentikasi::wajibLogin();

        $aktif = self::roleAktif();
        if (!in_array($aktif, $daftarRoleDiizinkan, true)) {
            setFlashPesan('danger', 'Anda tidak memiliki hak akses untuk membuka fitur pada peran aktif saat ini.');
            redirectKe($redirectUrl);
        }
    }

    public static function wajibWaliKelas(?int $kelasId = null, string $redirectUrl = 'index.php'): void
    {
        self::wajibRole(['guru'], $redirectUrl);

        $userId = (int) ($_SESSION['user_id'] ?? 0);
        if ($userId <= 0) {
            setFlashPesan('danger', 'Sesi guru tidak valid.');
            redirectKe($redirectUrl);
        }

        $db = new Database();
        $guruModel = new Guru($db->getKoneksi());
        $profilGuru = $guruModel->cariBerdasarkanUserId($userId);

        if ($profilGuru === null || !$guruModel->adalahWaliKelas((int) $profilGuru['id'], $kelasId)) {
            setFlashPesan('warning', 'Menu Wali Kelas hanya dapat diakses oleh guru yang memiliki penugasan wali kelas.');
            redirectKe($redirectUrl);
        }
    }
}