<?php

namespace App\Services\Growth;

use App\Models\Child;
use App\Services\Anthropometry\ReferenceTable;
use App\Services\Anthropometry\ZScoreCalculator;
use App\Support\Tanggal;

/**
 * Menyusun data grafik pertumbuhan: kurva referensi WHO (-3, -2, median, +2, +3 SD)
 * yang dihitung dari tabel L, M, S di database, ditambah titik pengukuran anak.
 * Tidak ada angka kurva yang diketik manual.
 */
class GrowthChartData
{
    /** Simpangan baku yang digambar sebagai kurva. */
    public const SD = [-3, -2, 0, 2, 3];

    private const HARI_PER_BULAN = 30.4375;
    private const BATAS_BERBARING_BULAN = 24;

    public function __construct(private readonly ReferenceTable $tabel)
    {
    }

    /**
     * @param iterable<object> $pemeriksaan baris examinations (umur_hari, tanggal_periksa, berat_badan_kg, panjang_tinggi_cm, cara_ukur)
     * @return array<string, mixed>
     */
    public function untuk(Child $child, iterable $pemeriksaan, bool $rinci): array
    {
        $jk = $child->jenis_kelamin;

        $berat = self::kurva($this->tabel->semua('BB_U', $jk));
        $tinggi = self::kurva(self::gabungTinggi(
            $this->tabel->semua('PB_U', $jk),
            $this->tabel->semua('TB_U', $jk),
        ));

        $titik = [];
        foreach ($pemeriksaan as $p) {
            $titik[] = [
                'x' => round($p->umur_hari / self::HARI_PER_BULAN, 2),
                'tanggal' => Tanggal::hmt($p->tanggal_periksa),
                'berat' => (float) $p->berat_badan_kg,
                'tinggi' => (float) $p->panjang_tinggi_cm,
                'cara' => $p->cara_ukur,
            ];
        }
        usort($titik, fn ($a, $b) => $a['x'] <=> $b['x']);

        return [
            'rinci' => $rinci,
            'nama' => $child->nama,
            'kurva' => ['berat' => $berat, 'tinggi' => $tinggi],
            'titik' => $titik,
        ];
    }

    /**
     * Nilai pengukuran pada tiap SD untuk setiap baris tabel.
     *
     * @param list<array{0: float, 1: float, 2: float, 3: float}> $baris [x, l, m, s]
     * @return array<string, list<float>> kunci: "x", "-3", "-2", "0", "2", "3"
     */
    public static function kurva(array $baris): array
    {
        $hasil = ['x' => []];
        foreach (self::SD as $k) {
            $hasil[(string) $k] = [];
        }

        foreach ($baris as [$x, $l, $m, $s]) {
            $hasil['x'][] = $x;
            foreach (self::SD as $k) {
                $hasil[(string) $k][] = round(ZScoreCalculator::nilaiPadaSd($k, $l, $m, $s), 2);
            }
        }

        return $hasil;
    }

    /**
     * Panjang badan (berbaring) dipakai di bawah 24 bulan, tinggi badan (berdiri) dari 24 bulan,
     * sesuai pemisahan tabel WHO. Pada bulan ke-24 kurva loncat karena beda cara ukur.
     *
     * @param list<array{0: float, 1: float, 2: float, 3: float}> $panjang
     * @param list<array{0: float, 1: float, 2: float, 3: float}> $tinggi
     * @return list<array{0: float, 1: float, 2: float, 3: float}>
     */
    public static function gabungTinggi(array $panjang, array $tinggi): array
    {
        $gabung = array_merge(
            array_values(array_filter($panjang, fn ($b) => $b[0] < self::BATAS_BERBARING_BULAN)),
            array_values(array_filter($tinggi, fn ($b) => $b[0] >= self::BATAS_BERBARING_BULAN)),
        );
        usort($gabung, fn ($a, $b) => $a[0] <=> $b[0]);

        return $gabung;
    }
}
