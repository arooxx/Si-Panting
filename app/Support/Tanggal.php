<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Http\Request;

class Tanggal
{
    /** Awalan penanda tanggal yang salah format, supaya aturan validasi menolaknya. */
    public const SALAH = '__salah__:';

    private const BULAN = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    public static function namaBulan(int $bulan): string
    {
        return self::BULAN[$bulan] ?? '-';
    }

    /**
     * Ubah isian pengguna menjadi Y-m-d. Menerima hari/bulan/tahun (28/11/2026, 1/2/2026,
     * 28-11-2026, 28.11.2026) dan Y-m-d. Mengembalikan null bila bukan tanggal yang sah.
     * Format bulan/hari/tahun TIDAK diterima: 12/25/2026 ditolak karena bulan 25 tidak ada.
     */
    public static function dariInput(?string $teks): ?string
    {
        $teks = trim((string) $teks);
        if ($teks === '') {
            return null;
        }

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:[ T].*)?$/', $teks, $m)) {
            return checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]) : null;
        }

        if (preg_match('/^(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{4})$/', $teks, $m)) {
            [$hari, $bulan, $tahun] = [(int) $m[1], (int) $m[2], (int) $m[3]];

            return checkdate($bulan, $hari, $tahun) ? sprintf('%04d-%02d-%02d', $tahun, $bulan, $hari) : null;
        }

        return null;
    }

    /** Nilai untuk ditampilkan di kolom isian tanggal: selalu hari/bulan/tahun. */
    public static function keInput(mixed $nilai): string
    {
        $nilai = trim((string) $nilai);
        if ($nilai === '') {
            return '';
        }
        if (str_starts_with($nilai, self::SALAH)) {
            return substr($nilai, strlen(self::SALAH)); // tampilkan apa yang diketik pengguna
        }

        $iso = self::dariInput($nilai);

        return $iso ? Carbon::parse($iso)->format('d/m/Y') : $nilai;
    }

    /**
     * Panggil sebelum validasi. Isian tanggal yang sah diubah ke Y-m-d; yang salah diberi
     * penanda sehingga aturan "date" menolaknya, dan isian kosong dibiarkan untuk aturan "required".
     */
    public static function normalisasi(Request $request, string ...$kolom): void
    {
        foreach ($kolom as $k) {
            $mentah = trim((string) $request->input($k, ''));
            if ($mentah === '') {
                continue;
            }

            $iso = self::dariInput($mentah);
            $request->merge([$k => $iso ?? self::SALAH . $mentah]);
        }
    }

    /** Hari/bulan/tahun, mis. 28/11/2026. */
    public static function hmt(?string $nilai): string
    {
        return $nilai ? Carbon::parse($nilai)->format('d/m/Y') : '-';
    }

    private const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    /** Nama hari dalam bahasa Indonesia, tidak bergantung pada pengaturan bahasa server. */
    public static function hari(?string $nilai): string
    {
        return $nilai ? self::HARI[Carbon::parse($nilai)->dayOfWeek] : '-';
    }

    /** Mis. "Sabtu, 28/11/2026". */
    public static function hariHmt(?string $nilai): string
    {
        return $nilai ? self::hari($nilai) . ', ' . self::hmt($nilai) : '-';
    }

    /** Jam dari kolom time ("08:00:00") menjadi "08.00". */
    public static function jam(?string $nilai): string
    {
        return $nilai ? str_replace(':', '.', substr($nilai, 0, 5)) : '-';
    }

    /** Hari/bulan/tahun dan jam, mis. 28/11/2026 14.35. */
    public static function hmtJam(?string $nilai): string
    {
        return $nilai ? Carbon::parse($nilai)->format('d/m/Y H.i') : '-';
    }
}
