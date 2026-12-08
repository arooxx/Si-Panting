<?php

namespace Tests\Unit;

use App\Services\Anthropometry\ZScoreCalculator;
use PHPUnit\Framework\TestCase;

/**
 * Parameter L, M, S: berat menurut umur laki-laki, bulan 0 dan 3
 * (baris dari file WHO yang sudah diimpor ke reference_lms).
 */
class ZScoreCalculatorTest extends TestCase
{
    private const BULAN0 = [0.3487, 3.3464, 0.14602];
    private const BULAN3 = [0.1738, 6.3762, 0.11727];

    public function test_median_menghasilkan_z_nol(): void
    {
        [$l, $m, $s] = self::BULAN0;
        $this->assertEqualsWithDelta(0.0, ZScoreCalculator::raw($m, $l, $m, $s), 1e-9);
    }

    public function test_nilai_sd_bulan_0_cocok_dengan_tabel_ringkas_who(): void
    {
        // Tabel ringkas WHO (laki-laki, lahir): 2.1, 2.5, 2.9, 3.3, 3.9, 4.4, 5.0 kg
        [$l, $m, $s] = self::BULAN0;
        $harapan = [-3 => 2.1, -2 => 2.5, -1 => 2.9, 0 => 3.3, 1 => 3.9, 2 => 4.4, 3 => 5.0];

        foreach ($harapan as $k => $kg) {
            $this->assertEqualsWithDelta($kg, ZScoreCalculator::nilaiPadaSd($k, $l, $m, $s), 0.06, "SD $k");
        }
    }

    public function test_nilai_sd_bulan_3_cocok_dengan_tabel_ringkas_who(): void
    {
        // Tabel ringkas WHO (laki-laki, 3 bulan): -2 SD 5.0, median 6.4, +2 SD 8.0 kg
        [$l, $m, $s] = self::BULAN3;
        $this->assertEqualsWithDelta(5.0, ZScoreCalculator::nilaiPadaSd(-2, $l, $m, $s), 0.06);
        $this->assertEqualsWithDelta(6.4, ZScoreCalculator::nilaiPadaSd(0, $l, $m, $s), 0.06);
        $this->assertEqualsWithDelta(8.0, ZScoreCalculator::nilaiPadaSd(2, $l, $m, $s), 0.06);
    }

    public function test_berat_2_5_kg_saat_lahir_mendekati_minus_dua(): void
    {
        [$l, $m, $s] = self::BULAN0;
        $this->assertEqualsWithDelta(-1.9, ZScoreCalculator::untukBerat(2.5, $l, $m, $s), 0.05);
    }

    public function test_penyesuaian_who_di_luar_tiga_sd(): void
    {
        // Nilai pembanding dihitung terpisah dengan rumus yang sama di Python.
        [$l, $m, $s] = self::BULAN0;
        $this->assertEqualsWithDelta(5.40, ZScoreCalculator::untukBerat(6.5, $l, $m, $s), 0.01);
        $this->assertEqualsWithDelta(-4.53, ZScoreCalculator::untukBerat(1.5, $l, $m, $s), 0.01);
        // Tanpa penyesuaian, Z mentah untuk nilai ini 5.12, jadi hasilnya memang berbeda
        $this->assertEqualsWithDelta(5.12, ZScoreCalculator::raw(6.5, $l, $m, $s), 0.01);
    }

    public function test_nilai_tidak_valid_ditolak(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        ZScoreCalculator::raw(0, 0.3, 3.3, 0.14);
    }
}
