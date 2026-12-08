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

class KoreksiTest extends TestCase
{
    use RefreshDatabase, HanyaSqliteMemori, IsiReferensiUji;

    protected function setUp(): void
    {
        $this->pastikanDatabaseUji();
        parent::setUp();
        $this->isiReferensiUji();
    }

    private function anak(): Child
    {
        $wali = Guardian::create(['nama' => 'Ibu Uji']);

        return Child::create([
            'guardian_id' => $wali->id, 'nama' => 'Anak Uji', 'jenis_kelamin' => 'L',
            'tanggal_lahir' => now()->subDays(76)->toDateString(),
            'tanggal_daftar' => now()->toDateString(), 'is_active' => true,
        ]);
    }

    private function catat(User $kader, Child $anak, array $isi = []): int
    {
        $this->actingAs($kader)->post("/balita/{$anak->id}/periksa", array_merge([
            'tanggal_periksa' => now()->toDateString(), 'berat_badan_kg' => '5,5',
            'panjang_tinggi_cm' => '58,0', 'cara_ukur' => 'berbaring',
        ], $isi));

        return (int) DB::table('examinations')->where('child_id', $anak->id)->orderByDesc('id')->value('id');
    }

    private function koreksi(User $user, Child $anak, int $id, array $isi = [])
    {
        return $this->actingAs($user)->put("/balita/{$anak->id}/periksa/{$id}", array_merge([
            'tanggal_periksa' => now()->toDateString(), 'berat_badan_kg' => '4,5',
            'panjang_tinggi_cm' => '58,0', 'cara_ukur' => 'berbaring',
            'alasan' => 'Salah membaca timbangan',
        ], $isi));
    }

    public function test_hanya_kader_yang_boleh_mengoreksi(): void
    {
        $kader = User::factory()->kader()->create();
        $anak = $this->anak();
        $id = $this->catat($kader, $anak);

        $this->actingAs($kader)->get("/balita/{$anak->id}/periksa/{$id}/koreksi")->assertOk();
        $this->actingAs(User::factory()->bidan()->create())->get("/balita/{$anak->id}/periksa/{$id}/koreksi")->assertForbidden();
        $this->actingAs(User::factory()->ibu()->create())->get("/balita/{$anak->id}/periksa/{$id}/koreksi")->assertForbidden();
        $this->koreksi(User::factory()->bidan()->create(), $anak, $id)->assertForbidden();
        $this->koreksi(User::factory()->ibu()->create(), $anak, $id)->assertForbidden();
    }

    public function test_koreksi_menghitung_ulang_hasil_dan_menyimpan_nilai_lama(): void
    {
        $kader = User::factory()->kader()->create();
        $anak = $this->anak();
        $id = $this->catat($kader, $anak);

        $this->koreksi($kader, $anak, $id)->assertRedirect(route('balita.periksa.show', [$anak, $id]));

        $this->assertEqualsWithDelta(4.5, (float) DB::table('examinations')->where('id', $id)->value('berat_badan_kg'), 0.001);

        $bb = DB::table('examination_results')->where('examination_id', $id)->where('indikator', 'BB_U')->first();
        $this->assertEqualsWithDelta(-2.28, (float) $bb->zscore, 0.02);
        $this->assertSame('Berat badan kurang', $bb->kategori);
        $this->assertSame(3, DB::table('examination_results')->where('examination_id', $id)->count()); // tidak dobel

        $rev = DB::table('examination_revisions')->where('examination_id', $id)->first();
        $this->assertNotNull($rev);
        $this->assertSame($kader->id, (int) $rev->diubah_oleh);
        $this->assertSame('Salah membaca timbangan', $rev->alasan);
        $this->assertEqualsWithDelta(5.5, (float) json_decode($rev->nilai_lama, true)['berat_badan_kg'], 0.001);
        $this->assertEqualsWithDelta(4.5, (float) json_decode($rev->nilai_baru, true)['berat_badan_kg'], 0.001);

        $this->assertDatabaseHas('audit_logs', ['aksi' => 'ubah_pemeriksaan', 'entitas_id' => $id]);
    }

    public function test_setiap_koreksi_menambah_satu_riwayat(): void
    {
        $kader = User::factory()->kader()->create();
        $anak = $this->anak();
        $id = $this->catat($kader, $anak);

        $this->koreksi($kader, $anak, $id, ['berat_badan_kg' => '5']);
        $this->koreksi($kader, $anak, $id, ['berat_badan_kg' => '6']);

        $this->assertSame(2, DB::table('examination_revisions')->where('examination_id', $id)->count());
    }

    public function test_alasan_wajib_dan_tidak_ada_perubahan_bila_gagal(): void
    {
        $kader = User::factory()->kader()->create();
        $anak = $this->anak();
        $id = $this->catat($kader, $anak);

        $this->koreksi($kader, $anak, $id, ['alasan' => ''])->assertSessionHasErrors('alasan');
        $this->koreksi($kader, $anak, $id, ['alasan' => 'abc'])->assertSessionHasErrors('alasan');
        $this->koreksi($kader, $anak, $id, ['berat_badan_kg' => '5500'])->assertSessionHasErrors('berat_badan_kg');

        $this->assertEqualsWithDelta(5.5, (float) DB::table('examinations')->where('id', $id)->value('berat_badan_kg'), 0.001);
        $this->assertSame(0, DB::table('examination_revisions')->count());
    }

    public function test_tanggal_tidak_boleh_bentrok_dengan_pengukuran_lain_tetapi_tanggal_sendiri_boleh(): void
    {
        $kader = User::factory()->kader()->create();
        $anak = $this->anak();
        $lama = $this->catat($kader, $anak, ['tanggal_periksa' => now()->subDays(10)->toDateString(), 'berat_badan_kg' => '5']);
        $baru = $this->catat($kader, $anak);

        $this->koreksi($kader, $anak, $baru, ['tanggal_periksa' => now()->subDays(10)->toDateString()])
            ->assertSessionHasErrors('tanggal_periksa');

        $this->koreksi($kader, $anak, $baru)->assertSessionHasNoErrors(); // tanggal sendiri tidak dianggap ganda
        $this->assertNotSame($lama, $baru);
    }

    public function test_pengukuran_tidak_bisa_dikoreksi_lewat_anak_yang_salah(): void
    {
        $kader = User::factory()->kader()->create();
        $a = $this->anak();
        $b = $this->anak();
        $id = $this->catat($kader, $a);

        $this->actingAs($kader)->get("/balita/{$b->id}/periksa/{$id}/koreksi")->assertNotFound();
        $this->koreksi($kader, $b, $id)->assertNotFound();
        $this->assertSame(0, DB::table('examination_revisions')->count());
    }

    public function test_riwayat_perubahan_tampil_untuk_kader_dan_bidan_tetapi_tidak_ibu(): void
    {
        $kader = User::factory()->kader()->create();
        $anak = $this->anak();
        $id = $this->catat($kader, $anak);
        $this->koreksi($kader, $anak, $id);

        $this->actingAs($kader)->get("/balita/{$anak->id}/periksa/{$id}")
            ->assertOk()->assertSee('Riwayat perubahan')->assertSee('Salah membaca timbangan')
            ->assertSee('Berat badan: 5,5 kg menjadi 4,5 kg');
        $this->actingAs(User::factory()->bidan()->create())->get("/balita/{$anak->id}/periksa/{$id}")
            ->assertOk()->assertSee('Salah membaca timbangan');
        $this->actingAs(User::factory()->ibu()->create())->get("/balita/{$anak->id}/periksa/{$id}")->assertForbidden();
    }

    public function test_riwayat_perubahan_tidak_muncul_bila_belum_pernah_dikoreksi(): void
    {
        $kader = User::factory()->kader()->create();
        $anak = $this->anak();
        $id = $this->catat($kader, $anak);

        $this->actingAs($kader)->get("/balita/{$anak->id}/periksa/{$id}")->assertOk()->assertDontSee('Riwayat perubahan');
    }
}
