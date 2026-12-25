<?php

declare(strict_types=1);

function mulaiSessionAman(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function buatTokenKeamanan(bool $paksaBaru = false): string
{
    mulaiSessionAman();

    if (
        $paksaBaru
        || empty($_SESSION['token_keamanan_form'])
        || !is_string($_SESSION['token_keamanan_form'])
    ) {
        $_SESSION['token_keamanan_form'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['token_keamanan_form'];
}

function inputTokenKeamanan(): string
{
    $token = buatTokenKeamanan();
    return '<input type="hidden" name="token_keamanan_form" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
}

function validasiTokenKeamanan(?string $token): bool
{
    mulaiSessionAman();

    if (empty($token) || empty($_SESSION['token_keamanan_form']) || !is_string($_SESSION['token_keamanan_form'])) {
        return false;
    }

    return hash_equals($_SESSION['token_keamanan_form'], $token);
}