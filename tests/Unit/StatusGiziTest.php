<?php

namespace Tests\Unit;

use App\Support\StatusGizi;
use PHPUnit\Framework\TestCase;

class StatusGiziTest extends TestCase
{
    private function h(?float $z, ?string $kategori): object
    {
        return (object) ['zscore' => $z, 'kategori' => $kategori];
    }

    public function test_semua_normal(): void
    {
        [$kunci, $teks] = StatusGizi::ringkasanIbu([
            $this->h(0.1, 'Berat badan normal'), $this->h(-0.5, 'Normal'), $this->h(0.2, 'Gizi baik'),
        ]);

        $this->assertSame('normal', $kunci);
        $this->assertStringContainsString('batas normal', $teks);
    }

    public function test_ada_kategori_bermasalah_membuat_perhatian(): void
    {
        [$kunci, $teks] = StatusGizi::ringkasanIbu([
            $this->h(0.1, 'Berat badan normal'), $this->h(-2.4, 'Pendek'), $this->h(0.2, 'Gizi baik'),
        ]);

        $this->assertSame('perhatian', $kunci);
        $this->assertStringContainsString('konsultasikan', $teks);
    }

    public function test_kelebihan_gizi_juga_membuat_perhatian(): void
    {
        $this->assertSame('perhatian', StatusGizi::ringkasanIbu([$this->h(2.5, 'Gizi lebih')])[0]);
        $this->assertSame('perhatian', StatusGizi::ringkasanIbu([$this->h(3.4, 'Obesitas')])[0]);
    }

    public function test_kategori_ringan_non_normal_hanya_dipantau(): void
    {
        $this->assertSame('pantau', StatusGizi::ringkasanIbu([$this->h(1.2, 'Risiko berat badan lebih')])[0]);
        $this->assertSame('pantau', StatusGizi::ringkasanIbu([$this->h(1.5, 'Berisiko gizi lebih')])[0]);
    }

    public function test_hasil_yang_tidak_bisa_dihitung_tidak_dianggap_normal(): void
    {
        $this->assertSame('sebagian', StatusGizi::ringkasanIbu([
            $this->h(0.1, 'Berat badan normal'), $this->h(null, null),
        ])[0]);
    }

    public function test_perhatian_mengalahkan_hasil_yang_tidak_lengkap(): void
    {
        $this->assertSame('perhatian', StatusGizi::ringkasanIbu([
            $this->h(-3.4, 'Berat badan sangat kurang'), $this->h(null, null),
        ])[0]);
    }

    public function test_tanpa_hasil(): void
    {
        $this->assertSame('kosong', StatusGizi::ringkasanIbu([])[0]);
        // Satu-satunya indikator tidak bisa dihitung: bukan "normal", bukan "kosong".
        $this->assertSame('sebagian', StatusGizi::ringkasanIbu([$this->h(null, null)])[0]);
    }
}
