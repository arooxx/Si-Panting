<?php

namespace App\Support;

class Angka
{
    /** Format desimal Indonesia tanpa nol di belakang: 8.50 menjadi "8,5". */
    public static function format(float|int|string|null $nilai, int $maks = 2): string
    {
        if ($nilai === null || $nilai === '') {
            return '-';
        }

        $teks = number_format((float) $nilai, $maks, ',', '.');

        return str_contains($teks, ',') ? rtrim(rtrim($teks, '0'), ',') : $teks;
    }
}
