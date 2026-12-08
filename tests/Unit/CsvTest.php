<?php

namespace Tests\Unit;

use App\Services\Laporan\Csv;
use PHPUnit\Framework\TestCase;

class CsvTest extends TestCase
{
    public function test_awalan_rumus_diamankan_pada_teks_bebas(): void
    {
        $this->assertSame("'=1+1", Csv::teks('=1+1'));
        $this->assertSame("'+62812", Csv::teks('+62812'));
        $this->assertSame("'-cmd", Csv::teks('-cmd'));
        $this->assertSame("'@SUM(A1)", Csv::teks('@SUM(A1)'));
    }

    public function test_teks_biasa_tidak_berubah(): void
    {
        $this->assertSame('Rafi Pratama', Csv::teks('Rafi Pratama'));
        $this->assertSame('Siti = ibu', Csv::teks('Siti = ibu')); // hanya awalan yang berbahaya
        $this->assertSame('', Csv::teks(null));
    }

    public function test_hasil_diawali_bom_utf8_agar_huruf_terbaca_di_excel(): void
    {
        $this->assertStringStartsWith("\xEF\xBB\xBF", Csv::tulis([['a']]));
    }

    public function test_pemisah_titik_koma_dan_baris_baru_crlf(): void
    {
        $isi = Csv::tulis([['Nama', 'Berat'], ['Rafi', '8,5']]);

        $this->assertSame("\xEF\xBB\xBFNama;Berat\r\nRafi;8,5\r\n", $isi);
    }

    public function test_spasi_tidak_membuat_sel_dikutip(): void
    {
        $this->assertSame("\xEF\xBB\xBFRafi Pratama;L\r\n", Csv::tulis([['Rafi Pratama', 'L']]));
    }

    public function test_koma_desimal_tidak_dikutip_karena_pemisahnya_titik_koma(): void
    {
        $this->assertStringContainsString("Rafi;8,5\r\n", Csv::tulis([['Rafi', '8,5']]));
    }

    public function test_sel_berisi_titik_koma_kutip_atau_baris_baru_dikutip_dengan_benar(): void
    {
        $isi = Csv::tulis([['a;b', 'dia berkata "halo"', "baris1\nbaris2"]]);

        $this->assertStringContainsString('"a;b"', $isi);
        $this->assertStringContainsString('"dia berkata ""halo"""', $isi);
        $this->assertStringContainsString("\"baris1\nbaris2\"", $isi);
    }

    public function test_nilai_null_menjadi_sel_kosong_dan_angka_menjadi_teks(): void
    {
        $this->assertStringContainsString("a;;3;4.5\r\n", Csv::tulis([['a', null, 3, 4.5]]));
    }

    public function test_huruf_indonesia_dan_aksen_tidak_rusak(): void
    {
        $this->assertStringContainsString('Nurjanah Ç', Csv::tulis([['Nurjanah Ç']]));
    }
}
