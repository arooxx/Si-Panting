<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\Guardian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\HanyaSqliteMemori;
use Tests\TestCase;

class CatatanUbahHapusTest extends TestCase
{
    use RefreshDatabase, HanyaSqliteMemori;

    protected function setUp(): void
    {
        $this->pastikanDatabaseUji();
        parent::setUp();
    }

    /** @return array{0: User, 1: Child} */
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

    private function tulis(User $bidan, Child $anak, string $isi = 'Isi awal catatan'): int
    {
        $this->actingAs($bidan)->post("/balita/{$anak->id}/catatan", [
            'jenis' => 'catatan', 'isi' => $isi, 'terlihat_ibu' => '1',
        ]);

        return (int) DB::table('follow_up_notes')->orderByDesc('id')->value('id');
    }

    public function test_penulis_dapat_mengubah_catatan(): void
    {
        $bidan = User::factory()->bidan()->create();
        [$ibu, $anak] = $this->keluarga();
        $id = $this->tulis($bidan, $anak);

        $this->actingAs($bidan)->get("/balita/{$anak->id}/catatan/{$id}/ubah")->assertOk()->assertSee('Isi awal catatan');

        $this->actingAs($bidan)->put("/balita/{$anak->id}/catatan/{$id}", [
            'jenis' => 'edukasi', 'isi' => 'Isi sudah diperbaiki', 'terlihat_ibu' => '1',
        ])->assertRedirect(route('balita.show', $anak));

        $this->assertDatabaseHas('follow_up_notes', ['id' => $id, 'jenis' => 'edukasi', 'isi' => 'Isi sudah diperbaiki']);
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'ubah_catatan', 'entitas_id' => $id, 'user_id' => $bidan->id]);
        $this->actingAs($ibu)->get('/ibu')->assertSee('Isi sudah diperbaiki')->assertDontSee('Isi awal catatan');
    }

    public function test_perubahan_ditandai_diedit_tetapi_menyembunyikan_tidak(): void
    {
        $bidan = User::factory()->bidan()->create();
        [, $anak] = $this->keluarga();
        $id = $this->tulis($bidan, $anak);

        // Menyembunyikan lalu menampilkan kembali tidak dihitung sebagai edit.
        $this->actingAs($bidan)->post("/balita/{$anak->id}/catatan/{$id}/sembunyi");
        $this->actingAs($bidan)->post("/balita/{$anak->id}/catatan/{$id}/sembunyi");
        $this->actingAs($bidan)->get("/balita/{$anak->id}")->assertDontSee('diedit');

        // Edit sungguhan ditandai. Waktu diundur supaya selisihnya terlihat pada ketelitian detik.
        DB::table('follow_up_notes')->where('id', $id)->update(['created_at' => now()->subDay()]);
        $this->actingAs($bidan)->put("/balita/{$anak->id}/catatan/{$id}", ['jenis' => 'catatan', 'isi' => 'Sudah diubah', 'terlihat_ibu' => '1']);
        $this->actingAs($bidan)->get("/balita/{$anak->id}")->assertSee('diedit');
    }

    public function test_validasi_saat_mengubah(): void
    {
        $bidan = User::factory()->bidan()->create();
        [, $anak] = $this->keluarga();
        $id = $this->tulis($bidan, $anak);

        $this->actingAs($bidan)->put("/balita/{$anak->id}/catatan/{$id}", ['jenis' => 'catatan', 'isi' => ''])->assertSessionHasErrors('isi');
        $this->actingAs($bidan)->put("/balita/{$anak->id}/catatan/{$id}", ['jenis' => 'lain', 'isi' => 'Isi cukup'])->assertSessionHasErrors('jenis');
        $this->assertDatabaseHas('follow_up_notes', ['id' => $id, 'isi' => 'Isi awal catatan']);
    }

    public function test_tanpa_centang_catatan_menjadi_tidak_terlihat_ibu_setelah_diubah(): void
    {
        $bidan = User::factory()->bidan()->create();
        [$ibu, $anak] = $this->keluarga();
        $id = $this->tulis($bidan, $anak);

        $this->actingAs($bidan)->put("/balita/{$anak->id}/catatan/{$id}", ['jenis' => 'catatan', 'isi' => 'Hanya untuk internal']);

        $this->assertDatabaseHas('follow_up_notes', ['id' => $id, 'terlihat_ibu' => false]);
        $this->actingAs($ibu)->get('/ibu')->assertDontSee('Hanya untuk internal');
    }

    public function test_penghapusan_menyembunyikan_dari_semua_tetapi_barisnya_tetap_ada(): void
    {
        $bidan = User::factory()->bidan()->create();
        [$ibu, $anak] = $this->keluarga();
        $id = $this->tulis($bidan, $anak, 'Catatan yang akan dihapus');

        $this->actingAs($bidan)->delete("/balita/{$anak->id}/catatan/{$id}")->assertRedirect(route('balita.show', $anak));

        $this->assertNotNull(DB::table('follow_up_notes')->where('id', $id)->value('deleted_at'));
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'hapus_catatan', 'entitas_id' => $id, 'user_id' => $bidan->id]);

        $this->actingAs($ibu)->get('/ibu')->assertDontSee('Catatan yang akan dihapus');
        $this->actingAs($bidan)->get("/balita/{$anak->id}")->assertDontSee('Catatan yang akan dihapus');
        $this->actingAs(User::factory()->kader()->create())->get("/balita/{$anak->id}")->assertDontSee('Catatan yang akan dihapus');
    }

    public function test_catatan_terhapus_tidak_bisa_diubah_dihapus_atau_disembunyikan_lagi(): void
    {
        $bidan = User::factory()->bidan()->create();
        [, $anak] = $this->keluarga();
        $id = $this->tulis($bidan, $anak);
        $this->actingAs($bidan)->delete("/balita/{$anak->id}/catatan/{$id}");

        $this->actingAs($bidan)->get("/balita/{$anak->id}/catatan/{$id}/ubah")->assertNotFound();
        $this->actingAs($bidan)->put("/balita/{$anak->id}/catatan/{$id}", ['jenis' => 'catatan', 'isi' => 'Coba hidupkan'])->assertNotFound();
        $this->actingAs($bidan)->delete("/balita/{$anak->id}/catatan/{$id}")->assertNotFound();
        $this->actingAs($bidan)->post("/balita/{$anak->id}/catatan/{$id}/sembunyi")->assertNotFound();
    }

    public function test_bidan_lain_tidak_boleh_mengubah_atau_menghapus_catatan_orang_lain(): void
    {
        $penulis = User::factory()->bidan()->create();
        $lain = User::factory()->bidan()->create();
        [, $anak] = $this->keluarga();
        $id = $this->tulis($penulis, $anak);

        $this->actingAs($lain)->get("/balita/{$anak->id}/catatan/{$id}/ubah")->assertForbidden();
        $this->actingAs($lain)->put("/balita/{$anak->id}/catatan/{$id}", ['jenis' => 'catatan', 'isi' => 'Ditimpa orang lain'])->assertForbidden();
        $this->actingAs($lain)->delete("/balita/{$anak->id}/catatan/{$id}")->assertForbidden();
        $this->actingAs($lain)->post("/balita/{$anak->id}/catatan/{$id}/sembunyi")->assertForbidden();

        $this->assertDatabaseHas('follow_up_notes', ['id' => $id, 'isi' => 'Isi awal catatan', 'deleted_at' => null]);
    }

    public function test_kader_dan_ibu_tidak_boleh_mengubah_atau_menghapus(): void
    {
        $bidan = User::factory()->bidan()->create();
        [$ibu, $anak] = $this->keluarga();
        $id = $this->tulis($bidan, $anak);
        $kader = User::factory()->kader()->create();

        foreach ([$kader, $ibu] as $pengguna) {
            $this->actingAs($pengguna)->get("/balita/{$anak->id}/catatan/{$id}/ubah")->assertForbidden();
            $this->actingAs($pengguna)->put("/balita/{$anak->id}/catatan/{$id}", ['jenis' => 'catatan', 'isi' => 'Coba ubah'])->assertForbidden();
            $this->actingAs($pengguna)->delete("/balita/{$anak->id}/catatan/{$id}")->assertForbidden();
        }

        $this->assertDatabaseHas('follow_up_notes', ['id' => $id, 'isi' => 'Isi awal catatan', 'deleted_at' => null]);
    }

    public function test_catatan_tidak_bisa_dibuka_lewat_anak_yang_salah(): void
    {
        $bidan = User::factory()->bidan()->create();
        [, $anak] = $this->keluarga('Anak A');
        [, $lain] = $this->keluarga('Anak B');
        $id = $this->tulis($bidan, $anak);

        $this->actingAs($bidan)->get("/balita/{$lain->id}/catatan/{$id}/ubah")->assertNotFound();
        $this->actingAs($bidan)->delete("/balita/{$lain->id}/catatan/{$id}")->assertNotFound();
        $this->assertDatabaseHas('follow_up_notes', ['id' => $id, 'deleted_at' => null]);
    }

    public function test_tombol_ubah_dan_hapus_hanya_tampil_untuk_penulis(): void
    {
        $penulis = User::factory()->bidan()->create();
        $lain = User::factory()->bidan()->create();
        [, $anak] = $this->keluarga();
        $this->tulis($penulis, $anak);

        $this->actingAs($penulis)->get("/balita/{$anak->id}")->assertSee('Ubah')->assertSee('Hapus');
        $this->actingAs($lain)->get("/balita/{$anak->id}")->assertDontSee('onsubmit="return confirm(\'Hapus catatan ini?', false);
        $this->actingAs(User::factory()->kader()->create())->get("/balita/{$anak->id}")->assertDontSee('Sembunyikan dari ibu');
    }

    public function test_isi_hasil_ubah_di_escape(): void
    {
        $bidan = User::factory()->bidan()->create();
        [$ibu, $anak] = $this->keluarga();
        $id = $this->tulis($bidan, $anak);
        $this->actingAs($bidan)->put("/balita/{$anak->id}/catatan/{$id}", [
            'jenis' => 'catatan', 'isi' => '<script>alert(1)</script>', 'terlihat_ibu' => '1',
        ]);

        $this->actingAs($bidan)->get("/balita/{$anak->id}")->assertDontSee('<script>alert(1)</script>', false);
        $this->actingAs($ibu)->get('/ibu')->assertDontSee('<script>alert(1)</script>', false);
    }
}
