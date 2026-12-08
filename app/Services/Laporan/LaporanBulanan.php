<?php

namespace App\Services\Laporan;

use App\Support\Angka;
use App\Support\StatusGizi;
use App\Support\Tanggal;
use App\Support\Umur;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Rekap bulanan Posyandu. Setiap anak dihitung dengan pengukuran TERAKHIR di bulan itu.
 * Semua angka berasal dari database; tidak ada yang dihitung ulang di sini selain pencacahan.
 */
class LaporanBulanan
{
    /** Urutan kategori pada tabel distribusi. */
    public const URUTAN = [
        'bbu' => ['judul' => 'Berat badan menurut umur', 'kategori' => ['Berat badan sangat kurang', 'Berat badan kurang', 'Berat badan normal', 'Risiko berat badan lebih']],
        'tbu' => ['judul' => 'Panjang/tinggi badan menurut umur', 'kategori' => ['Sangat pendek', 'Pendek', 'Normal', 'Tinggi']],
        'bbtb' => ['judul' => 'Berat badan menurut panjang/tinggi badan', 'kategori' => ['Gizi buruk', 'Gizi kurang', 'Gizi baik', 'Berisiko gizi lebih', 'Gizi lebih', 'Obesitas']],
    ];

    /** @return array<string, mixed> */
    public function bangun(int $tahun, int $bulan): array
    {
        $awal = Carbon::create($tahun, $bulan, 1)->startOfMonth();
        $awalStr = $awal->toDateString();
        $akhirStr = $awal->copy()->endOfMonth()->toDateString();

        $terakhir = $this->pengukuranTerakhir($awalStr, $akhirStr);
        $idDiukur = $terakhir->pluck('child_id')->all();

        $hasil = DB::table('examination_results')
            ->whereIn('examination_id', $terakhir->pluck('pid'))
            ->get()
            ->groupBy('examination_id');

        $baris = $terakhir->map(fn ($p) => $this->susunBaris($p, ($hasil[$p->pid] ?? collect())->keyBy('indikator')))
            ->sortBy('nama', SORT_NATURAL | SORT_FLAG_CASE)->values();

        // Sasaran: terdaftar sampai akhir bulan, dan masih aktif atau diukur di bulan itu.
        $sasaran = DB::table('children as c')
            ->leftJoin('guardians as g', 'g.id', '=', 'c.guardian_id')
            ->where('c.tanggal_daftar', '<=', $akhirStr)
            ->where('c.tanggal_lahir', '<=', $akhirStr)
            ->where(function ($q) use ($idDiukur) {
                $q->where('c.is_active', true);
                if ($idDiukur) {
                    $q->orWhereIn('c.id', $idDiukur);
                }
            })
            ->orderBy('c.nama')
            ->get(['c.id', 'c.nama', 'c.jenis_kelamin', 'c.tanggal_lahir', 'g.nama as wali', 'g.no_hp']);

        $belum = $sasaran->reject(fn ($c) => in_array($c->id, $idDiukur, true))->values()->map(function ($c) use ($akhirStr) {
            $c->umur = Umur::teks($c->tanggal_lahir, $akhirStr);

            return $c;
        });

        return [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'nama_periode' => Tanggal::namaBulan($bulan) . ' ' . $tahun,
            'sasaran' => $sasaran->count(),
            'diukur' => $baris->count(),
            'belum' => $belum->count(),
            'baris' => $baris,
            'belum_diukur' => $belum,
            'perlu_tinjau' => $baris->where('perlu_tinjau', true)->values(),
            'distribusi' => $this->distribusi($baris),
        ];
    }

    /** @return Collection<int, object> satu baris per anak: pengukuran terakhir di bulan itu */
    private function pengukuranTerakhir(string $awal, string $akhir): Collection
    {
        return DB::table('examinations as e')
            ->join('children as c', 'c.id', '=', 'e.child_id')
            ->leftJoin('guardians as g', 'g.id', '=', 'c.guardian_id')
            ->whereBetween('e.tanggal_periksa', [$awal, $akhir])
            ->orderBy('e.child_id')
            ->orderBy('e.tanggal_periksa')
            ->get([
                'e.id as pid', 'e.child_id', 'e.tanggal_periksa', 'e.berat_badan_kg', 'e.panjang_tinggi_cm', 'e.cara_ukur',
                'c.nama', 'c.jenis_kelamin', 'c.tanggal_lahir', 'g.nama as wali', 'g.no_hp',
            ])
            ->groupBy('child_id')
            ->map(fn ($g) => $g->last())
            ->values();
    }

    private function susunBaris(object $p, Collection $per): object
    {
        $tbu = $per['PB_U'] ?? $per['TB_U'] ?? null;
        $bbtb = $per['BB_PB'] ?? $per['BB_TB'] ?? null;
        $bbu = $per['BB_U'] ?? null;

        $kategori = array_filter([$bbu?->kategori, $tbu?->kategori, $bbtb?->kategori]);

        return (object) [
            'child_id' => $p->child_id,
            'nama' => $p->nama,
            'jk' => $p->jenis_kelamin === 'L' ? 'L' : 'P',
            'umur' => Umur::teks($p->tanggal_lahir, $p->tanggal_periksa),
            'tanggal' => $p->tanggal_periksa,
            'pemeriksaan_id' => $p->pid,
            'berat' => $p->berat_badan_kg,
            'tinggi' => $p->panjang_tinggi_cm,
            'cara' => $p->cara_ukur,
            'wali' => $p->wali,
            'no_hp' => $p->no_hp,
            'bbu' => $bbu?->kategori, 'z_bbu' => $bbu?->zscore,
            'tbu' => $tbu?->kategori, 'z_tbu' => $tbu?->zscore,
            'bbtb' => $bbtb?->kategori, 'z_bbtb' => $bbtb?->zscore,
            'perlu_tinjau' => count(array_intersect($kategori, StatusGizi::PERLU_TINJAU)) > 0,
            'kategori_bermasalah' => implode(', ', array_values(array_intersect($kategori, StatusGizi::PERLU_TINJAU))),
        ];
    }

    /**
     * @param Collection<int, object> $baris
     * @return array<string, array{judul: string, isi: list<array{0: string, 1: int}>}>
     */
    private function distribusi(Collection $baris): array
    {
        $hasil = [];

        foreach (self::URUTAN as $kunci => $def) {
            $nilai = $baris->pluck($kunci);
            $isi = [];
            foreach ($def['kategori'] as $k) {
                $isi[] = [$k, $nilai->filter(fn ($v) => $v === $k)->count()];
            }

            $takTerhitung = $nilai->filter(fn ($v) => $v === null)->count();
            if ($takTerhitung > 0) {
                $isi[] = ['Tidak dapat dihitung', $takTerhitung];
            }

            $hasil[$kunci] = ['judul' => $def['judul'], 'isi' => $isi];
        }

        return $hasil;
    }

    // ---------------- CSV ----------------

    /** @param array<string, mixed> $lap */
    public static function csvRekap(array $lap): string
    {
        $baris = [[
            'Nama anak', 'Jenis kelamin', 'Umur', 'Tanggal ukur', 'Berat (kg)', 'Panjang/tinggi (cm)', 'Cara ukur',
            'BB/U', 'Z-score BB/U', 'PB/U atau TB/U', 'Z-score PB/U atau TB/U', 'BB/PB atau BB/TB', 'Z-score BB/PB atau BB/TB',
            'Ibu/wali', 'Perlu ditinjau bidan',
        ]];

        foreach ($lap['baris'] as $b) {
            $baris[] = [
                Csv::teks($b->nama), $b->jk, $b->umur, Tanggal::hmt($b->tanggal),
                Angka::format($b->berat), Angka::format($b->tinggi, 1), $b->cara,
                $b->bbu, self::z($b->z_bbu), $b->tbu, self::z($b->z_tbu), $b->bbtb, self::z($b->z_bbtb),
                Csv::teks($b->wali), $b->perlu_tinjau ? 'Ya' : 'Tidak',
            ];
        }

        return Csv::tulis($baris);
    }

    /** @param array<string, mixed> $lap */
    public static function csvBelumDiukur(array $lap): string
    {
        $baris = [['Nama anak', 'Jenis kelamin', 'Umur', 'Ibu/wali', 'Nomor HP wali']];

        foreach ($lap['belum_diukur'] as $c) {
            $baris[] = [Csv::teks($c->nama), $c->jenis_kelamin, $c->umur, Csv::teks($c->wali), Csv::teks($c->no_hp)];
        }

        return Csv::tulis($baris);
    }

    /** @param array<string, mixed> $lap */
    public static function csvPerluTinjau(array $lap): string
    {
        $baris = [['Nama anak', 'Jenis kelamin', 'Umur', 'Tanggal ukur', 'Kategori yang perlu ditinjau', 'Ibu/wali', 'Nomor HP wali']];

        foreach ($lap['perlu_tinjau'] as $b) {
            $baris[] = [Csv::teks($b->nama), $b->jk, $b->umur, Tanggal::hmt($b->tanggal), $b->kategori_bermasalah, Csv::teks($b->wali), Csv::teks($b->no_hp)];
        }

        return Csv::tulis($baris);
    }

    private static function z(mixed $nilai): string
    {
        return $nilai === null ? '' : Angka::format($nilai, 2);
    }
}
