<?php

namespace App\Http\Controllers;

use App\Services\Laporan\LaporanBulanan;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Laporan bulanan untuk kader dan bidan. Berisi data pribadi anak dan wali, jadi
 * unduhan dibatasi dua peran itu dan dicatat di audit log.
 */
class LaporanController extends Controller
{
    private const JENIS = ['rekap' => 'rekap-pengukuran', 'belum' => 'belum-diukur', 'tinjau' => 'perlu-ditinjau'];

    public function index(Request $request, LaporanBulanan $layanan): View
    {
        [$tahun, $bulan] = $this->periode($request);

        return view('laporan.index', [
            'lap' => $layanan->bangun($tahun, $bulan),
            'tahunPilihan' => range(now()->year, max(2020, now()->year - 4)),
        ]);
    }

    public function unduh(Request $request, string $jenis, LaporanBulanan $layanan): StreamedResponse
    {
        abort_unless(array_key_exists($jenis, self::JENIS), 404);

        [$tahun, $bulan] = $this->periode($request);
        $lap = $layanan->bangun($tahun, $bulan);

        $isi = match ($jenis) {
            'rekap' => LaporanBulanan::csvRekap($lap),
            'belum' => LaporanBulanan::csvBelumDiukur($lap),
            'tinjau' => LaporanBulanan::csvPerluTinjau($lap),
        };

        Audit::catat('ekspor_laporan_' . $jenis, $request->user()->id, 'laporan', $tahun * 100 + $bulan);

        $nama = sprintf('laporan-%s-%04d-%02d.csv', self::JENIS[$jenis], $tahun, $bulan);

        return response()->streamDownload(function () use ($isi) {
            echo $isi;
        }, Str::ascii($nama), ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array{0: int, 1: int} [tahun, bulan]; nilai yang tidak masuk akal diganti bulan ini */
    private function periode(Request $request): array
    {
        $tahun = (int) $request->query('tahun', now()->year);
        $bulan = (int) $request->query('bulan', now()->month);

        if ($bulan < 1 || $bulan > 12) {
            $bulan = now()->month;
        }
        if ($tahun < 2020 || $tahun > now()->year + 1) {
            $tahun = now()->year;
        }

        return [$tahun, $bulan];
    }
}
