<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=UTF-8');

require_once __DIR__ . '/../konfigurasi/Database.php';

$username = isset($_GET['username']) && is_string($_GET['username']) ? trim($_GET['username']) : '';

if ($username === '') {
    echo json_encode(['tersedia' => false, 'pesan' => '']);
    exit;
}

if (!preg_match('/^[a-zA-Z0-9._-]{4,30}$/', $username)) {
    echo json_encode([
        'tersedia' => false,
        'pesan'    => 'Username harus 4–30 karakter (huruf, angka, titik, underscore, atau strip).',
    ]);
    exit;
}

$db  = new Database();
$pdo = $db->getKoneksi();

$stmt = $pdo->prepare('SELECT id FROM users WHERE LOWER(username) = LOWER(:username) LIMIT 1');
$stmt->execute(['username' => $username]);

if ($stmt->fetch(PDO::FETCH_ASSOC)) {
    echo json_encode([
        'tersedia' => false,
        'pesan'    => 'Username "' . $username . '" sudah digunakan. Silakan pilih username lain.',
    ]);
    exit;
}

echo json_encode([
    'tersedia' => true,
    'pesan'    => 'Username "' . $username . '" tersedia dan bisa dipakai.',
]);