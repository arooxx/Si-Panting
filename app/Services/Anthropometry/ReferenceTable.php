<?php

namespace App\Services\Anthropometry;

use Illuminate\Support\Facades\DB;

/**
 * Mengambil parameter L, M, S dari tabel reference_lms dan melakukan
 * interpolasi linear di antara dua baris terdekat. Di luar rentang tabel
 * hasilnya null; nilai tidak pernah ditebak.
 */
class ReferenceTable
{
    public const VERSI = 'WHO-2006-bulanan';

    /** @var array<string, list<array{0: float, 1: float, 2: float, 3: float}>> */
    private array $cache = [];

    /** @return array{l: float, m: float, s: float}|null */
    public function lms(string $indikator, string $jenisKelamin, float $x): ?array
    {
        return self::interpolasi($this->baris($indikator, $jenisKelamin), $x);
    }

    /**
     * @param list<array{0: float, 1: float, 2: float, 3: float}> $baris urut menurut x: [x, l, m, s]
     * @return array{l: float, m: float, s: float}|null
     */
    public static function interpolasi(array $baris, float $x): ?array
    {
        $n = count($baris);
        if ($n === 0) {
            return null;
        }

        $eps = 1e-9;
        if ($x < $baris[0][0] - $eps || $x > $baris[$n - 1][0] + $eps) {
            return null;
        }

        for ($i = 0; $i < $n; $i++) {
            if (abs($baris[$i][0] - $x) < $eps) {
                return ['l' => $baris[$i][1], 'm' => $baris[$i][2], 's' => $baris[$i][3]];
            }

            if ($baris[$i][0] > $x) {
                $a = $baris[$i - 1];
                $b = $baris[$i];
                $t = ($x - $a[0]) / ($b[0] - $a[0]);

                return [
                    'l' => $a[1] + ($b[1] - $a[1]) * $t,
                    'm' => $a[2] + ($b[2] - $a[2]) * $t,
                    's' => $a[3] + ($b[3] - $a[3]) * $t,
                ];
            }
        }

        return null;
    }

    /**
     * Semua baris tabel untuk satu indikator dan jenis kelamin, urut menurut x: [x, l, m, s].
     * Dipakai untuk menggambar kurva referensi pada grafik pertumbuhan.
     *
     * @return list<array{0: float, 1: float, 2: float, 3: float}>
     */
    public function semua(string $indikator, string $jenisKelamin): array
    {
        return $this->baris($indikator, $jenisKelamin);
    }

    /** @return list<array{0: float, 1: float, 2: float, 3: float}> */
    private function baris(string $indikator, string $jenisKelamin): array
    {
        $kunci = $indikator . '|' . $jenisKelamin;

        return $this->cache[$kunci] ??= DB::table('reference_lms')
            ->where('indikator', $indikator)
            ->where('jenis_kelamin', $jenisKelamin)
            ->where('versi', self::VERSI)
            ->orderBy('x')
            ->get(['x', 'l', 'm', 's'])
            ->map(fn ($r) => [(float) $r->x, (float) $r->l, (float) $r->m, (float) $r->s])
            ->all();
    }
}
