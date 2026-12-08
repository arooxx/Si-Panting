<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\Guardian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\HanyaSqliteMemori;
use Tests\TestCase;

class BalitaTest extends TestCase
{
    use RefreshDatabase, HanyaSqliteMemori;

    protected function setUp(): void
    {
        $this->pastikanDatabaseUji();
        parent::setUp();
    }

    private function lahir(int $bulanLalu): string
    {
        return now()->subMonths($bulanLalu)->toDateString();
    }

    private function anak(array $ubah = []): Child
    {
        $wali = Guardian::create(['nama' => 'Ibu Uji']);

        return Child::create(array_merge([
            'guardian_id' => $wali->id, 'nama' => 'Anak Uji', 'jenis_kelamin' => 'L',
            'tanggal_lahir' => $this->lahir(6), 'tanggal_daftar' => now()->toDateString(), 'is_active' => true,
        ], $ubah));
    }

    public function test_kader_menambah_balita_dengan_wali_baru(): void
    {
        $kader = User::factory()->kader()->create();

        $res = $this->actingAs($kader)->post('/balita', [
            'nama' => 'Budi', 'jenis_kelamin' => 'L', 'tanggal_lahir' => $this->lahir(8),
            'wali_nama' => 'Siti', 'wali_hp' => '0812 3456 7890',
        ]);

        $anak = Child::where('nama', 'Budi')->first();
        $this->assertNotNull($anak);
        $res->assertRedirect(route('balita.show', $anak));
        $this->assertDatabaseHas('guardians', ['id' => $anak->guardian_id, 'nama' => 'Siti']);
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'tambah_balita', 'entitas_id' => $anak->id]);
    }

    public function test_balita_ditambah_ke_wali_yang_sudah_ada_tanpa_membuat_wali_baru(): void
    {
        $kader = User::factory()->kader()->create();
        $wali = Guardian::create(['nama' => 'Ibu Lama']);

        $this->actingAs($kader)->post('/balita', [
            'nama' => 'Adik', 'jenis_kelamin' => 'P', 'tanggal_lahir' => $this->lahir(3), 'wali_id' => $wali->id,
        ]);

        $this->assertSame(1, Guardian::count());
        $this->assertSame($wali->id, Child::where('nama', 'Adik')->value('guardian_id'));
    }

    public function test_data_ganda_pada_wali_yang_sama_ditolak(): void
    {
        $kader = User::factory()->kader()->create();
        $anak = $this->anak();

        $this->actingAs($kader)->post('/balita', [
            'nama' => 'anak uji', 'jenis_kelamin' => 'L', 'tanggal_lahir' => $anak->tanggal_lahir,
            'wali_id' => $anak->guardian_id,
        ])->assertSessionHasErrors('nama');

        $this->assertSame(1, Child::count());
    }

    public function test_anak_lebih_dari_60_bulan_ditolak(): void
    {
        $kader = User::factory()->kader()->create();

        $this->actingAs($kader)->post('/balita', [
            'nama' => 'Kakak', 'jenis_kelamin' => 'L', 'tanggal_lahir' => $this->lahir(70), 'wali_nama' => 'Ibu',
        ])->assertSessionHasErrors('tanggal_lahir');

        $this->assertSame(0, Child::count());
    }

    public function test_tanggal_lahir_di_masa_depan_ditolak(): void
    {
        $kader = User::factory()->kader()->create();

        $this->actingAs($kader)->post('/balita', [
            'nama' => 'Bayi', 'jenis_kelamin' => 'P', 'tanggal_lahir' => now()->addDay()->toDateString(), 'wali_nama' => 'Ibu',
        ])->assertSessionHasErrors('tanggal_lahir');
    }

    public function test_wali_wajib_dipilih_atau_diisi(): void
    {
        $kader = User::factory()->kader()->create();

        $this->actingAs($kader)->post('/balita', [
            'nama' => 'Tanpa Wali', 'jenis_kelamin' => 'P', 'tanggal_lahir' => $this->lahir(3),
        ])->assertSessionHasErrors('wali_nama');
    }

    public function test_bidan_boleh_melihat_tetapi_tidak_menambah_atau_mengubah(): void
    {
        $bidan = User::factory()->bidan()->create();
        $anak = $this->anak();

        $this->actingAs($bidan)->get('/balita')->assertOk()->assertSee('Anak Uji');
        $this->actingAs($bidan)->get("/balita/{$anak->id}")->assertOk();
        $this->actingAs($bidan)->get('/balita/buat')->assertForbidden();
        $this->actingAs($bidan)->post('/balita', [])->assertForbidden();
        $this->actingAs($bidan)->get("/balita/{$anak->id}/ubah")->assertForbidden();
        $this->actingAs($bidan)->put("/balita/{$anak->id}", ['nama' => 'X'])->assertForbidden();
    }

    public function test_ibu_tidak_boleh_membuka_data_balita(): void
    {
        $ibu = User::factory()->ibu()->create();
        $anak = $this->anak();

        $this->actingAs($ibu)->get('/balita')->assertForbidden();
        $this->actingAs($ibu)->get("/balita/{$anak->id}")->assertForbidden();
    }

    public function test_ibu_hanya_melihat_anaknya_sendiri(): void
    {
        $ibuA = User::factory()->ibu()->create();
        $ibuB = User::factory()->ibu()->create();
        $waliA = Guardian::create(['user_id' => $ibuA->id, 'nama' => 'Ibu A']);
        $waliB = Guardian::create(['user_id' => $ibuB->id, 'nama' => 'Ibu B']);
        $base = ['jenis_kelamin' => 'L', 'tanggal_lahir' => $this->lahir(5), 'tanggal_daftar' => now()->toDateString(), 'is_active' => true];
        Child::create($base + ['guardian_id' => $waliA->id, 'nama' => 'Anak Milik A']);
        Child::create($base + ['guardian_id' => $waliB->id, 'nama' => 'Anak Milik B']);

        $this->actingAs($ibuA)->get('/ibu')->assertOk()->assertSee('Anak Milik A')->assertDontSee('Anak Milik B');
    }

    public function test_pencarian_menurut_nama_anak_dan_nama_ibu(): void
    {
        $kader = User::factory()->kader()->create();
        $this->anak(['nama' => 'Rafi']);
        $lain = Guardian::create(['nama' => 'Ibu Dewi']);
        Child::create([
            'guardian_id' => $lain->id, 'nama' => 'Salsa', 'jenis_kelamin' => 'P',
            'tanggal_lahir' => $this->lahir(10), 'tanggal_daftar' => now()->toDateString(), 'is_active' => true,
        ]);

        $this->actingAs($kader)->get('/balita?cari=Rafi')->assertSee('Rafi')->assertDontSee('Salsa');
        $this->actingAs($kader)->get('/balita?cari=Dewi')->assertSee('Salsa')->assertDontSee('Rafi');
    }

    public function test_anak_nonaktif_disembunyikan_kecuali_dipilih_semua(): void
    {
        $kader = User::factory()->kader()->create();
        $this->anak(['nama' => 'Sudah Pindah', 'is_active' => false]);

        $this->actingAs($kader)->get('/balita')->assertDontSee('Sudah Pindah');
        $this->actingAs($kader)->get('/balita?status=semua')->assertSee('Sudah Pindah');
    }

    public function test_ubah_data_tanpa_pengukuran_boleh_mengubah_tanggal_lahir(): void
    {
        $kader = User::factory()->kader()->create();
        $anak = $this->anak();
        $baru = $this->lahir(9);

        $this->actingAs($kader)->put("/balita/{$anak->id}", [
            'nama' => 'Anak Uji', 'jenis_kelamin' => 'P', 'tanggal_lahir' => $baru,
            'wali_id' => $anak->guardian_id, 'is_active' => '1',
        ])->assertRedirect(route('balita.show', $anak));

        $anak->refresh();
        $this->assertSame($baru, $anak->tanggal_lahir);
        $this->assertSame('P', $anak->jenis_kelamin);
    }

    public function test_tanggal_lahir_dan_jenis_kelamin_terkunci_setelah_ada_pengukuran(): void
    {
        $kader = User::factory()->kader()->create();
        $anak = $this->anak();
        $asli = $anak->tanggal_lahir;

        DB::table('examinations')->insert([
            'child_id' => $anak->id, 'tanggal_periksa' => now()->toDateString(), 'umur_hari' => 180,
            'berat_badan_kg' => 7.9, 'panjang_tinggi_cm' => 67.6, 'cara_ukur' => 'berbaring',
            'dicatat_oleh' => $kader->id, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($kader)->put("/balita/{$anak->id}", [
            'nama' => 'Nama Baru', 'jenis_kelamin' => 'P', 'tanggal_lahir' => $this->lahir(20),
            'wali_id' => $anak->guardian_id, 'is_active' => '1',
        ])->assertRedirect();

        $anak->refresh();
        $this->assertSame('Nama Baru', $anak->nama);   // nama boleh diubah
        $this->assertSame($asli, $anak->tanggal_lahir); // tanggal lahir tidak berubah
        $this->assertSame('L', $anak->jenis_kelamin);   // jenis kelamin tidak berubah
    }

    public function test_menonaktifkan_balita_lewat_ubah_data(): void
    {
        $kader = User::factory()->kader()->create();
        $anak = $this->anak();

        $this->actingAs($kader)->put("/balita/{$anak->id}", [
            'nama' => 'Anak Uji', 'jenis_kelamin' => 'L', 'tanggal_lahir' => $anak->tanggal_lahir,
            'wali_id' => $anak->guardian_id, // is_active tidak dikirim = tidak dicentang
        ]);

        $this->assertFalse($anak->fresh()->is_active);
    }

    public function test_akun_ibu_dihubungkan_ke_wali_yang_sudah_ada(): void
    {
        $kader = User::factory()->kader()->create();
        $wali = Guardian::create(['nama' => 'Ibu Terdaftar']);

        $this->actingAs($kader)->post('/kader/akun', [
            'nama' => 'Ibu Terdaftar', 'username' => 'ibu.terdaftar', 'role' => 'ibu', 'wali_id' => $wali->id,
        ])->assertSessionHas('sandi');

        $user = User::where('username', 'ibu.terdaftar')->first();
        $this->assertSame($user->id, $wali->fresh()->user_id);
        $this->assertSame(1, Guardian::count()); // tidak membuat wali ganda
    }

    public function test_wali_yang_sudah_punya_akun_tidak_bisa_dihubungkan_lagi(): void
    {
        $kader = User::factory()->kader()->create();
        $pemilik = User::factory()->ibu()->create();
        $wali = Guardian::create(['user_id' => $pemilik->id, 'nama' => 'Ibu Bertuan']);

        $this->actingAs($kader)->post('/kader/akun', [
            'nama' => 'Orang Lain', 'username' => 'orang.lain', 'role' => 'ibu', 'wali_id' => $wali->id,
        ])->assertSessionHasErrors('wali_id');

        $this->assertSame($pemilik->id, $wali->fresh()->user_id);
    }
}
