<?php

namespace App\Services\Anthropometry;

use InvalidArgumentException;

/**
 * Kategori status gizi menurut Permenkes No. 2 Tahun 2020 (anak 0-60 bulan).
 * Cocokkan sekali lagi dengan dokumen Permenkes asli sebelum dipakai di lapangan.
 */
final class GrowthCategory
{
    public static function tentukan(string $indikator, float $z): string
    {
        return match ($indikator) {
            'BB_U' => self::beratMenurutUmur($z),
            'PB_U', 'TB_U' => self::panjangTinggiMenurutUmur($z),
            'BB_PB', 'BB_TB' => self::beratMenurutPanjangTinggi($z),
            default => throw new InvalidArgumentException("Indikator tidak dikenal: $indikator"),
        };
    }

    private static function beratMenurutUmur(float $z): string
    {
        return match (true) {
            $z < -3 => 'Berat badan sangat kurang',
            $z < -2 => 'Berat badan kurang',
            $z <= 1 => 'Berat badan normal',
            default => 'Risiko berat badan lebih',
        };
    }

    private static function panjangTinggiMenurutUmur(float $z): string
    {
        return match (true) {
            $z < -3 => 'Sangat pendek',
            $z < -2 => 'Pendek',
            $z <= 3 => 'Normal',
            default => 'Tinggi',
        };
    }

    private static function beratMenurutPanjangTinggi(float $z): string
    {
        return match (true) {
            $z < -3 => 'Gizi buruk',
            $z < -2 => 'Gizi kurang',
            $z <= 1 => 'Gizi baik',
            $z <= 2 => 'Berisiko gizi lebih',
            $z <= 3 => 'Gizi lebih',
            default => 'Obesitas',
        };
    }
}
