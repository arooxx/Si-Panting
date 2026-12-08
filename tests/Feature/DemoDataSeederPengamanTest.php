<?php

namespace Tests\Feature;

use App\Models\Guardian;
use App\Models\User;
use App\Services\Anthropometry\ReferenceTable;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\HanyaSqliteMemori;
use Tests\TestCase;

/**
 * Tabel referensi di sini SINTETIS (L=1, M linear, S=0.1) hanya untuk menguji alur seeder.
 * Angkanya bukan data WHO dan tidak dipakai untuk menilai kebenaran Z-score.
 */
class DemoDataSeederPengamanTest extends TestCase
{
    use RefreshDatabase, HanyaSqliteMemori;

    protected function setUp(): void
    {
        $this->pastikanDatabaseUji();
        parent::setUp();
    }

    private function buatAkunDemo(): void
    {
        foreach (['bidan' => 'bidan.demo', 'kader' => 'kader1.demo', 'kader2' => 'kader2.demo'] as $peran => $username) {
            User::factory()->state(['username' => $username, 'role' => str_starts_with($peran, 'kader') ? 'kader' : 'bidan'])->create();
        }
        foreach (['ibu1.demo', 'ibu2.demo'] as $username) {
            $u = User::factory()->ibu()->create(['username' => $username]);
            Guardian::create(['user_id' => $u->id, 'nama' => $username]);
        }
    }

    private function isiReferensiSintetis(): void
    {
        $baris = [];
        foreach (['L', 'P'] as $jk) {
            for ($x = 0; $x <= 60; $x++) {
                $baris[] = ['BB_U', $jk, $x, 3.3 + 0.25 * $x];
                if ($x <= 24) { $baris[] = ['PB_U', $jk, $x, 50 + 1.3 * $x]; }
                if ($x >= 24) { $baris[] = ['TB_U', $jk, $x, 80 + 0.5 * ($x - 24)]; }
            }
            for ($cm = 45.0; $cm <= 110.0; $cm += 0.5) { $baris[] = ['BB_PB', $jk, $cm, 2 + 0.12 * ($cm - 45)]; }
            for ($cm = 65.0; $cm <= 120.0; $cm += 0.5) { $baris[] = ['BB_TB', $jk, $cm, 6 + 0.17 * ($cm - 65)]; }
        }

        foreach (array_chunk($baris, 100) as $bagian) {
            DB::table('reference_lms')->insert(array_map(fn ($b) => [
                'indikator' => $b[0], 'jenis_kelamin' => $b[1], 'x' => $b[2],
                'l' => 1, 'm' => $b[3], 's' => 0.1, 'versi' => ReferenceTable::VERSI,
            ], $bagian));
        }
    }

    private function jalankan()
    {
        return $this->artisan('db:seed', ['--class' => DemoDataSeeder::class]);
    }

    public function test_menolak_bila_akun_demo_belum_ada(): void
    {
        $this->isiReferensiSintetis();

        $this->jalankan()->expectsOutputToContain('DemoUserSeeder')->assertExitCode(0);
        $this->assertSame(0, DB::table('children')->count());
    }

    public function test_menolak_bila_tabel_referensi_kosong(): void
    {
        $this->buatAkunDemo();

        $this->jalankan()->expectsOutputToContain('ReferenceLmsSeeder')->assertExitCode(0);
        $this->assertSame(0, DB::table('children')->count());
    }

    public function test_menolak_bila_tabel_balita_sudah_berisi_data(): void
    {
        $this->buatAkunDemo();
        $this->isiReferensiSintetis();
        $wali = Guardian::create(['nama' => 'Wali Sungguhan']);
        DB::table('children')->insert([
            'guardian_id' => $wali->id, 'nama' => 'Data Asli', 'jenis_kelamin' => 'L',
            'tanggal_lahir' => now()->subMonths(5)->toDateString(), 'tanggal_daftar' => now()->toDateString(),
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->jalankan()->expectsOutputToContain('sudah berisi data')->assertExitCode(0);

        $this->assertSame(1, DB::table('children')->count()); // tidak tersentuh
        $this->assertSame(0, DB::table('examinations')->count());
    }

    public function test_alur_lengkap_membuat_data_yang_konsisten(): void
    {
        $this->buatAkunDemo();
        $this->isiReferensiSintetis();

        $this->jalankan()->assertExitCode(0);

        $profil = DemoDataSeeder::PROFIL;
        $this->assertSame(count($profil), DB::table('children')->count());
        $this->assertSame(array_sum(array_map(fn ($p) => count($p['zw']), $profil)), DB::table('examinations')->count());

        // Setiap pengukuran punya tiga hasil indikator yang tersimpan.
        foreach (DB::table('examinations')->pluck('id') as $id) {
            $this->assertSame(3, DB::table('examination_results')->where('examination_id', $id)->count());
        }

        // Anak ibu1.demo terhubung ke wali akunnya, tanpa membuat wali ganda untuknya.
        $waliIbu1 = Guardian::where('nama', 'ibu1.demo')->first();
        $this->assertSame(2, DB::table('children')->where('guardian_id', $waliIbu1->id)->count());

        // Pengukuran terakhir tidak pernah di masa depan, dan tidak ada pengukuran sebelum lahir.
        $this->assertSame(0, DB::table('examinations')->where('tanggal_periksa', '>', now()->toDateString())->count());
        $sebelumLahir = DB::table('examinations as e')->join('children as c', 'c.id', '=', 'e.child_id')
            ->whereColumn('e.tanggal_periksa', '<', 'c.tanggal_lahir')->count();
        $this->assertSame(0, $sebelumLahir);

        // Catatan bidan dan jadwal tersedia; satu catatan tidak terlihat oleh ibu.
        $this->assertSame(3, DB::table('follow_up_notes')->count());
        $this->assertSame(1, DB::table('follow_up_notes')->where('terlihat_ibu', false)->count());
        $this->assertSame(2, DB::table('schedules')->count());
        $this->assertSame(0, DB::table('schedules')->where('tanggal', '<=', now()->toDateString())->count());
    }

    public function test_sebagian_anak_diukur_bulan_ini_dan_sebagian_belum(): void
    {
        $this->buatAkunDemo();
        $this->isiReferensiSintetis();
        $this->jalankan();

        $awal = now()->startOfMonth()->toDateString();
        $belum = DB::table('children')->whereNotExists(function ($q) use ($awal) {
            $q->select(DB::raw(1))->from('examinations')
                ->whereColumn('examinations.child_id', 'children.id')
                ->where('examinations.tanggal_periksa', '>=', $awal);
        })->count();

        $this->assertSame(count(array_filter(DemoDataSeeder::PROFIL, fn ($p) => ! $p['bulan_ini'])), $belum);
    }

    public function test_menjalankan_dua_kali_tidak_menggandakan_data(): void
    {
        $this->buatAkunDemo();
        $this->isiReferensiSintetis();

        $this->jalankan();
        $jumlah = DB::table('children')->count();
        $this->jalankan()->expectsOutputToContain('sudah berisi data');

        $this->assertSame($jumlah, DB::table('children')->count());
    }

    public function test_tabel_referensi_tidak_lengkap_membatalkan_semuanya(): void
    {
        $this->buatAkunDemo();
        // Hanya BB_U yang ada: pengambilan panjang/tinggi gagal di tengah jalan.
        DB::table('reference_lms')->insert(array_map(fn ($x) => [
            'indikator' => 'BB_U', 'jenis_kelamin' => $x[0], 'x' => $x[1], 'l' => 1, 'm' => 3.3 + 0.25 * $x[1], 's' => 0.1, 'versi' => ReferenceTable::VERSI,
        ], array_merge(...array_map(fn ($jk) => array_map(fn ($x) => [$jk, $x], range(0, 60)), ['L', 'P']))));

        $this->jalankan()->expectsOutputToContain('belum lengkap')->assertExitCode(0);

        $this->assertSame(0, DB::table('children')->count());      // transaksi dibatalkan
        $this->assertSame(0, DB::table('examinations')->count());
        $this->assertSame(2, DB::table('guardians')->count());     // hanya wali ibu1 dan ibu2 dari DemoUserSeeder
    }
}
