<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\Guardian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\HanyaSqliteMemori;
use Tests\TestCase;

class CatatanTest extends TestCase
{
    use RefreshDatabase, HanyaSqliteMemori;

    protected function setUp(): void
    {
        $this->pastikanDatabaseUji();
        parent::setUp();
    }

    /** @return array{0: User, 1: Child} ibu beserta anaknya */
    private function keluarga(string $namaAnak = 'Si Kecil'): array
    {
        $ibu = User::factory()->ibu()->create();
        $wali = Guardian::create(['user_id' => $ibu->id, 'nama' => 'Ibu Uji']);
        $anak = Child::create([
            'guardian_id' => $wali->id, 'nama' => $namaAnak, 'jenis_kelamin' => 'P',
            'tanggal_lahir' => now()->subMonths(8)->toDateString(),
            'tanggal_daftar' => now()->toDateString(), 'is_active' => true,
        ]);

        return [$ibu, $anak];
    }

    public function test_bidan_menambah_catatan_dan_edukasi(): void
    {
        $bidan = User::factory()->bidan()->create();
        [, $anak] = $this->keluarga();

        $this->actingAs($bidan)->post("/balita/{$anak->id}/catatan", [
            'jenis' => 'edukasi', 'isi' => 'Beri makanan pendamping ASI bergizi.', 'terlihat_ibu' => '1',
        ])->assertRedirect(route('balita.show', $anak));

        $this->assertDatabaseHas('follow_up_notes', [
            'child_id' => $anak->id, 'user_id' => $bidan->id, 'jenis' => 'edukasi', 'terlihat_ibu' => true,
        ]);
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'tambah_catatan', 'user_id' => $bidan->id]);
    }

    public function test_kader_dan_ibu_tidak_bisa_menulis_catatan(): void
    {
        [$ibu, $anak] = $this->keluarga();

        $this->actingAs(User::factory()->kader()->create())
            ->post("/balita/{$anak->id}/catatan", ['jenis' => 'catatan', 'isi' => 'Coba tulis'])->assertForbidden();
        $this->actingAs($ibu)
            ->post("/balita/{$anak->id}/catatan", ['jenis' => 'catatan', 'isi' => 'Coba tulis'])->assertForbidden();

        $this->assertSame(0, DB::table('follow_up_notes')->count());
    }

    public function test_validasi_catatan(): void
    {
        $bidan = User::factory()->bidan()->create();
        [, $anak] = $this->keluarga();

        $this->actingAs($bidan)->post("/balita/{$anak->id}/catatan", ['jenis' => 'catatan', 'isi' => ''])->assertSessionHasErrors('isi');
        $this->actingAs($bidan)->post("/balita/{$anak->id}/catatan", ['jenis' => 'lain', 'isi' => 'Isi yang cukup'])->assertSessionHasErrors('jenis');
        $this->actingAs($bidan)->post("/balita/{$anak->id}/catatan", ['jenis' => 'catatan', 'isi' => str_repeat('a', 1001)])->assertSessionHasErrors('isi');
        $this->assertSame(0, DB::table('follow_up_notes')->count());
    }

    public function test_tanpa_centang_catatan_tidak_terlihat_ibu(): void
    {
        $bidan = User::factory()->bidan()->create();
        [$ibu, $anak] = $this->keluarga();

        $this->actingAs($bidan)->post("/balita/{$anak->id}/catatan", ['jenis' => 'catatan', 'isi' => 'Hanya untuk internal']);

        $this->assertDatabaseHas('follow_up_notes', ['child_id' => $anak->id, 'terlihat_ibu' => false]);
        $this->actingAs($ibu)->get('/ibu')->assertOk()->assertDontSee('Hanya untuk internal');
    }

    public function test_ibu_melihat_catatan_yang_ditandai_terlihat(): void
    {
        $bidan = User::factory()->bidan()->create();
        [$ibu, $anak] = $this->keluarga();

        $this->actingAs($bidan)->post("/balita/{$anak->id}/catatan", [
            'jenis' => 'catatan', 'isi' => 'Mohon datang ke Posyandu bulan depan.', 'terlihat_ibu' => '1',
        ]);

        $this->actingAs($ibu)->get('/ibu')->assertOk()
            ->assertSee('Pesan dari bidan')->assertSee('Mohon datang ke Posyandu bulan depan.');
    }

    public function test_ibu_tidak_melihat_catatan_anak_orang_lain(): void
    {
        $bidan = User::factory()->bidan()->create();
        [$ibuA, $anakA] = $this->keluarga('Anak A');
        [, $anakB] = $this->keluarga('Anak B');

        $this->actingAs($bidan)->post("/balita/{$anakB->id}/catatan", [
            'jenis' => 'catatan', 'isi' => 'Rahasia keluarga B', 'terlihat_ibu' => '1',
        ]);

        $this->actingAs($ibuA)->get('/ibu')->assertOk()->assertDontSee('Rahasia keluarga B');
    }

    public function test_bidan_bisa_menyembunyikan_dan_menampilkan_kembali(): void
    {
        $bidan = User::factory()->bidan()->create();
        [$ibu, $anak] = $this->keluarga();
        $this->actingAs($bidan)->post("/balita/{$anak->id}/catatan", ['jenis' => 'catatan', 'isi' => 'Catatan sementara', 'terlihat_ibu' => '1']);
        $id = DB::table('follow_up_notes')->value('id');

        $this->actingAs($bidan)->post("/balita/{$anak->id}/catatan/{$id}/sembunyi")->assertRedirect();
        $this->assertDatabaseHas('follow_up_notes', ['id' => $id, 'terlihat_ibu' => false]);
        $this->actingAs($ibu)->get('/ibu')->assertDontSee('Catatan sementara');

        $this->actingAs($bidan)->post("/balita/{$anak->id}/catatan/{$id}/sembunyi");
        $this->assertDatabaseHas('follow_up_notes', ['id' => $id, 'terlihat_ibu' => true]);
        $this->actingAs($ibu)->get('/ibu')->assertSee('Catatan sementara');
    }

    public function test_hanya_bidan_yang_boleh_menyembunyikan_dan_hanya_untuk_anak_yang_cocok(): void
    {
        $bidan = User::factory()->bidan()->create();
        [$ibu, $anak] = $this->keluarga('Anak A');
        [, $lain] = $this->keluarga('Anak B');
        $this->actingAs($bidan)->post("/balita/{$anak->id}/catatan", ['jenis' => 'catatan', 'isi' => 'Catatan A', 'terlihat_ibu' => '1']);
        $id = DB::table('follow_up_notes')->value('id');

        $this->actingAs(User::factory()->kader()->create())->post("/balita/{$anak->id}/catatan/{$id}/sembunyi")->assertForbidden();
        $this->actingAs($ibu)->post("/balita/{$anak->id}/catatan/{$id}/sembunyi")->assertForbidden();
        $this->actingAs($bidan)->post("/balita/{$lain->id}/catatan/{$id}/sembunyi")->assertNotFound();
        $this->assertDatabaseHas('follow_up_notes', ['id' => $id, 'terlihat_ibu' => true]);
    }

    public function test_kader_melihat_catatan_tetapi_tanpa_formulir_menulis(): void
    {
        $bidan = User::factory()->bidan()->create();
        [, $anak] = $this->keluarga();
        $this->actingAs($bidan)->post("/balita/{$anak->id}/catatan", ['jenis' => 'catatan', 'isi' => 'Perlu dipantau', 'terlihat_ibu' => '1']);

        $this->actingAs(User::factory()->kader()->create())->get("/balita/{$anak->id}")
            ->assertOk()->assertSee('Perlu dipantau')->assertDontSee('Simpan catatan');
        $this->actingAs($bidan)->get("/balita/{$anak->id}")->assertOk()->assertSee('Simpan catatan');
    }

    public function test_isi_catatan_di_halaman_di_escape(): void
    {
        $bidan = User::factory()->bidan()->create();
        [$ibu, $anak] = $this->keluarga();
        $this->actingAs($bidan)->post("/balita/{$anak->id}/catatan", [
            'jenis' => 'catatan', 'isi' => '<script>alert(1)</script>', 'terlihat_ibu' => '1',
        ]);

        $this->actingAs($bidan)->get("/balita/{$anak->id}")->assertDontSee('<script>alert(1)</script>', false);
        $this->actingAs($ibu)->get('/ibu')->assertDontSee('<script>alert(1)</script>', false);
    }
}
