<?php

namespace App\Services\Laporan;

/**
 * Pembuat CSV untuk Excel berbahasa Indonesia: pemisah titik koma, BOM UTF-8 agar huruf
 * terbaca benar, baris baru CRLF. Teks bebas diamankan dari "formula injection".
 */
final class Csv
{
    /** Teks bebas (nama, alamat, catatan): awalan = + - @ diberi tanda petik agar tidak dibaca sebagai rumus. */
    public static function teks(?string $nilai): string
    {
        $nilai = (string) $nilai;

        return preg_match('/^[=+\-@\t\r]/', $nilai) ? "'" . $nilai : $nilai;
    }

    /**
     * Sel dikutip hanya bila mengandung pemisah, tanda kutip, atau baris baru.
     *
     * @param list<list<string|int|float|null>> $baris
     */
    public static function tulis(array $baris): string
    {
        $keluar = "\xEF\xBB\xBF";

        foreach ($baris as $b) {
            $keluar .= implode(';', array_map(fn ($n) => self::sel($n === null ? '' : (string) $n), $b)) . "\r\n";
        }

        return $keluar;
    }

    private static function sel(string $nilai): string
    {
        if (strpbrk($nilai, ";\"\r\n") === false) {
            return $nilai;
        }

        return '"' . str_replace('"', '""', $nilai) . '"';
    }
}
