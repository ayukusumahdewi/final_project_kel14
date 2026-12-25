<?php

declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

const DURASI_LOGIN_DETIK = 300;
const BATASI_TOTAL_DURASI_LOGIN = false;

$adaUserLogin = !empty($_SESSION['user_id']) || !empty($_SESSION['id_user']) || !empty($_SESSION['username']);

if ($adaUserLogin) {
    $sekarang = time();

    if (!isset($_SESSION['waktu_login_awal'])) {
        $_SESSION['waktu_login_awal'] = $sekarang;
    }
    if (!isset($_SESSION['aktivitas_terakhir'])) {
        $_SESSION['aktivitas_terakhir'] = $sekarang;
    }

    $patokanWaktu = BATASI_TOTAL_DURASI_LOGIN
        ? (int) $_SESSION['waktu_login_awal']
        : (int) $_SESSION['aktivitas_terakhir'];

    if (($sekarang - $patokanWaktu) >= DURASI_LOGIN_DETIK) {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                [
                    'expires'  => time() - 42000,
                    'path'     => $params['path'] ?: '/',
                    'domain'   => $params['domain'] ?: '',
                    'secure'   => (bool) $params['secure'],
                    'httponly' => (bool) $params['httponly'],
                    'samesite' => $params['samesite'] ?: 'Lax',
                ]
            );
        }

        $tujuanLogin = 'login.php?timeout=1';
        if (!headers_sent()) {
            header('Location: ' . $tujuanLogin);
            exit;
        }

        echo '<script>window.location.href = ' . json_encode($tujuanLogin) . ';</script>';
        exit;
    }

    if (!BATASI_TOTAL_DURASI_LOGIN) {
        $_SESSION['aktivitas_terakhir'] = $sekarang;
    }
}