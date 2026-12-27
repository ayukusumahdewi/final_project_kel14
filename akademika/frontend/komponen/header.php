<?php

declare(strict_types=1);

require_once __DIR__ . '/../../backend/pengolahan/bantuan/token_keamanan.php';
require_once __DIR__ . '/../../backend/pengolahan/bantuan/functions.php';
require_once __DIR__ . '/../../backend/pengolahan/perantara/PerantaraAutentikasi.php';

PerantaraAutentikasi::wajibLogin('login.php');

$judulHalaman = $judulHalaman ?? 'Dashboard - AKADEMIKA';
$namaPengguna = (string) ($_SESSION['nama_lengkap'] ?? 'Pengguna');
$roleAktif    = (string) ($_SESSION['role_aktif'] ?? '');
$daftarRole   = is_array($_SESSION['daftar_role'] ?? null) ? $_SESSION['daftar_role'] : [$roleAktif];

$baseAset = file_exists(__DIR__ . '/frontend/aset/css/akademika.css')
    ? 'frontend/aset'
    : '../../frontend/aset';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= escapeHtml($judulHalaman); ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= escapeHtml($baseAset); ?>/css/akademika.css" rel="stylesheet">
</head>
<body class="akademika-body">
<div class="d-flex min-vh-100">