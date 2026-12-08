<?php

namespace App\Support;

class StatusGizi
{
    /**
     * Kategori yang membuat anak masuk daftar "perlu ditinjau bidan".
     * Mencakup kekurangan maupun kelebihan gizi, tidak hanya pendek/stunting.
     * Ini penanda skrining, bukan diagnosis.
     */
    public const PERLU_TINJAU = [
        'Sangat pendek',
        'Pendek',
        'Gizi buruk',
        'Gizi kurang',
        'Berat badan sangat kurang',
        'Berat badan kurang',
        'Gizi lebih',
        'Obesitas',
    ];

    /** Kategori yang dianggap berada dalam batas normal. */
    public const NORMAL = ['Berat badan normal', 'Normal', 'Gizi baik'];

    public const LABEL_INDIKATOR = [
        'BB_U' => 'Berat badan menurut umur',
        'PB_U' => 'Panjang badan menurut umur',
        'TB_U' => 'Tinggi badan menurut umur',
        'BB_PB' => 'Berat badan menurut panjang badan',
        'BB_TB' => 'Berat badan menurut tinggi badan',
    ];

    /**
     * Ringkasan bahasa sederhana untuk ibu. Tidak menampilkan angka Z-score dan
     * tidak menyebut diagnosis.
     *
     * @param iterable<object{zscore: mixed, kategori: ?string}> $hasil
     * @return array{0: string, 1: string} [kunci, kalimat]
     */
    public static function ringkasanIbu(iterable $hasil): array
    {
        $kategori = [];
        $adaKosong = false;

        foreach ($hasil as $h) {
            if ($h->zscore === null || $h->kategori === null) {
                $adaKosong = true;
                continue;
            }
            $kategori[] = $h->kategori;
        }

        if (array_intersect($kategori, self::PERLU_TINJAU)) {
            return ['perhatian', 'Pengukuran terakhir perlu diperhatikan. Silakan konsultasikan hasilnya dengan bidan.'];
        }

        if (array_diff($kategori, self::NORMAL)) {
            return ['pantau', 'Ada hasil yang perlu dipantau. Tanyakan kepada kader atau bidan saat Posyandu.'];
        }

        if ($adaKosong) {
            return ['sebagian', 'Sebagian hasil belum dapat dihitung. Tanyakan kepada kader.'];
        }

        if ($kategori === []) {
            return ['kosong', 'Belum ada hasil pengukuran.'];
        }

        return ['normal', 'Hasil pengukuran terakhir berada dalam batas normal.'];
    }
}
