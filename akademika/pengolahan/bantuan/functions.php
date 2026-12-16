<?php

declare(strict_types=1);

function escapeHtml(?string $teks): string
{
    return htmlspecialchars((string) $teks, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirectKe(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function setFlashPesan(string $tipe, string $pesan): void
{
    mulaiSessionAman();
    $_SESSION['flash'] = [
        'tipe'  => $tipe, // contoh: success, danger, warning, info
        'pesan' => $pesan,
    ];
}

function ambilFlashPesan(): ?array
{
    mulaiSessionAman();
    if (empty($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function formatAngka(float|int|string $angka, int $desimal = 2): string
{
    return number_format((float) $angka, $desimal, ',', '.');
}