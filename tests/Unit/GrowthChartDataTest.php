<?php

namespace Tests\Unit;

use App\Services\Growth\GrowthChartData;
use PHPUnit\Framework\TestCase;

class GrowthChartDataTest extends TestCase
{
    /** BB_U laki-laki bulan 0 sampai 3 (nilai asli WHO dari file yang diimpor). */
    private function baris(): array
    {
        return [
            [0.0, 0.3487, 3.3464, 0.14602],
            [1.0, 0.2297, 4.4709, 0.13395],
            [2.0, 0.197, 5.5675, 0.12385],
            [3.0, 0.1738, 6.3762, 0.11727],
        ];
    }

    public function test_kurva_memiliki_semua_sd_dan_sumbu_x(): void
    {
        $k = GrowthChartData::kurva($this->baris());

        $this->assertSame([0.0, 1.0, 2.0, 3.0], $k['x']);
        foreach (['-3', '-2', '0', '2', '3'] as $sd) {
            $this->assertCount(4, $k[$sd], $sd);
        }
    }

    public function test_nilai_kurva_bulan_0_cocok_dengan_tabel_ringkas_who(): void
    {
        // Tabel ringkas WHO (laki-laki, lahir): 2.1, 2.5, 3.3, 4.4, 5.0 kg
        $k = GrowthChartData::kurva($this->baris());

        $this->assertEqualsWithDelta(2.1, $k['-3'][0], 0.06);
        $this->assertEqualsWithDelta(2.5, $k['-2'][0], 0.06);
        $this->assertEqualsWithDelta(3.3, $k['0'][0], 0.06);
        $this->assertEqualsWithDelta(4.4, $k['2'][0], 0.06);
        $this->assertEqualsWithDelta(5.0, $k['3'][0], 0.06);
    }

    public function test_kurva_berurutan_dari_bawah_ke_atas(): void
    {
        $k = GrowthChartData::kurva($this->baris());

        foreach ([0, 1, 2, 3] as $i) {
            $this->assertLessThan($k['-2'][$i], $k['-3'][$i]);
            $this->assertLessThan($k['0'][$i], $k['-2'][$i]);
            $this->assertLessThan($k['2'][$i], $k['0'][$i]);
            $this->assertLessThan($k['3'][$i], $k['2'][$i]);
        }
    }

    public function test_tanpa_baris_hasilnya_kosong_bukan_error(): void
    {
        $k = GrowthChartData::kurva([]);

        $this->assertSame([], $k['x']);
        $this->assertSame([], $k['0']);
    }

    public function test_panjang_dan_tinggi_digabung_pada_bulan_24(): void
    {
        $panjang = [[0.0, 1, 50, 0.04], [12.0, 1, 75, 0.04], [24.0, 1, 86, 0.04]];
        $tinggi = [[24.0, 1, 87, 0.04], [36.0, 1, 96, 0.04], [60.0, 1, 110, 0.04]];

        $g = GrowthChartData::gabungTinggi($panjang, $tinggi);

        $this->assertSame([0.0, 12.0, 24.0, 36.0, 60.0], array_column($g, 0));
        $this->assertSame(87, $g[2][2]); // bulan 24 memakai tabel tinggi (berdiri), bukan panjang
    }

    public function test_gabungan_tetap_urut_walau_masukan_acak(): void
    {
        $panjang = [[12.0, 1, 75, 0.04], [0.0, 1, 50, 0.04]];
        $tinggi = [[60.0, 1, 110, 0.04], [24.0, 1, 87, 0.04]];

        $this->assertSame([0.0, 12.0, 24.0, 60.0], array_column(GrowthChartData::gabungTinggi($panjang, $tinggi), 0));
    }
}
