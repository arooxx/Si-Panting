<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\Guardian;
use App\Models\User;
use App\Services\Anthropometry\ReferenceTable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\HanyaSqliteMemori;
use Tests\Concerns\IsiReferensiUji;
use Tests\TestCase;

class GrafikTest extends TestCase
{
    use RefreshDatabase, HanyaSqliteMemori, IsiReferensiUji;

    protected function setUp(): void
    {
        $this->pastikanDatabaseUji();
        parent::setUp();
        $this->isiReferensiUji();
    }

    /** @return array{0: User, 1: Child} ibu beserta anaknya (laki-laki, umur 76 hari) */
    private function keluarga(string $namaAnak = 'Si Kecil', bool $denganPengukuran = true): array
    {
        $ibu = User::factory()->ibu()->create();
        $wali = Guardian::create(['user_id' => $ibu->id, 'nama' => 'Ibu Uji']);
        $anak = Child::create([
            'guardian_id' => $wali->id, 'nama' => $namaAnak, 'jenis_kelamin' => 'L',
            'tanggal_lahir' => now()->subDays(76)->toDateString(),
            'tanggal_daftar' => now()->toDateString(), 'is_active' => true,
        ]);

        if ($denganPengukuran) {
            $kader = User::factory()->kader()->create();
            foreach ([[30, '4.6', '55.0', -2.1], [0, '5.5', '58.0', -0.67]] as [$hariLalu, $bb, $pb, $z]) {
                $id = DB::table('examinations')->insertGetId([
                    'child_id' => $anak->id, 'tanggal_periksa' => now()->subDays($hariLalu)->toDateString(),
                    'umur_hari' => 76 - $hariLalu, 'berat_badan_kg' => $bb, 'panjang_tinggi_cm' => $pb, 'cara_ukur' => 'berbaring',
                    'dicatat_oleh' => $kader->id, 'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('examination_results')->insert([
                    'examination_id' => $id, 'indikator' => 'BB_U', 'zscore' => $z,
                    'kategori' => $z < -2 ? 'Berat badan kurang' : 'Berat badan normal',
                    'referensi_versi' => ReferenceTable::VERSI, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }

        return [$ibu, $anak];
    }

    /** Ambil JSON dari <script id="data-grafik"> pada isi halaman. */
    private function dataGrafik($respons): array
    {
        preg_match('/<script type="application\/json" id="data-grafik">(.*?)<\/script>/s', $respons->getContent(), $m);
        $this->assertNotEmpty($m, 'Elemen data-grafik tidak ditemukan');

        return json_decode($m[1], true, 512, JSON_THROW_ON_ERROR);
    }

    public function test_kader_dan_bidan_melihat_grafik_lengkap(): void
    {
        [, $anak] = $this->keluarga();

        foreach ([User::factory()->kader()->create(), User::factory()->bidan()->create()] as $pengguna) {
            $this->actingAs($pengguna)->get("/balita/{$anak->id}/grafik")->assertOk()
                ->assertSee('Grafik Pertumbuhan')
                ->assertSee('Tabel tanggal pengukuran')
                ->assertSee('Z-score (BB/U)')
                ->assertSee('id="data-grafik"', false);
        }
    }

    public function test_data_grafik_memuat_kurva_dari_tabel_referensi_dan_titik_pengukuran(): void
    {
        [, $anak] = $this->keluarga();

        $d = $this->dataGrafik($this->actingAs(User::factory()->kader()->create())->get("/balita/{$anak->id}/grafik"));

        $this->assertTrue($d['rinci']);
        $this->assertCount(4, $d['kurva']['berat']['x']);
        $this->assertEqualsWithDelta(2.08, $d['kurva']['berat']['-3'][0], 0.02);
        $this->assertEqualsWithDelta(6.38, $d['kurva']['berat']['0'][3], 0.02);
        $this->assertSame([], $d['kurva']['tinggi']['x']); // tabel panjang/tinggi sengaja kosong di tes ini

        $this->assertCount(2, $d['titik']);
        $this->assertLessThan($d['titik'][1]['x'], $d['titik'][0]['x']);   // urut menurut umur
        $this->assertEqualsWithDelta(4.6, $d['titik'][0]['berat'], 0.001);
        $this->assertEqualsWithDelta(5.5, $d['titik'][1]['berat'], 0.001);
        $this->assertEqualsWithDelta(76 / 30.4375, $d['titik'][1]['x'], 0.01);
    }

    public function test_tabel_pengukuran_menampilkan_zscore_dan_kategori(): void
    {
        [, $anak] = $this->keluarga();

        $this->actingAs(User::factory()->bidan()->create())->get("/balita/{$anak->id}/grafik")
            ->assertSee('-0,67 (Berat badan normal)')
            ->assertSee('-2,1 (Berat badan kurang)');
    }

    public function test_ibu_melihat_versi_sederhana_untuk_anaknya_sendiri(): void
    {
        [$ibu, $anak] = $this->keluarga();

        $r = $this->actingAs($ibu)->get("/ibu/anak/{$anak->id}/grafik");

        $r->assertOk()->assertSee('Grafik Pertumbuhan')->assertSee('batas normal');
        $r->assertDontSee('Z-score')->assertDontSee('Perlu ditinjau')->assertDontSee('Berat badan normal')->assertDontSee('Berat badan kurang');
        $this->assertFalse($this->dataGrafik($r)['rinci']);
    }

    public function test_ibu_tidak_bisa_melihat_grafik_anak_orang_lain(): void
    {
        [$ibuA] = $this->keluarga('Anak A');
        [, $anakB] = $this->keluarga('Anak B');

        $this->actingAs($ibuA)->get("/ibu/anak/{$anakB->id}/grafik")->assertNotFound();
    }

    public function test_peran_yang_salah_ditolak(): void
    {
        [$ibu, $anak] = $this->keluarga();

        $this->actingAs($ibu)->get("/balita/{$anak->id}/grafik")->assertForbidden();
        $this->actingAs(User::factory()->kader()->create())->get("/ibu/anak/{$anak->id}/grafik")->assertForbidden();
        $this->actingAs(User::factory()->bidan()->create())->get("/ibu/anak/{$anak->id}/grafik")->assertForbidden();
    }

    public function test_tamu_dialihkan_ke_halaman_masuk(): void
    {
        [, $anak] = $this->keluarga();

        $this->get("/balita/{$anak->id}/grafik")->assertRedirect(route('login'));
        $this->get("/ibu/anak/{$anak->id}/grafik")->assertRedirect(route('login'));
    }

    public function test_anak_tanpa_pengukuran_menampilkan_pesan_bukan_error(): void
    {
        [$ibu, $anak] = $this->keluarga('Baru Daftar', false);

        $r = $this->actingAs(User::factory()->kader()->create())->get("/balita/{$anak->id}/grafik");
        $r->assertOk()->assertSee('Belum ada pengukuran');
        $this->assertSame([], $this->dataGrafik($r)['titik']);

        $this->actingAs($ibu)->get("/ibu/anak/{$anak->id}/grafik")->assertOk()->assertSee('Belum ada pengukuran');
    }

    public function test_tanpa_tabel_referensi_kurva_kosong_tetapi_halaman_tetap_terbuka(): void
    {
        [, $anak] = $this->keluarga();
        DB::table('reference_lms')->delete();

        $r = $this->actingAs(User::factory()->kader()->create())->get("/balita/{$anak->id}/grafik");

        $r->assertOk();
        $d = $this->dataGrafik($r);
        $this->assertSame([], $d['kurva']['berat']['x']);
        $this->assertCount(2, $d['titik']);
    }

    public function test_nama_anak_tidak_bisa_memecah_tag_skrip(): void
    {
        $nama = '</script><script>alert(1)</script>';
        [$ibu, $anak] = $this->keluarga($nama);

        $r = $this->actingAs($ibu)->get("/ibu/anak/{$anak->id}/grafik");

        $r->assertDontSee('</script><script>alert(1)', false);
        $this->assertSame($nama, $this->dataGrafik($r)['nama']); // tetap utuh setelah di-decode
    }

    public function test_anak_nonaktif_tetap_bisa_dilihat_grafiknya(): void
    {
        [$ibu, $anak] = $this->keluarga();
        $anak->update(['is_active' => false]);

        $this->actingAs($ibu)->get("/ibu/anak/{$anak->id}/grafik")->assertOk();
        $this->actingAs(User::factory()->bidan()->create())->get("/balita/{$anak->id}/grafik")->assertOk();
    }

    public function test_tautan_grafik_tampil_di_detail_balita_dan_beranda_ibu(): void
    {
        [$ibu, $anak] = $this->keluarga();

        $this->actingAs(User::factory()->kader()->create())->get("/balita/{$anak->id}")->assertSee('Lihat grafik');
        $this->actingAs($ibu)->get('/ibu')->assertSee('Lihat grafik pertumbuhan');
    }
}
