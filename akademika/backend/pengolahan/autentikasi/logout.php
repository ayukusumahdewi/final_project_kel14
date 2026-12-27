<?php

declare(strict_types=1);

require_once __DIR__ . '/../bantuan/functions.php';
require_once __DIR__ . '/../bantuan/token_keamanan.php';

if (function_exists('mulaiSessionAman')) {
    mulaiSessionAman();
} elseif (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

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

if (function_exists('mulaiSessionAman')) {
    mulaiSessionAman();
} elseif (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (function_exists('setFlashPesan')) {
    setFlashPesan('success', 'Anda telah berhasil logout.');
}

$tujuan = (isset($_GET['timeout']) && $_GET['timeout'] === '1')
    ? '../../../login.php?timeout=1'
    : '../../../login.php';

if (function_exists('redirectKe')) {
    redirectKe($tujuan);
}

header('Location: ' . $tujuan);
exit;