<?php

namespace App\Support;

use DateTimeImmutable;

class Umur
{
    /** Umur dalam bahasa sehari-hari, mis. "8 bulan" atau "2 tahun 3 bulan". */
    public static function teks(string $tanggalLahir, ?string $pada = null): string
    {
        $selisih = (new DateTimeImmutable($tanggalLahir))->diff(new DateTimeImmutable($pada ?? 'today'));

        if ($selisih->y > 0) {
            return $selisih->m > 0 ? "{$selisih->y} tahun {$selisih->m} bulan" : "{$selisih->y} tahun";
        }

        return $selisih->m > 0 ? "{$selisih->m} bulan" : 'kurang dari 1 bulan';
    }
}
