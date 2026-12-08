<?php

namespace Tests\Unit;

use App\Support\RiwayatPerubahan;
use PHPUnit\Framework\TestCase;

class RiwayatPerubahanTest extends TestCase
{
    private function dasar(): array
    {
        return [
            'tanggal_periksa' => '2026-11-01', 'berat_badan_kg' => '5.50', 'panjang_tinggi_cm' => '58.0',
            'cara_ukur' => 'berbaring', 'lingkar_kepala_cm' => null, 'catatan' => null,
            'hasil' => [['indikator' => 'BB_U', 'zscore' => '-0.67', 'kategori' => 'Berat badan normal']],
        ];
    }

    public function test_tanpa_perubahan_tidak_ada_baris(): void
    {
        $this->assertSame([], RiwayatPerubahan::ringkas($this->dasar(), $this->dasar()));
    }

    public function test_perubahan_berat_dan_kategori_dicatat_dalam_kalimat(): void
    {
        $baru = $this->dasar();
        $baru['berat_badan_kg'] = '4.50';
        $baru['hasil'] = [['indikator' => 'BB_U', 'zscore' => '-2.28', 'kategori' => 'Berat badan kurang']];

        $baris = RiwayatPerubahan::ringkas($this->dasar(), $baru);

        $this->assertContains('Berat badan: 5,5 kg menjadi 4,5 kg', $baris);
        $this->assertContains('Berat badan menurut umur: Berat badan normal menjadi Berat badan kurang', $baris);
    }

    public function test_angka_sama_dengan_format_berbeda_tidak_dianggap_berubah(): void
    {
        $baru = $this->dasar();
        $baru['berat_badan_kg'] = '5.5';

        $this->assertSame([], RiwayatPerubahan::ringkas($this->dasar(), $baru));
    }

    public function test_lingkar_kepala_dari_kosong_menjadi_terisi(): void
    {
        $baru = $this->dasar();
        $baru['lingkar_kepala_cm'] = '38.5';

        $this->assertContains('Lingkar kepala: kosong menjadi 38,5 cm', RiwayatPerubahan::ringkas($this->dasar(), $baru));
    }

    public function test_indikator_yang_semula_tidak_dapat_dihitung(): void
    {
        $lama = $this->dasar();
        $lama['hasil'][] = ['indikator' => 'PB_U', 'zscore' => null, 'kategori' => null];
        $baru = $this->dasar();
        $baru['hasil'][] = ['indikator' => 'PB_U', 'zscore' => '0.1', 'kategori' => 'Normal'];

        $this->assertContains(
            'Panjang badan menurut umur: tidak dapat dihitung menjadi Normal',
            RiwayatPerubahan::ringkas($lama, $baru)
        );
    }

    public function test_perubahan_tanggal_cara_ukur_dan_catatan(): void
    {
        $baru = $this->dasar();
        $baru['tanggal_periksa'] = '2026-11-02';
        $baru['cara_ukur'] = 'berdiri';
        $baru['catatan'] = 'anak menangis';

        $baris = RiwayatPerubahan::ringkas($this->dasar(), $baru);

        $this->assertContains('Tanggal pengukuran: 01/11/2026 menjadi 02/11/2026', $baris);
        $this->assertContains('Cara ukur: berbaring menjadi berdiri', $baris);
        $this->assertContains('Catatan diubah', $baris);
    }
}
