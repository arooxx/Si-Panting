<?php

namespace App\Services\Anthropometry;

use InvalidArgumentException;

/**
 * Rumus Z-score metode LMS (WHO Child Growth Standards 2006).
 * Kelas murni: tidak menyentuh database, mudah diuji.
 */
final class ZScoreCalculator
{
    /** Z-score mentah: Z = ((y/M)^L - 1) / (L*S), atau ln(y/M)/S bila L = 0. */
    public static function raw(float $y, float $l, float $m, float $s): float
    {
        self::pastikanPositif($y, $m, $s);

        if ($l == 0.0) {
            return log($y / $m) / $s;
        }

        return ((($y / $m) ** $l) - 1) / ($l * $s);
    }

    /** Nilai pengukuran pada k SD: M * (1 + L*S*k)^(1/L). */
    public static function nilaiPadaSd(int $k, float $l, float $m, float $s): float
    {
        if ($l == 0.0) {
            return $m * exp($k * $s);
        }

        return $m * ((1 + $l * $s * $k) ** (1 / $l));
    }

    /**
     * Z-score untuk indikator berat (BB/U, BB/PB, BB/TB).
     * Di luar +-3 SD, WHO memakai penyesuaian: selisih per 1 SD dihitung
     * dari jarak antara 2 SD dan 3 SD, supaya nilai ekstrem tidak berlebihan.
     */
    public static function untukBerat(float $y, float $l, float $m, float $s): float
    {
        $z = self::raw($y, $l, $m, $s);

        if ($z > 3) {
            $sd3 = self::nilaiPadaSd(3, $l, $m, $s);
            $sd23 = $sd3 - self::nilaiPadaSd(2, $l, $m, $s);
            return 3 + ($y - $sd3) / $sd23;
        }

        if ($z < -3) {
            $sd3 = self::nilaiPadaSd(-3, $l, $m, $s);
            $sd23 = self::nilaiPadaSd(-2, $l, $m, $s) - $sd3;
            return -3 + ($y - $sd3) / $sd23;
        }

        return $z;
    }

    private static function pastikanPositif(float $y, float $m, float $s): void
    {
        if ($y <= 0 || $m <= 0 || $s <= 0) {
            throw new InvalidArgumentException('Nilai pengukuran dan parameter L/M/S harus positif.');
        }
    }
}
