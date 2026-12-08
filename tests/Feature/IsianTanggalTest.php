<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\Guardian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\HanyaSqliteMemori;
use Tests\Concerns\IsiReferensiUji;
use Tests\TestCase;

/** Semua kolom tanggal memakai format hari/bulan/tahun, bukan kolom tanggal bawaan browser. */
class IsianTanggalTest extends TestCase
{
    use RefreshDatabase, HanyaSqliteMemori, IsiReferensiUji;

    protected function setUp(): void
    {
        $this->pastikanDatabaseUji();
        parent::setUp();
        $this->isiReferensiUji();
    }

    private function anakBayi(): Child
    {
        $g = Guardian::create(['nama' => 'Ibu Uji']);

        return Child::create([
            'guardian_id' => $g->id, 'nama' => 'Bayi Uji', 'jenis_kelamin' => 'L',
            'tanggal_lahir' => now()->subDays(76)->toDateString(), 'tanggal_daftar' => now()->toDateString(), 'is_active' => true,
        ]);
    }

    public function test_formulir_memakai_isian_teks_bukan_kolom_tanggal_browser(): void
    {
        $kader = User::factory()->kader()->create();
        $anak = $this->anakBayi();

        foreach (['/balita/buat', "/balita/{$anak->id}/periksa", '/jadwal/buat'] as $url) {
            $this->actingAs($kader)->get($url)->assertOk()
                ->assertSee('placeholder="dd/mm/yyyy"', false)
                ->assertSee('data-tanggal', false)
                ->assertDontSee('type="date"', false);
        }
    }

    public function test_tanggal_bawaan_formulir_pengukuran_adalah_hari_ini_dalam_hari_bulan_tahun(): void
    {
        $kader = User::factory()->kader()->create();
        $anak = $this->anakBayi();

        $this->actingAs($kader)->get("/balita/{$anak->id}/periksa")->assertSee('value="' . now()->format('d/m/Y') . '"', false);
    }

    public function test_tambah_balita_dengan_tanggal_lahir_hari_bulan_tahun(): void
    {
        $kader = User::factory()->kader()->create();
        $lahir = now()->subMonths(6);

        $this->actingAs($kader)->post('/balita', [
            'nama' => 'Budi', 'jenis_kelamin' => 'L', 'tanggal_lahir' => $lahir->format('d/m/Y'), 'wali_nama' => 'Siti',
        ])->assertSessionHasNoErrors();

        $this->assertSame($lahir->toDateString(), Child::where('nama', 'Budi')->value('tanggal_lahir'));
    }

    public function test_tanggal_dengan_satu_angka_dan_pemisah_lain_diterima(): void
    {
        $kader = User::factory()->kader()->create();
        $lahir = now()->subMonths(6)->startOfMonth()->addDays(2); // tanggal 3, mis. 3/5/2026

        $this->actingAs($kader)->post('/balita', [
            'nama' => 'Cici', 'jenis_kelamin' => 'P', 'tanggal_lahir' => $lahir->day . '-' . $lahir->month . '-' . $lahir->year, 'wali_nama' => 'Siti',
        ])->assertSessionHasNoErrors();

        $this->assertSame($lahir->toDateString(), Child::where('nama', 'Cici')->value('tanggal_lahir'));
    }

    public function test_format_iso_lama_tetap_diterima(): void
    {
        $kader = User::factory()->kader()->create();

        $this->actingAs($kader)->post('/balita', [
            'nama' => 'Dedi', 'jenis_kelamin' => 'L', 'tanggal_lahir' => now()->subMonths(4)->toDateString(), 'wali_nama' => 'Siti',
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, Child::where('nama', 'Dedi')->count());
    }

    public function test_tanggal_yang_tidak_ada_atau_format_bulan_hari_ditolak_dengan_pesan_jelas(): void
    {
        $kader = User::factory()->kader()->create();
        $salah = ['31/02/' . now()->year, '12/25/' . now()->year, 'kemarin', '28/11/26'];

        foreach ($salah as $nilai) {
            $this->actingAs($kader)->post('/balita', [
                'nama' => 'Salah', 'jenis_kelamin' => 'L', 'tanggal_lahir' => $nilai, 'wali_nama' => 'Siti',
            ])->assertSessionHasErrors(['tanggal_lahir' => 'Tanggal tidak valid. Tulis dengan format hari/bulan/tahun, contoh 28/11/2026.']);
        }

        $this->assertSame(0, Child::where('nama', 'Salah')->count());
    }

    public function test_tanggal_kosong_ditolak_dengan_pesan_wajib(): void
    {
        $this->actingAs(User::factory()->kader()->create())->post('/balita', [
            'nama' => 'Kosong', 'jenis_kelamin' => 'L', 'tanggal_lahir' => '', 'wali_nama' => 'Siti',
        ])->assertSessionHasErrors(['tanggal_lahir' => 'Tanggal lahir wajib diisi.']);
    }

    public function test_isian_yang_salah_tetap_tampil_apa_adanya_setelah_ditolak(): void
    {
        $kader = User::factory()->kader()->create();
        $salah = '12/25/' . now()->year;

        $this->actingAs($kader)->from('/balita/buat')->followingRedirects()->post('/balita', [
            'nama' => 'Salah', 'jenis_kelamin' => 'L', 'tanggal_lahir' => $salah, 'wali_nama' => 'Siti',
        ])->assertSee('value="' . $salah . '"', false)->assertSee('hari/bulan/tahun');
    }

    public function test_pengukuran_dengan_tanggal_hari_bulan_tahun(): void
    {
        $kader = User::factory()->kader()->create();
        $anak = $this->anakBayi();

        $this->actingAs($kader)->post("/balita/{$anak->id}/periksa", [
            'tanggal_periksa' => now()->format('d/m/Y'), 'berat_badan_kg' => '5,5', 'panjang_tinggi_cm' => '58,0', 'cara_ukur' => 'berbaring',
        ])->assertSessionHasNoErrors();

        $this->assertSame(now()->toDateString(), DB::table('examinations')->where('child_id', $anak->id)->value('tanggal_periksa'));
    }

    public function test_pengukuran_menolak_tanggal_salah_dan_tanggal_depan(): void
    {
        $kader = User::factory()->kader()->create();
        $anak = $this->anakBayi();
        $dasar = ['berat_badan_kg' => '5,5', 'panjang_tinggi_cm' => '58,0', 'cara_ukur' => 'berbaring'];

        $this->actingAs($kader)->post("/balita/{$anak->id}/periksa", $dasar + ['tanggal_periksa' => '31/02/' . now()->year])->assertSessionHasErrors('tanggal_periksa');
        $this->actingAs($kader)->post("/balita/{$anak->id}/periksa", $dasar + ['tanggal_periksa' => now()->addDay()->format('d/m/Y')])->assertSessionHasErrors('tanggal_periksa');
        $this->assertSame(0, DB::table('examinations')->count());
    }

    public function test_formulir_koreksi_menampilkan_tanggal_hari_bulan_tahun(): void
    {
        $kader = User::factory()->kader()->create();
        $anak = $this->anakBayi();
        $this->actingAs($kader)->post("/balita/{$anak->id}/periksa", [
            'tanggal_periksa' => now()->format('d/m/Y'), 'berat_badan_kg' => '5,5', 'panjang_tinggi_cm' => '58,0', 'cara_ukur' => 'berbaring',
        ]);
        $id = DB::table('examinations')->value('id');

        $this->actingAs($kader)->get("/balita/{$anak->id}/periksa/{$id}/koreksi")->assertSee('value="' . now()->format('d/m/Y') . '"', false);
    }

    public function test_jadwal_dengan_tanggal_hari_bulan_tahun_dan_tampil_sama(): void
    {
        $kader = User::factory()->kader()->create();
        $depan = now()->addDays(9);

        $this->actingAs($kader)->post('/jadwal', [
            'tanggal' => $depan->format('d/m/Y'), 'jam_mulai' => '08:00', 'jam_selesai' => '11:00', 'lokasi' => 'Balai Uji',
        ])->assertSessionHasNoErrors();

        $this->assertSame($depan->toDateString(), DB::table('schedules')->value('tanggal'));
        $this->actingAs($kader)->get('/jadwal')->assertSee($depan->format('d/m/Y'));
    }

    public function test_jadwal_menolak_tanggal_salah(): void
    {
        $this->actingAs(User::factory()->kader()->create())->post('/jadwal', [
            'tanggal' => '12/25/' . now()->year, 'jam_mulai' => '08:00', 'lokasi' => 'Balai Uji',
        ])->assertSessionHasErrors(['tanggal' => 'Tanggal tidak valid. Tulis dengan format hari/bulan/tahun, contoh 28/11/2026.']);
    }

    public function test_mengubah_jadwal_lama_tanpa_mengubah_tanggal_tetap_diterima(): void
    {
        $kader = User::factory()->kader()->create();
        $lampau = now()->subDays(20);
        $id = DB::table('schedules')->insertGetId([
            'tanggal' => $lampau->toDateString(), 'jam_mulai' => '08:00:00', 'lokasi' => 'Balai Uji',
            'dibuat_oleh' => $kader->id, 'created_at' => now(), 'updated_at' => now(),
        ]);

        // Formulir menampilkan tanggal lama dalam dd/mm/yyyy; mengirimnya kembali harus dianggap "tidak berubah".
        $this->actingAs($kader)->put("/jadwal/{$id}", [
            'tanggal' => $lampau->format('d/m/Y'), 'jam_mulai' => '09:00', 'lokasi' => 'Balai Uji', 'keterangan' => 'Dibetulkan',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Dibetulkan', DB::table('schedules')->where('id', $id)->value('keterangan'));
    }
}
