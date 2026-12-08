<?php

namespace App\Support;

class RiwayatPerubahan
{
    /**
     * Ringkasan perubahan antara dua versi pengukuran, dalam kalimat biasa.
     *
     * @param array<string, mixed> $lama
     * @param array<string, mixed> $baru
     * @return list<string>
     */
    public static function ringkas(array $lama, array $baru): array
    {
        $baris = [];

        $angka = [
            'berat_badan_kg' => ['Berat badan', 'kg', 2],
            'panjang_tinggi_cm' => ['Panjang/tinggi badan', 'cm', 1],
            'lingkar_kepala_cm' => ['Lingkar kepala', 'cm', 1],
        ];

        foreach ($angka as $kunci => [$label, $satuan, $maks]) {
            $a = $lama[$kunci] ?? null;
            $b = $baru[$kunci] ?? null;

            $beda = (($a === null) !== ($b === null))
                || ($a !== null && abs((float) $a - (float) $b) > 0.0001);

            if ($beda) {
                $baris[] = $label . ': '
                    . ($a === null ? 'kosong' : Angka::format($a, $maks) . ' ' . $satuan)
                    . ' menjadi '
                    . ($b === null ? 'kosong' : Angka::format($b, $maks) . ' ' . $satuan);
            }
        }

        if (($lama['tanggal_periksa'] ?? null) !== ($baru['tanggal_periksa'] ?? null)) {
            $baris[] = 'Tanggal pengukuran: ' . Tanggal::hmt($lama['tanggal_periksa'] ?? null) . ' menjadi ' . Tanggal::hmt($baru['tanggal_periksa'] ?? null);
        }

        if (($lama['cara_ukur'] ?? null) !== ($baru['cara_ukur'] ?? null)) {
            $baris[] = 'Cara ukur: ' . ($lama['cara_ukur'] ?? '-') . ' menjadi ' . ($baru['cara_ukur'] ?? '-');
        }

        if (($lama['catatan'] ?? null) !== ($baru['catatan'] ?? null)) {
            $baris[] = 'Catatan diubah';
        }

        $kategoriLama = self::kategoriPerIndikator($lama['hasil'] ?? []);
        $kategoriBaru = self::kategoriPerIndikator($baru['hasil'] ?? []);

        foreach ($kategoriBaru as $indikator => $kategori) {
            $sebelumnya = $kategoriLama[$indikator] ?? null;
            if ($sebelumnya !== $kategori) {
                $nama = StatusGizi::LABEL_INDIKATOR[$indikator] ?? $indikator;
                $baris[] = $nama . ': ' . ($sebelumnya ?? 'tidak dapat dihitung') . ' menjadi ' . ($kategori ?? 'tidak dapat dihitung');
            }
        }

        return $baris;
    }

    /** @param list<array<string, mixed>> $hasil */
    private static function kategoriPerIndikator(array $hasil): array
    {
        $peta = [];
        foreach ($hasil as $h) {
            $peta[$h['indikator']] = $h['kategori'] ?? null;
        }

        return $peta;
    }
}
