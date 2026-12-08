<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\Guardian;
use App\Models\User;
use App\Services\Anthropometry\ReferenceTable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\HanyaSqliteMemori;
use Tests\TestCase;

/**
 * Tabel referensi hanya berisi BB_U laki-laki bulan 0 sampai 3 (nilai asli WHO dari
 * file yang sudah diimpor). Indikator lain sengaja kosong sehingga jalur
 * "di luar rentang tabel" ikut teruji. Nilai Z yang diharapkan dihitung terpisah
 * dengan rumus yang sama di Python.
 */
class PemeriksaanTest extends TestCase
{
    use RefreshDatabase, HanyaSqliteMemori;

    protected function setUp(): void
    {
        $this->pastikanDatabaseUji();
        parent::setUp();

        $baris = [
            [0, 0.3487, 3.3464, 0.14602],
            [1, 0.2297, 4.4709, 0.13395],
            [2, 0.197, 5.5675, 0.12385],
            [3, 0.1738, 6.3762, 0.11727],
        ];
        foreach ($baris as [$x, $l, $m, $s]) {
            DB::table('reference_lms')->insert([
                'indikator' => 'BB_U', 'jenis_kelamin' => 'L', 'x' => $x,
                'l' => $l, 'm' => $m, 's' => $s, 'versi' => ReferenceTable::VERSI,
            ]);
        }
    }

    /** Anak laki-laki berumur tepat 76 hari hari ini (sekitar 2,5 bulan). */
    private function anak(array $ubah = []): Child
    {
        $wali = Guardian::create(['nama' => 'Ibu Uji']);

        return Child::create(array_merge([
            'guardian_id' => $wali->id, 'nama' => 'Anak Uji', 'jenis_kelamin' => 'L',
            'tanggal_lahir' => now()->subDays(76)->toDateString(),
            'tanggal_daftar' => now()->toDateString(), 'is_active' => true,
        ], $ubah));
    }

    private function kirim(User $user, Child $anak, array $isi = [])
    {
        return $this->actingAs($user)->post("/balita/{$anak->id}/periksa", array_merge([
            'tanggal_periksa' => now()->toDateString(),
            'berat_badan_kg' => '5,5',
            'panjang_tinggi_cm' => '58,0',
            'cara_ukur' => 'berbaring',
        ], $isi));
    }

    public function test_hanya_kader_yang_boleh_mencatat(): void
    {
        $anak = $this->anak();

        $this->actingAs(User::factory()->kader()->create())->get("/balita/{$anak->id}/periksa")->assertOk();
        $this->actingAs(User::factory()->bidan()->create())->get("/balita/{$anak->id}/periksa")->assertForbidden();
        $this->actingAs(User::factory()->ibu()->create())->get("/balita/{$anak->id}/periksa")->assertForbidden();
        $this->actingAs(User::factory()->bidan()->create())->post("/balita/{$anak->id}/periksa", [])->assertForbidden();
    }

    public function test_simpan_menghitung_hasil_dan_mencatat_pengukuran(): void
    {
        $kader = User::factory()->kader()->create();
        $anak = $this->anak();

        $res = $this->kirim($kader, $anak);

        $id = DB::table('examinations')->where('child_id', $anak->id)->value('id');
        $this->assertNotNull($id);
        $res->assertRedirect(route('balita.periksa.show', [$anak, $id]));

        $this->assertDatabaseHas('examinations', [
            'id' => $id, 'umur_hari' => 76, 'cara_ukur' => 'berbaring', 'dicatat_oleh' => $kader->id,
        ]);
        $this->assertEqualsWithDelta(5.5, (float) DB::table('examinations')->where('id', $id)->value('berat_badan_kg'), 0.001);

        $bb = DB::table('examination_results')->where('examination_id', $id)->where('indikator', 'BB_U')->first();
        $this->assertEqualsWithDelta(-0.67, (float) $bb->zscore, 0.02);
        $this->assertSame('Berat badan normal', $bb->kategori);
        $this->assertSame(ReferenceTable::VERSI, $bb->referensi_versi);

        // Tabel PB_U dan BB_PB sengaja kosong: hasil dikosongkan, tidak ditebak.
        foreach (['PB_U', 'BB_PB'] as $ind) {
            $r = DB::table('examination_results')->where('examination_id', $id)->where('indikator', $ind)->first();
            $this->assertNotNull($r, $ind);
            $this->assertNull($r->zscore);
            $this->assertNull($r->kategori);
            $this->assertStringContainsString('Di luar rentang', $r->keterangan);
        }

        $this->assertDatabaseHas('audit_logs', ['aksi' => 'tambah_pemeriksaan', 'entitas_id' => $id]);
    }

    public function test_berat_rendah_dikategorikan_kurang(): void
    {
        $this->kirim(User::factory()->kader()->create(), $anak = $this->anak(), ['berat_badan_kg' => '4,5']);

        $bb = DB::table('examination_results')->where('indikator', 'BB_U')->first();
        $this->assertEqualsWithDelta(-2.28, (float) $bb->zscore, 0.02);
        $this->assertSame('Berat badan kurang', $bb->kategori);
    }

    public function test_koma_dan_titik_desimal_menghasilkan_nilai_sama(): void
    {
        $kader = User::factory()->kader()->create();
        $a = $this->anak(['nama' => 'Satu']);
        $b = $this->anak(['nama' => 'Dua']);

        $this->kirim($kader, $a, ['berat_badan_kg' => '5,5']);
        $this->kirim($kader, $b, ['berat_badan_kg' => '5.5']);

        $za = DB::table('examination_results as r')->join('examinations as e', 'e.id', '=', 'r.examination_id')
            ->where('e.child_id', $a->id)->where('r.indikator', 'BB_U')->value('r.zscore');
        $zb = DB::table('examination_results as r')->join('examinations as e', 'e.id', '=', 'r.examination_id')
            ->where('e.child_id', $b->id)->where('r.indikator', 'BB_U')->value('r.zscore');

        $this->assertEqualsWithDelta((float) $za, (float) $zb, 0.0001);
    }

    public function test_pengukuran_ganda_di_tanggal_sama_ditolak(): void
    {
        $kader = User::factory()->kader()->create();
        $anak = $this->anak();

        $this->kirim($kader, $anak);
        $this->kirim($kader, $anak, ['berat_badan_kg' => '6'])->assertSessionHasErrors('tanggal_periksa');

        $this->assertSame(1, DB::table('examinations')->where('child_id', $anak->id)->count());
    }

    public function test_pengukuran_lama_tidak_tertimpa_oleh_yang_baru(): void
    {
        $kader = User::factory()->kader()->create();
        $anak = $this->anak();

        $this->kirim($kader, $anak, ['tanggal_periksa' => now()->subDays(10)->toDateString(), 'berat_badan_kg' => '5']);
        $this->kirim($kader, $anak, ['berat_badan_kg' => '5,5']);

        $this->assertSame(2, DB::table('examinations')->where('child_id', $anak->id)->count());
    }

    public function test_satuan_salah_atau_di_luar_batas_ditolak(): void
    {
        $kader = User::factory()->kader()->create();
        $anak = $this->anak();

        $this->kirim($kader, $anak, ['berat_badan_kg' => '5500'])->assertSessionHasErrors('berat_badan_kg'); // gram
        $this->kirim($kader, $anak, ['berat_badan_kg' => '85'])->assertSessionHasErrors('berat_badan_kg');
        $this->kirim($kader, $anak, ['berat_badan_kg' => '0,5'])->assertSessionHasErrors('berat_badan_kg');
        $this->kirim($kader, $anak, ['panjang_tinggi_cm' => '5,8'])->assertSessionHasErrors('panjang_tinggi_cm');
        $this->kirim($kader, $anak, ['panjang_tinggi_cm' => '580'])->assertSessionHasErrors('panjang_tinggi_cm');

        $this->assertSame(0, DB::table('examinations')->count());
    }

    public function test_format_angka_tidak_valid_ditolak(): void
    {
        $kader = User::factory()->kader()->create();
        $anak = $this->anak();

        $this->kirim($kader, $anak, ['berat_badan_kg' => '5,555'])->assertSessionHasErrors('berat_badan_kg');
        $this->kirim($kader, $anak, ['berat_badan_kg' => '1e1'])->assertSessionHasErrors('berat_badan_kg');
        $this->kirim($kader, $anak, ['berat_badan_kg' => 'abc'])->assertSessionHasErrors('berat_badan_kg');
        $this->kirim($kader, $anak, ['panjang_tinggi_cm' => '58,55'])->assertSessionHasErrors('panjang_tinggi_cm');
        $this->kirim($kader, $anak, ['berat_badan_kg' => ''])->assertSessionHasErrors('berat_badan_kg');
    }

    public function test_tanggal_tidak_masuk_akal_ditolak(): void
    {
        $kader = User::factory()->kader()->create();
        $anak = $this->anak();

        $this->kirim($kader, $anak, ['tanggal_periksa' => now()->addDay()->toDateString()])->assertSessionHasErrors('tanggal_periksa');
        $this->kirim($kader, $anak, ['tanggal_periksa' => now()->subDays(100)->toDateString()])->assertSessionHasErrors('tanggal_periksa');
        $this->assertSame(0, DB::table('examinations')->count());
    }

    public function test_anak_lebih_dari_60_bulan_ditolak(): void
    {
        $kader = User::factory()->kader()->create();
        $anak = $this->anak(['tanggal_lahir' => now()->subMonths(70)->toDateString()]);

        $this->kirim($kader, $anak)->assertSessionHasErrors('tanggal_periksa');
        $this->assertSame(0, DB::table('examinations')->count());
    }

    public function test_anak_nonaktif_tidak_bisa_diukur(): void
    {
        $kader = User::factory()->kader()->create();
        $anak = $this->anak(['is_active' => false]);

        $this->actingAs($kader)->get("/balita/{$anak->id}/periksa")->assertRedirect(route('balita.show', $anak));
        $this->kirim($kader, $anak)->assertRedirect(route('balita.show', $anak))->assertSessionHas('galat');
        $this->assertSame(0, DB::table('examinations')->count());
    }

    public function test_cara_ukur_tidak_sesuai_umur_memberi_peringatan_tanpa_menolak(): void
    {
        $kader = User::factory()->kader()->create();
        $anak = $this->anak(); // sekitar 2,5 bulan, seharusnya berbaring

        $this->kirim($kader, $anak, ['cara_ukur' => 'berdiri'])->assertSessionHas('peringatan');
        $this->assertSame(1, DB::table('examinations')->count());
    }

    public function test_halaman_hasil_bisa_dibuka_kader_dan_bidan_tetapi_tidak_ibu(): void
    {
        $kader = User::factory()->kader()->create();
        $anak = $this->anak();
        $this->kirim($kader, $anak);
        $id = DB::table('examinations')->value('id');

        $this->actingAs($kader)->get("/balita/{$anak->id}/periksa/{$id}")->assertOk()->assertSee('Berat badan normal');
        $this->actingAs(User::factory()->bidan()->create())->get("/balita/{$anak->id}/periksa/{$id}")->assertOk();
        $this->actingAs(User::factory()->ibu()->create())->get("/balita/{$anak->id}/periksa/{$id}")->assertForbidden();
    }

    public function test_pengukuran_tidak_bisa_dibuka_lewat_anak_yang_salah(): void
    {
        $kader = User::factory()->kader()->create();
        $a = $this->anak(['nama' => 'Anak A']);
        $b = $this->anak(['nama' => 'Anak B']);
        $this->kirim($kader, $a);
        $id = DB::table('examinations')->where('child_id', $a->id)->value('id');

        $this->actingAs($kader)->get("/balita/{$b->id}/periksa/{$id}")->assertNotFound();
    }

    private function bikinHasilIbu(User $ibu, string $kategori, float $z): void
    {
        $wali = Guardian::create(['user_id' => $ibu->id, 'nama' => 'Ibu']);
        $anak = Child::create([
            'guardian_id' => $wali->id, 'nama' => 'Si Kecil', 'jenis_kelamin' => 'L',
            'tanggal_lahir' => now()->subMonths(6)->toDateString(), 'tanggal_daftar' => now()->toDateString(), 'is_active' => true,
        ]);
        $kader = User::factory()->kader()->create();
        $id = DB::table('examinations')->insertGetId([
            'child_id' => $anak->id, 'tanggal_periksa' => now()->toDateString(), 'umur_hari' => 180,
            'berat_badan_kg' => 7.9, 'panjang_tinggi_cm' => 67.6, 'cara_ukur' => 'berbaring',
            'dicatat_oleh' => $kader->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('examination_results')->insert([
            'examination_id' => $id, 'indikator' => 'PB_U', 'zscore' => $z, 'kategori' => $kategori,
            'referensi_versi' => ReferenceTable::VERSI, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_ibu_melihat_ringkasan_sederhana_tanpa_angka_zscore(): void
    {
        $ibu = User::factory()->ibu()->create();
        $this->bikinHasilIbu($ibu, 'Pendek', -2.37);

        $this->actingAs($ibu)->get('/ibu')->assertOk()
            ->assertSee('perlu diperhatikan')
            ->assertSee('konsultasikan')
            ->assertDontSee('2,37')
            ->assertDontSee('Z-score')
            ->assertDontSee('Pendek'); // tidak menyebut label kategori/diagnosis
    }

    public function test_ibu_dengan_hasil_normal_melihat_kalimat_normal(): void
    {
        $ibu = User::factory()->ibu()->create();
        $this->bikinHasilIbu($ibu, 'Normal', 0.1);

        $this->actingAs($ibu)->get('/ibu')->assertOk()->assertSee('batas normal');
    }

    public function test_bidan_melihat_anak_yang_perlu_ditinjau(): void
    {
        $ibu = User::factory()->ibu()->create();
        $this->bikinHasilIbu($ibu, 'Gizi kurang', -2.4);

        $this->actingAs(User::factory()->bidan()->create())->get('/bidan')->assertOk()->assertSee('Si Kecil')->assertSee('Gizi kurang');
    }
}
