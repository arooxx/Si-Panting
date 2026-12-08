<?php

namespace Tests\Concerns;

use App\Services\Anthropometry\ReferenceTable;
use Illuminate\Support\Facades\DB;

/**
 * Mengisi tabel referensi uji: BB_U laki-laki bulan 0 sampai 3 (nilai asli WHO dari
 * file yang sudah diimpor). Indikator lain sengaja kosong.
 */
trait IsiReferensiUji
{
    protected function isiReferensiUji(): void
    {
        $baris = [
            [0, 0.3487, 3.3464, 0.14602],
            [1, 0.2297, 4.4709, 0.13395],
            [2, 0.197, 5.5675, 0.12385],
            [3, 0.1738, 6.3762, 0.11727],
        ];

        foreach ($baris as [$x, $l, $m, $s]) {
            DB::table('reference_lms')->insert([
                'indikator' => 'BB_U', 'jenis_kelamin' => 'L', 'x' => $x,
                'l' => $l, 'm' => $m, 's' => $s, 'versi' => ReferenceTable::VERSI,
            ]);
        }
    }
}
