<?php

namespace Tests\Unit;

use App\Support\Tanggal;
use PHPUnit\Framework\TestCase;

class TanggalTest extends TestCase
{
    public function test_format_hari_bulan_tahun(): void
    {
        $this->assertSame('28/11/2026', Tanggal::hmt('2026-11-28'));
        $this->assertSame('05/01/2027', Tanggal::hmt('2027-01-05'));
        $this->assertSame('28/11/2026', Tanggal::hmt('2026-11-28 14:35:10'));
    }

    public function test_format_dengan_jam(): void
    {
        $this->assertSame('28/11/2026 14.35', Tanggal::hmtJam('2026-11-28 14:35:10'));
    }

    public function test_nilai_kosong(): void
    {
        $this->assertSame('-', Tanggal::hmt(null));
        $this->assertSame('-', Tanggal::hmtJam(''));
    }

    public function test_nama_hari_bahasa_indonesia(): void
    {
        $this->assertSame('Sabtu', Tanggal::hari('2026-11-28'));
        $this->assertSame('Minggu', Tanggal::hari('2026-11-29'));
        $this->assertSame('Senin', Tanggal::hari('2026-11-30'));
        $this->assertSame('Jumat', Tanggal::hari('2026-12-04'));
    }

    public function test_hari_dengan_tanggal(): void
    {
        $this->assertSame('Sabtu, 28/11/2026', Tanggal::hariHmt('2026-11-28'));
        $this->assertSame('-', Tanggal::hariHmt(null));
    }

    public function test_format_jam_dari_kolom_time(): void
    {
        $this->assertSame('08.00', Tanggal::jam('08:00:00'));
        $this->assertSame('11.30', Tanggal::jam('11:30'));
        $this->assertSame('-', Tanggal::jam(null));
    }

    public function test_input_hari_bulan_tahun_diubah_ke_iso(): void
    {
        $this->assertSame('2026-11-28', Tanggal::dariInput('28/11/2026'));
        $this->assertSame('2026-02-01', Tanggal::dariInput('1/2/2026'));
        $this->assertSame('2026-11-28', Tanggal::dariInput('28-11-2026'));
        $this->assertSame('2026-11-28', Tanggal::dariInput('28.11.2026'));
        $this->assertSame('2026-11-28', Tanggal::dariInput(' 28/11/2026 '));
        $this->assertSame('2024-02-29', Tanggal::dariInput('29/02/2024'));
    }

    public function test_input_iso_tetap_diterima(): void
    {
        $this->assertSame('2026-11-28', Tanggal::dariInput('2026-11-28'));
        $this->assertSame('2026-11-28', Tanggal::dariInput('2026-11-28 10:00:00'));
    }

    public function test_format_bulan_hari_tahun_ditolak(): void
    {
        $this->assertNull(Tanggal::dariInput('12/25/2026'));   // bulan 25
        $this->assertNull(Tanggal::dariInput('11/30/2026'));   // bulan 30
    }

    public function test_tanggal_yang_tidak_ada_ditolak(): void
    {
        $this->assertNull(Tanggal::dariInput('31/02/2026'));
        $this->assertNull(Tanggal::dariInput('29/02/2026'));   // 2026 bukan tahun kabisat
        $this->assertNull(Tanggal::dariInput('00/11/2026'));
        $this->assertNull(Tanggal::dariInput('2026-02-31'));
    }

    public function test_sampah_dan_kosong_ditolak(): void
    {
        $this->assertNull(Tanggal::dariInput(''));
        $this->assertNull(Tanggal::dariInput(null));
        $this->assertNull(Tanggal::dariInput('kemarin'));
        $this->assertNull(Tanggal::dariInput('28/11/26'));
        $this->assertNull(Tanggal::dariInput('28/11'));
    }

    public function test_tampilan_di_kolom_isian_selalu_hari_bulan_tahun(): void
    {
        $this->assertSame('28/11/2026', Tanggal::keInput('2026-11-28'));
        $this->assertSame('28/11/2026', Tanggal::keInput('28/11/2026'));
        $this->assertSame('', Tanggal::keInput(null));
        $this->assertSame('12/25/2026', Tanggal::keInput(Tanggal::SALAH . '12/25/2026')); // apa yang diketik tidak hilang
    }

    public function test_normalisasi_permintaan(): void
    {
        $r = \Illuminate\Http\Request::create('/', 'POST', [
            'tgl_benar' => '28/11/2026', 'tgl_salah' => '12/25/2026', 'tgl_kosong' => '', 'tgl_iso' => '2026-11-28',
        ]);

        Tanggal::normalisasi($r, 'tgl_benar', 'tgl_salah', 'tgl_kosong', 'tgl_iso', 'tidak_ada');

        $this->assertSame('2026-11-28', $r->input('tgl_benar'));
        $this->assertSame(Tanggal::SALAH . '12/25/2026', $r->input('tgl_salah'));
        $this->assertSame('', $r->input('tgl_kosong'));
        $this->assertSame('2026-11-28', $r->input('tgl_iso'));
        $this->assertNull($r->input('tidak_ada'));
    }

    public function test_nama_bulan(): void
    {
        $this->assertSame('Januari', Tanggal::namaBulan(1));
        $this->assertSame('Desember', Tanggal::namaBulan(12));
        $this->assertSame('-', Tanggal::namaBulan(13));
    }
}
