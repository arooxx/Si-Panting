<?php

namespace App\Services\Anthropometry;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Menilai satu pemeriksaan balita: menghitung umur, memilih tabel yang tepat,
 * menghitung Z-score dan menentukan kategori per indikator.
 *
 * Alat bantu skrining, bukan diagnosis. Hasil harus dapat ditinjau bidan.
 */
class GrowthAssessment
{
    private const HARI_PER_BULAN = 30.4375;
    private const BATAS_UMUR_BULAN = 60.0;
    private const BATAS_BERBARING_BULAN = 24.0;

    public function __construct(private readonly ReferenceTable $tabel)
    {
    }

    /**
     * @param string $jenisKelamin  'L' atau 'P'
     * @param string $tanggalLahir  format Y-m-d
     * @param string $tanggalPeriksa format Y-m-d
     * @param string $caraUkur      'berbaring' atau 'berdiri'
     * @return array{umur_hari: int, umur_bulan: float, hasil: list<array<string, mixed>>, peringatan: list<string>}
     */
    public function nilai(
        string $jenisKelamin,
        string $tanggalLahir,
        string $tanggalPeriksa,
        float $beratKg,
        float $panjangTinggiCm,
        string $caraUkur,
    ): array {
        if (! in_array($jenisKelamin, ['L', 'P'], true)) {
            throw new InvalidArgumentException('Jenis kelamin harus L atau P.');
        }
        if (! in_array($caraUkur, ['berbaring', 'berdiri'], true)) {
            throw new InvalidArgumentException('Cara ukur harus berbaring atau berdiri.');
        }
        if ($beratKg <= 0 || $panjangTinggiCm <= 0) {
            throw new InvalidArgumentException('Berat dan panjang/tinggi badan harus lebih dari nol.');
        }

        $hari = $this->umurHari($tanggalLahir, $tanggalPeriksa);
        $bulan = $hari / self::HARI_PER_BULAN;
        $peringatan = [];

        if ($bulan > self::BATAS_UMUR_BULAN) {
            return [
                'umur_hari' => $hari,
                'umur_bulan' => round($bulan, 2),
                'hasil' => [],
                'peringatan' => ['Umur di atas 60 bulan, di luar cakupan perhitungan balita.'],
            ];
        }

        $dibawahDuaTahun = $bulan < self::BATAS_BERBARING_BULAN;

        if ($dibawahDuaTahun && $caraUkur === 'berdiri') {
            $peringatan[] = 'Anak di bawah 24 bulan seharusnya diukur berbaring (panjang badan). Periksa kembali cara ukur.';
        }
        if (! $dibawahDuaTahun && $caraUkur === 'berbaring') {
            $peringatan[] = 'Anak 24 bulan ke atas seharusnya diukur berdiri (tinggi badan). Periksa kembali cara ukur.';
        }

        $hasil = [
            $this->hitung('BB_U', $jenisKelamin, $bulan, $beratKg, true),
            $this->hitung($dibawahDuaTahun ? 'PB_U' : 'TB_U', $jenisKelamin, $bulan, $panjangTinggiCm, false),
            $this->hitung($dibawahDuaTahun ? 'BB_PB' : 'BB_TB', $jenisKelamin, $panjangTinggiCm, $beratKg, true),
        ];

        return [
            'umur_hari' => $hari,
            'umur_bulan' => round($bulan, 2),
            'hasil' => $hasil,
            'peringatan' => $peringatan,
        ];
    }

    private function umurHari(string $lahir, string $periksa): int
    {
        $a = new DateTimeImmutable($lahir);
        $b = new DateTimeImmutable($periksa);
        $selisih = (int) $a->diff($b)->format('%r%a');

        if ($selisih < 0) {
            throw new InvalidArgumentException('Tanggal periksa lebih awal dari tanggal lahir.');
        }

        return $selisih;
    }

    /** @return array<string, mixed> */
    private function hitung(string $indikator, string $jk, float $x, float $nilai, bool $indikatorBerat): array
    {
        $lms = $this->tabel->lms($indikator, $jk, $x);

        if ($lms === null) {
            return [
                'indikator' => $indikator,
                'zscore' => null,
                'kategori' => null,
                'referensi_versi' => ReferenceTable::VERSI,
                'keterangan' => 'Di luar rentang tabel referensi WHO',
            ];
        }

        $z = $indikatorBerat
            ? ZScoreCalculator::untukBerat($nilai, $lms['l'], $lms['m'], $lms['s'])
            : ZScoreCalculator::raw($nilai, $lms['l'], $lms['m'], $lms['s']);

        return [
            'indikator' => $indikator,
            'zscore' => round($z, 2),
            'kategori' => GrowthCategory::tentukan($indikator, $z), // dari z tanpa pembulatan
            'referensi_versi' => ReferenceTable::VERSI,
            'keterangan' => $this->tandaiTidakBiasa($indikator, $z),
        ];
    }

    /** Batas "tidak biasa" mengikuti rentang penandaan WHO; verifikasi sebelum dipakai. */
    private function tandaiTidakBiasa(string $indikator, float $z): ?string
    {
        $tidakBiasa = match ($indikator) {
            'BB_U' => $z < -6 || $z > 5,
            'PB_U', 'TB_U' => $z < -6 || $z > 6,
            default => $z < -5 || $z > 5,
        };

        return $tidakBiasa ? 'Nilai tidak biasa, periksa ulang pengukuran' : null;
    }
}
