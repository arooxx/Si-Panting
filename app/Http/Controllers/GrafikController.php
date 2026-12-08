<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Services\Growth\GrowthChartData;
use App\Support\Angka;
use App\Support\StatusGizi;
use App\Support\Umur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Grafik pertumbuhan. Kader dan bidan melihat versi lengkap (kurva SD dan Z-score).
 * Ibu melihat versi sederhana, hanya untuk anaknya sendiri, tanpa Z-score dan tanpa nama kategori.
 */
class GrafikController extends Controller
{
    public function nakes(Child $child, GrowthChartData $data): View
    {
        $periksa = $this->periksa($child);

        $hasil = DB::table('examination_results')
            ->whereIn('examination_id', $periksa->pluck('id'))
            ->get()
            ->groupBy('examination_id');

        // Tabel dari yang terbaru. Z-score dan kategori tampil bersama kategorinya.
        $tabel = $periksa->sortByDesc('tanggal_periksa')->values()->map(function ($p) use ($hasil) {
            $per = ($hasil[$p->id] ?? collect())->keyBy('indikator');
            $format = function ($r) {
                if (! $r || $r->zscore === null) {
                    return '-';
                }

                return Angka::format($r->zscore, 2) . ' (' . $r->kategori . ')';
            };

            return (object) [
                'tanggal' => $p->tanggal_periksa,
                'umur_hari' => $p->umur_hari,
                'berat' => $p->berat_badan_kg,
                'tinggi' => $p->panjang_tinggi_cm,
                'cara' => $p->cara_ukur,
                'bbu' => $format($per['BB_U'] ?? null),
                'tbu' => $format($per['PB_U'] ?? $per['TB_U'] ?? null),
            ];
        });

        return view('grafik.nakes', [
            'child' => $child->load('guardian'),
            'data' => $data->untuk($child, $periksa, true),
            'tabel' => $tabel,
        ]);
    }

    public function ibu(Request $request, Child $child, GrowthChartData $data): View
    {
        // Ibu hanya boleh melihat anak yang terhubung dengan akunnya. 404 agar keberadaan anak lain tidak bocor.
        $milikSaya = DB::table('guardians')
            ->where('user_id', $request->user()->id)
            ->where('id', $child->guardian_id)
            ->exists();
        abort_unless($milikSaya, 404);

        $periksa = $this->periksa($child);

        $ringkasan = null;
        if ($periksa->isNotEmpty()) {
            $terakhir = $periksa->last();
            $ringkasan = StatusGizi::ringkasanIbu(
                DB::table('examination_results')->where('examination_id', $terakhir->id)->get()
            );
        }

        return view('grafik.ibu', [
            'child' => $child,
            'umur' => Umur::teks($child->tanggal_lahir),
            'data' => $data->untuk($child, $periksa, false),
            'ringkasan' => $ringkasan,
            'periksa' => $periksa->sortByDesc('tanggal_periksa')->values(),
        ]);
    }

    private function periksa(Child $child)
    {
        return DB::table('examinations')
            ->where('child_id', $child->id)
            ->orderBy('tanggal_periksa')
            ->get(['id', 'tanggal_periksa', 'umur_hari', 'berat_badan_kg', 'panjang_tinggi_cm', 'cara_ukur']);
    }
}
