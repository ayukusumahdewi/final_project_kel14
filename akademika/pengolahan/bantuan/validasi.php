<?php

declare(strict_types=1);

function bersihkanTeks(?string $teks): string
{
    return trim((string) $teks);
}

function wajibDiisi(?string $nilai): bool
{
    return bersihkanTeks($nilai) !== '';
}

function panjangValid(?string $nilai, int $min, int $max): bool
{
    $panjang = mb_strlen(bersihkanTeks($nilai), 'UTF-8');
    return $panjang >= $min && $panjang <= $max;
}

function emailValid(?string $email): bool
{
    $bersih = bersihkanTeks($email);
    if ($bersih === '') {
        return true; // opsional jika kosong; gunakan wajibDiisi() jika wajib
    }

    return filter_var($bersih, FILTER_VALIDATE_EMAIL) !== false;
}

function nilaiAngkaValid($nilai, float $min = 0.0, float $max = 100.0): bool
{
    if ($nilai === null || $nilai === '' || !is_numeric($nilai)) {
        return false;
    }

    $angka = (float) $nilai;
    if (is_nan($angka) || is_infinite($angka)) {
        return false;
    }

    return $angka >= $min && $angka <= $max;
}