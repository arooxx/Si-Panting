<?php

namespace Database\Seeders;

use App\Services\Anthropometry\GrowthAssessment;
use App\Services\Anthropometry\ReferenceTable;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Data DEMO: balita fiktif dengan riwayat pengukuran. Semua nama karangan.
 *
 * Berat dan panjang/tinggi dihitung dari tabel WHO di database berdasarkan target Z-score,
 * lalu dinilai oleh GrowthAssessment yang sama dengan yang dipakai aplikasi, jadi hasilnya
 * konsisten. Seeder menolak berjalan bila tabel balita sudah berisi data, supaya tidak pernah
 * tercampur dengan data sungguhan. Jalankan di database DEMO saja.
 */
class DemoDataSeeder extends Seeder
{
    private const HARI_PER_BULAN = 30.4375;

    /**
     * umur   = umur (bulan) pada pengukuran terakhir
     * zw/zh  = target Z-score berat menurut umur dan panjang/tinggi menurut umur, dari yang tertua ke terbaru
     * bulan_ini = pengukuran terakhir jatuh pada bulan berjalan atau bulan lalu
     */
    public const PROFIL = [
        ['nama' => 'Rafi Pratama',     'jk' => 'L', 'umur' => 8,  'wali' => 'ibu1',   'zw' => [-0.6, -0.5, -0.4, -0.3, -0.2], 'zh' => [0.2, 0.2, 0.1, 0.1, 0.1],     'bulan_ini' => true],
        ['nama' => 'Dika Pratama',     'jk' => 'L', 'umur' => 38, 'wali' => 'ibu1',   'zw' => [0.1, 0.2, 0.1],                'zh' => [0.3, 0.3, 0.2],               'bulan_ini' => true],
        ['nama' => 'Aisyah Putri',     'jk' => 'P', 'umur' => 14, 'wali' => 'ibu2',   'zw' => [-1.2, -1.4, -1.5, -1.6],       'zh' => [-2.0, -2.2, -2.3, -2.4],      'bulan_ini' => true],
        ['nama' => 'Bagas Nugraha',    'jk' => 'L', 'umur' => 26, 'wali' => 'yuni',   'zw' => [-1.8, -2.2, -2.5, -2.7],       'zh' => [-1.4, -1.5, -1.5, -1.6],      'bulan_ini' => true],
        ['nama' => 'Citra Lestari',    'jk' => 'P', 'umur' => 5,  'wali' => 'rina',   'zw' => [0.1, 0.0, 0.2, 0.1],           'zh' => [0.0, 0.1, 0.0, 0.1],          'bulan_ini' => true],
        ['nama' => 'Dimas Saputra',    'jk' => 'L', 'umur' => 33, 'wali' => 'dewi',   'zw' => [2.2, 2.4, 2.6],                'zh' => [0.3, 0.3, 0.4],               'bulan_ini' => false],
        ['nama' => 'Eka Putri',        'jk' => 'P', 'umur' => 19, 'wali' => 'lia',    'zw' => [-0.4, -0.7, -1.0, -1.1, -1.3], 'zh' => [-0.5, -0.6, -0.8, -0.9, -1.0], 'bulan_ini' => true],
        ['nama' => 'Farhan Maulana',   'jk' => 'L', 'umur' => 41, 'wali' => 'nur',    'zw' => [-0.3, -0.2, -0.4],             'zh' => [0.4, 0.4, 0.5],               'bulan_ini' => true],
        ['nama' => 'Gita Permata',     'jk' => 'P', 'umur' => 11, 'wali' => 'eka',    'zw' => [-2.4, -2.5, -2.7, -2.8],       'zh' => [-2.5, -2.6, -2.8, -3.1],      'bulan_ini' => true],
        ['nama' => 'Hana Safitri',     'jk' => 'P', 'umur' => 3,  'wali' => 'maya',   'zw' => [0.3, 0.2, 0.3],                'zh' => [0.1, 0.0, 0.1],               'bulan_ini' => false],
        ['nama' => 'Irfan Hakim',      'jk' => 'L', 'umur' => 47, 'wali' => 'sari',   'zw' => [0.8, 1.0, 1.2],                'zh' => [0.6, 0.7, 0.7],               'bulan_ini' => false],
        ['nama' => 'Jihan Azzahra',    'jk' => 'P', 'umur' => 22, 'wali' => 'rina',   'zw' => [-0.9, -1.0, -1.1, -1.2],       'zh' => [-1.0, -1.1, -1.1, -1.2],      'bulan_ini' => true],
        ['nama' => 'Kevin Ramadhan',   'jk' => 'L', 'umur' => 16, 'wali' => 'dewi',   'zw' => [0.5, 0.6, 0.4, 0.5],           'zh' => [0.3, 0.3, 0.4, 0.4],          'bulan_ini' => true],
        ['nama' => 'Laila Nurjanah',   'jk' => 'P', 'umur' => 28, 'wali' => 'lia',    'zw' => [0.0, -0.1, 0.1],               'zh' => [0.2, 0.2, 0.3],               'bulan_ini' => false],
    ];

    /** Wali tanpa akun. Wali ibu1 dan ibu2 sudah dibuat oleh DemoUserSeeder. */
    public const WALI_LAIN = [
        'yuni' => ['nama' => 'Yuni Kartika',   'alamat' => 'RT 01/RW 02'],
        'rina' => ['nama' => 'Rina Marlina',   'alamat' => 'RT 02/RW 02'],
        'dewi' => ['nama' => 'Dewi Anggraini', 'alamat' => 'RT 01/RW 03'],
        'lia'  => ['nama' => 'Lia Susanti',    'alamat' => 'RT 03/RW 02'],
        'nur'  => ['nama' => 'Nurhayati',      'alamat' => 'RT 02/RW 03'],
        'eka'  => ['nama' => 'Eka Wulandari',  'alamat' => 'RT 03/RW 03'],
        'maya' => ['nama' => 'Maya Sari',      'alamat' => 'RT 01/RW 01'],
        'sari' => ['nama' => 'Sari Rahayu',    'alamat' => 'RT 02/RW 01'],
    ];

    public function run(ReferenceTable $tabel, GrowthAssessment $penilai): void
    {
        $akun = DB::table('users')->whereIn('username', ['bidan.demo', 'kader1.demo', 'kader2.demo', 'ibu1.demo', 'ibu2.demo'])
            ->pluck('id', 'username');

        if ($akun->count() < 5) {
            $this->command->error('Akun demo belum lengkap. Jalankan DemoUserSeeder dulu.');
            return;
        }
        if (DB::table('reference_lms')->count() === 0) {
            $this->command->error('Tabel referensi WHO kosong. Jalankan ReferenceLmsSeeder dulu.');
            return;
        }
        if (DB::table('children')->exists()) {
            $this->command->error('Tabel balita sudah berisi data, seeder dihentikan agar tidak tercampur. Pakai database demo yang kosong.');
            return;
        }

        try {
            DB::transaction(fn () => $this->isi($tabel, $penilai, $akun));
        } catch (RuntimeException $e) {
            $this->command->error($e->getMessage());
            return;
        }

        $this->command->info(
            'Data demo siap: ' . DB::table('children')->count() . ' balita, '
            . DB::table('examinations')->count() . ' pengukuran, '
            . DB::table('follow_up_notes')->count() . ' catatan bidan, '
            . DB::table('schedules')->count() . ' jadwal.'
        );
    }

    /** @param \Illuminate\Support\Collection<string, int> $akun */
    private function isi(ReferenceTable $tabel, GrowthAssessment $penilai, $akun): void
    {
        $wali = [
            'ibu1' => DB::table('guardians')->where('user_id', $akun['ibu1.demo'])->value('id'),
            'ibu2' => DB::table('guardians')->where('user_id', $akun['ibu2.demo'])->value('id'),
        ];
        if (! $wali['ibu1'] || ! $wali['ibu2']) {
            throw new RuntimeException('Data wali untuk ibu1.demo dan ibu2.demo tidak ditemukan. Jalankan ulang DemoUserSeeder.');
        }

        foreach (self::WALI_LAIN as $kunci => $w) {
            $wali[$kunci] = DB::table('guardians')->insertGetId($w + ['created_at' => now(), 'updated_at' => now()]);
        }

        $hariIni = Carbon::today();
        $anakId = [];
        $kader = [$akun['kader1.demo'], $akun['kader2.demo']];

        foreach (self::PROFIL as $i => $p) {
            $n = count($p['zw']);

            // Tanggal pengukuran terakhir: bulan berjalan, atau bulan lalu.
            $akhir = $p['bulan_ini']
                ? $hariIni->copy()->subDays(min($hariIni->day - 1, 2 + ($i % 6)))
                : $hariIni->copy()->startOfMonth()->subDays(3 + ($i % 9));
            $lahir = $akhir->copy()->subDays((int) round($p['umur'] * self::HARI_PER_BULAN));

            $anakId[$p['nama']] = DB::table('children')->insertGetId([
                'guardian_id' => $wali[$p['wali']],
                'nama' => $p['nama'],
                'jenis_kelamin' => $p['jk'],
                'tanggal_lahir' => $lahir->toDateString(),
                'tanggal_daftar' => $lahir->copy()->addDays(10)->toDateString(),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            for ($k = 0; $k < $n; $k++) {
                $selisih = $k === $n - 1 ? 0 : (($i + $k) % 3);
                $tgl = $akhir->copy()->subDays(30 * ($n - 1 - $k) + $selisih);
                $hari = (int) round($lahir->diffInDays($tgl)); // Carbon 3 mengembalikan float
                $x = $hari / self::HARI_PER_BULAN;

                $berat = $this->ukur($tabel, 'BB_U', $p['jk'], $x, $p['zw'][$k]);
                $tinggi = $this->ukur($tabel, $x < 24 ? 'PB_U' : 'TB_U', $p['jk'], $x, $p['zh'][$k]);
                $cara = $x < 24 ? 'berbaring' : 'berdiri';

                $penilaian = $penilai->nilai($p['jk'], $lahir->toDateString(), $tgl->toDateString(), $berat, $tinggi, $cara);

                $id = DB::table('examinations')->insertGetId([
                    'child_id' => $anakId[$p['nama']],
                    'tanggal_periksa' => $tgl->toDateString(),
                    'umur_hari' => $penilaian['umur_hari'],
                    'berat_badan_kg' => $berat,
                    'panjang_tinggi_cm' => $tinggi,
                    'cara_ukur' => $cara,
                    'dicatat_oleh' => $kader[($i + $k) % 2],
                    'created_at' => $tgl->copy()->setTime(9, 30),
                    'updated_at' => $tgl->copy()->setTime(9, 30),
                ]);

                foreach ($penilaian['hasil'] as $h) {
                    DB::table('examination_results')->insert([
                        'examination_id' => $id,
                        'indikator' => $h['indikator'],
                        'zscore' => $h['zscore'],
                        'kategori' => $h['kategori'],
                        'referensi_versi' => $h['referensi_versi'],
                        'keterangan' => $h['keterangan'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }

        $this->catatan($anakId, $akun['bidan.demo']);
        $this->jadwal($akun['kader1.demo']);
    }

    /** Berat atau panjang/tinggi (dibulatkan 0,1) untuk target Z-score pada umur tertentu. */
    private function ukur(ReferenceTable $tabel, string $indikator, string $jk, float $x, float $z): float
    {
        $lms = $tabel->lms($indikator, $jk, $x);
        if ($lms === null) {
            throw new RuntimeException("Tabel referensi {$indikator} belum lengkap untuk umur " . round($x, 1) . ' bulan. Impor semua file WHO dulu.');
        }

        return round(self::nilaiDariZ($lms['l'], $lms['m'], $lms['s'], $z), 1);
    }

    /** Kebalikan rumus LMS: nilai pengukuran yang menghasilkan Z-score tertentu. */
    public static function nilaiDariZ(float $l, float $m, float $s, float $z): float
    {
        return $l == 0.0 ? $m * exp($s * $z) : $m * ((1 + $l * $s * $z) ** (1 / $l));
    }

    /** @param array<string, int> $anakId */
    private function catatan(array $anakId, int $bidanId): void
    {
        $isi = [
            ['Rafi Pratama', 'catatan', true, "Berat dan panjang badan Rafi bertambah dengan baik setiap bulan.\nLanjutkan pemberian makanan pendamping ASI yang bergizi seimbang."],
            ['Aisyah Putri', 'edukasi', true, "Tinggi badan Aisyah perlu dipantau lebih sering. Berikan makanan kaya protein setiap hari dan datang kembali ke Posyandu bulan depan.\nBila ada pertanyaan, silakan temui bidan."],
            ['Bagas Nugraha', 'catatan', false, 'Berat badan turun dua bulan berturut-turut. Rencanakan kunjungan rumah dan konsultasi gizi.'],
        ];

        foreach ($isi as [$nama, $jenis, $terlihat, $teks]) {
            DB::table('follow_up_notes')->insert([
                'child_id' => $anakId[$nama],
                'examination_id' => null,
                'user_id' => $bidanId,
                'jenis' => $jenis,
                'isi' => $teks,
                'terlihat_ibu' => $terlihat,
                'created_at' => now()->subDays(2),
                'updated_at' => now()->subDays(2),
            ]);
        }
    }

    private function jadwal(int $kaderId): void
    {
        if (DB::table('schedules')->exists()) {
            return;
        }

        foreach ([Carbon::now()->next(Carbon::SATURDAY), Carbon::now()->next(Carbon::SATURDAY)->addWeeks(4)] as $tanggal) {
            DB::table('schedules')->insert([
                'tanggal' => $tanggal->toDateString(),
                'jam_mulai' => '08:00:00',
                'jam_selesai' => '11:00:00',
                'lokasi' => 'Balai Dusun Bunikerta',
                'keterangan' => null,
                'dibuat_oleh' => $kaderId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
