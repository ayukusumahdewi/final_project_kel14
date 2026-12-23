<?php
require_once __DIR__ . '/backend/pengolahan/konfigurasi/Database.php';

$usernameAdmin = 'admin';      // Ganti sesuai username admin kamu
$passwordBaru  = 'admin12345'; // Ganti sesuai password yang kamu mau

$db   = new Database();
$pdo  = $db->getKoneksi();
$hash = password_hash($passwordBaru, PASSWORD_DEFAULT);

$stmt = $pdo->prepare('UPDATE `users` SET `password` = :pw WHERE `username` = :u');
$stmt->execute([':pw' => $hash, ':u' => $usernameAdmin]);

echo "Password untuk user <b>{$usernameAdmin}</b> berhasil direset! Silakan hapus file ini sekarang.";