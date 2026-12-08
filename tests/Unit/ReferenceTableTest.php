<?php

namespace Tests\Unit;

use App\Services\Anthropometry\ReferenceTable;
use PHPUnit\Framework\TestCase;

class ReferenceTableTest extends TestCase
{
    private function baris(): array
    {
        // [x, l, m, s]; bulan 1 dan 2 dari BB_U laki-laki
        return [
            [0.0, 0.3487, 3.3464, 0.14602],
            [1.0, 0.2297, 4.4709, 0.13395],
            [2.0, 0.197, 5.5675, 0.12385],
        ];
    }

    public function test_nilai_tepat_di_baris_tabel(): void
    {
        $r = ReferenceTable::interpolasi($this->baris(), 1.0);
        $this->assertEqualsWithDelta(4.4709, $r['m'], 1e-9);
    }

    public function test_interpolasi_di_tengah_dua_baris(): void
    {
        $r = ReferenceTable::interpolasi($this->baris(), 1.5);
        $this->assertEqualsWithDelta(0.21335, $r['l'], 1e-6);
        $this->assertEqualsWithDelta(5.0192, $r['m'], 1e-6);
        $this->assertEqualsWithDelta(0.1289, $r['s'], 1e-6);
    }

    public function test_di_luar_rentang_menghasilkan_null(): void
    {
        $this->assertNull(ReferenceTable::interpolasi($this->baris(), -0.5));
        $this->assertNull(ReferenceTable::interpolasi($this->baris(), 2.5));
        $this->assertNull(ReferenceTable::interpolasi([], 1.0));
    }
}
