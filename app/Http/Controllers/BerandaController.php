<?php

namespace App\Http\Controllers;

use App\Support\StatusGizi;
use App\Support\Umur;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BerandaController extends Controller
{
    public function ibu(): View
    {
        $wali = DB::table('guardians')->where('user_id', auth()->id())->first();

        $anak = collect();
        if ($wali) {
            $anak = DB::table('children')
                ->where('guardian_id', $wali->id)
                ->where('is_active', true)
                ->orderBy('nama')
                ->get()
                ->map(function ($a) {
                    $a->umur = Umur::teks($a->tanggal_lahir);
                    $a->terakhir = DB::table('examinations')
                        ->where('child_id', $a->id)
                        ->orderByDesc('tanggal_periksa')
                        ->first();
                    $a->ringkasan = null;

                    if ($a->terakhir) {
                        $hasil = DB::table('examination_results')
                            ->where('examination_id', $a->terakhir->id)
                            ->get();
                        $a->ringkasan = StatusGizi::ringkasanIbu($hasil);
                    }

                    // Hanya catatan yang ditandai terlihat oleh ibu.
                    $a->pesan = DB::table('follow_up_notes as n')
                        ->join('users as u', 'u.id', '=', 'n.user_id')
                        ->where('n.child_id', $a->id)
                        ->where('n.terlihat_ibu', true)
                        ->whereNull('n.deleted_at')
                        ->orderByDesc('n.id')
                        ->limit(3)
                        ->get(['n.jenis', 'n.isi', 'n.created_at', 'n.updated_at', 'u.nama as penulis']);

                    return $a;
                });
        }

        $jadwal = DB::table('schedules')
            ->where('tanggal', '>=', now()->toDateString())
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->first();

        return view('ibu.beranda', compact('anak', 'jadwal'));
    }

    public function kader(): View
    {
        $awal = now()->startOfMonth()->toDateString();
        $akhir = now()->endOfMonth()->toDateString();

        $aktif = DB::table('children')->where('is_active', true)->count();

        $belum = DB::table('children')
            ->where('is_active', true)
            ->whereNotExists(function ($q) use ($awal, $akhir) {
                $q->select(DB::raw(1))
                    ->from('examinations')
                    ->whereColumn('examinations.child_id', 'children.id')
                    ->whereBetween('examinations.tanggal_periksa', [$awal, $akhir]);
            })
            ->count();

        return view('kader.beranda', [
            'aktif' => $aktif,
            'sudah' => $aktif - $belum,
            'belum' => $belum,
            'jadwal' => $this->jadwalBerikutnya(),
        ]);
    }

    public function bidan(): View
    {
        $terakhir = DB::table('examinations')
            ->select('child_id', DB::raw('MAX(tanggal_periksa) as tgl'))
            ->groupBy('child_id');

        $baris = DB::table('examinations as e')
            ->joinSub($terakhir, 't', function ($j) {
                $j->on('t.child_id', '=', 'e.child_id')->on('t.tgl', '=', 'e.tanggal_periksa');
            })
            ->join('children as c', 'c.id', '=', 'e.child_id')
            ->join('examination_results as r', 'r.examination_id', '=', 'e.id')
            ->whereIn('r.kategori', StatusGizi::PERLU_TINJAU)
            ->orderByDesc('e.tanggal_periksa')
            ->limit(100)
            ->get(['c.id as anak_id', 'c.nama', 'c.tanggal_lahir', 'e.id as pemeriksaan_id', 'e.tanggal_periksa', 'r.indikator', 'r.kategori']);

        $daftar = $baris->groupBy('anak_id')->map(function ($g) {
            $p = $g->first();
            return (object) [
                'anak_id' => $p->anak_id,
                'pemeriksaan_id' => $p->pemeriksaan_id,
                'nama' => $p->nama,
                'umur' => Umur::teks($p->tanggal_lahir),
                'tanggal' => $p->tanggal_periksa,
                'kategori' => $g->pluck('kategori')->unique()->implode(', '),
            ];
        })->values();

        return view('bidan.beranda', ['daftar' => $daftar, 'jadwal' => $this->jadwalBerikutnya()]);
    }

    private function jadwalBerikutnya(): ?object
    {
        return DB::table('schedules')
            ->where('tanggal', '>=', now()->toDateString())
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->first();
    }
}
