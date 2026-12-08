<?php

namespace Tests\Unit;

use App\Services\Anthropometry\ZScoreCalculator;
use Database\Seeders\DemoDataSeeder;
use PHPUnit\Framework\TestCase;

class DemoDataSeederTest extends TestCase
{
    public function test_nilai_dari_z_adalah_kebalikan_rumus_lms(): void
    {
        // BB_U laki-laki bulan 0 dan 3 (nilai asli WHO dari file yang diimpor)
        foreach ([[0.3487, 3.3464, 0.14602], [0.1738, 6.3762, 0.11727]] as [$l, $m, $s]) {
            foreach ([-3.1, -2.5, -1.0, 0.0, 0.7, 1.2, 2.6] as $z) {
                $nilai = DemoDataSeeder::nilaiDariZ($l, $m, $s, $z);
                $this->assertEqualsWithDelta($z, ZScoreCalculator::raw($nilai, $l, $m, $s), 1e-9, "z={$z}");
            }
        }
    }

    public function test_nilai_dari_z_nol_adalah_median(): void
    {
        $this->assertEqualsWithDelta(6.3762, DemoDataSeeder::nilaiDariZ(0.1738, 6.3762, 0.11727, 0.0), 1e-9);
    }

    public function test_l_nol_memakai_rumus_eksponensial(): void
    {
        $nilai = DemoDataSeeder::nilaiDariZ(0.0, 10.0, 0.1, 1.0);

        $this->assertEqualsWithDelta(10 * exp(0.1), $nilai, 1e-9);
        $this->assertEqualsWithDelta(1.0, ZScoreCalculator::raw($nilai, 0.0, 10.0, 0.1), 1e-9);
    }

    public function test_profil_masuk_akal(): void
    {
        $nama = [];
        foreach (DemoDataSeeder::PROFIL as $p) {
            $n = count($p['zw']);

            $this->assertSame($n, count($p['zh']), $p['nama'] . ': jumlah target berat dan tinggi harus sama');
            $this->assertContains($p['jk'], ['L', 'P'], $p['nama']);
            $this->assertLessThanOrEqual(57, $p['umur'], $p['nama'] . ': harus tetap di bawah 60 bulan');
            $this->assertGreaterThanOrEqual(1, $p['umur'] - ($n - 1), $p['nama'] . ': pengukuran pertama tidak boleh sebelum lahir');
            $this->assertTrue(
                isset(DemoDataSeeder::WALI_LAIN[$p['wali']]) || in_array($p['wali'], ['ibu1', 'ibu2'], true),
                $p['nama'] . ': wali tidak dikenal'
            );

            foreach (array_merge($p['zw'], $p['zh']) as $z) {
                $this->assertGreaterThanOrEqual(-3.2, $z, $p['nama']);
                $this->assertLessThanOrEqual(3.0, $z, $p['nama']);
            }

            $nama[] = $p['nama'];
        }

        $this->assertSame(count($nama), count(array_unique($nama)), 'Nama anak harus unik');
    }

    public function test_profil_mencakup_berbagai_status(): void
    {
        $akhirBerat = array_map(fn ($p) => end($p['zw']), DemoDataSeeder::PROFIL);
        $akhirTinggi = array_map(fn ($p) => end($p['zh']), DemoDataSeeder::PROFIL);

        $this->assertNotEmpty(array_filter($akhirBerat, fn ($z) => $z < -2), 'ada berat badan kurang');
        $this->assertNotEmpty(array_filter($akhirBerat, fn ($z) => $z > 2), 'ada kelebihan berat');
        $this->assertNotEmpty(array_filter($akhirTinggi, fn ($z) => $z < -2), 'ada anak pendek');
        $this->assertNotEmpty(array_filter($akhirTinggi, fn ($z) => $z < -3), 'ada anak sangat pendek');
        $this->assertNotEmpty(array_filter(DemoDataSeeder::PROFIL, fn ($p) => ! $p['bulan_ini']), 'ada yang belum diukur bulan ini');
        $this->assertNotEmpty(array_filter(DemoDataSeeder::PROFIL, fn ($p) => $p['bulan_ini']), 'ada yang sudah diukur bulan ini');
    }
}
