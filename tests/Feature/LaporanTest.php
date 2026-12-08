<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\Guardian;
use App\Models\User;
use App\Services\Anthropometry\ReferenceTable;
use App\Services\Laporan\LaporanBulanan;
use App\Support\Tanggal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\HanyaSqliteMemori;
use Tests\TestCase;

class LaporanTest extends TestCase
{
    use RefreshDatabase, HanyaSqliteMemori;

    protected function setUp(): void
    {
        $this->pastikanDatabaseUji();
        parent::setUp();
    }

    private function tglBulanIni(int $hariKe = 2): string
    {
        return now()->startOfMonth()->addDays($hariKe - 1)->toDateString();
    }

    private function tglBulanLalu(int $hariKe = 5): string
    {
        return now()->startOfMonth()->subMonthNoOverflow()->addDays($hariKe - 1)->toDateString();
    }

    private function anak(string $nama, array $ubah = [], string $wali = 'Ibu Uji', ?string $hp = '081234567890'): Child
    {
        $g = Guardian::create(['nama' => $wali, 'no_hp' => $hp]);

        return Child::create(array_merge([
            'guardian_id' => $g->id, 'nama' => $nama, 'jenis_kelamin' => 'L',
            'tanggal_lahir' => now()->subMonths(10)->toDateString(),
            'tanggal_daftar' => now()->subMonths(8)->toDateString(), 'is_active' => true,
        ], $ubah));
    }

    /** Pengukuran lengkap dengan hasil. $kategori: [BB_U, PB_U atau TB_U, BB_PB atau BB_TB] */
    private function ukur(Child $anak, string $tanggal, float $bb = 8.5, float $pb = 70.5, array $kategori = ['Berat badan normal', 'Normal', 'Gizi baik']): int
    {
        $kader = User::query()->where('role', 'kader')->first() ?? User::factory()->kader()->create();
        $id = DB::table('examinations')->insertGetId([
            'child_id' => $anak->id, 'tanggal_periksa' => $tanggal, 'umur_hari' => 300,
            'berat_badan_kg' => $bb, 'panjang_tinggi_cm' => $pb, 'cara_ukur' => 'berbaring',
            'dicatat_oleh' => $kader->id, 'created_at' => now(), 'updated_at' => now(),
        ]);

        foreach ([['BB_U', $kategori[0]], ['PB_U', $kategori[1]], ['BB_PB', $kategori[2]]] as [$ind, $kat]) {
            DB::table('examination_results')->insert([
                'examination_id' => $id, 'indikator' => $ind, 'zscore' => $kat === null ? null : -0.5, 'kategori' => $kat,
                'referensi_versi' => ReferenceTable::VERSI, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        return $id;
    }

    private function bangun(?int $tahun = null, ?int $bulan = null): array
    {
        return app(LaporanBulanan::class)->bangun($tahun ?? now()->year, $bulan ?? now()->month);
    }

    // ---------- akses ----------

    public function test_hanya_kader_dan_bidan_yang_boleh_membuka_laporan(): void
    {
        $this->get('/laporan')->assertRedirect(route('login'));
        $this->actingAs(User::factory()->kader()->create())->get('/laporan')->assertOk()->assertSee('Laporan Bulanan');
        $this->actingAs(User::factory()->bidan()->create())->get('/laporan')->assertOk();
        $this->actingAs(User::factory()->ibu()->create())->get('/laporan')->assertForbidden();
    }

    public function test_unduhan_tidak_bisa_dibuka_ibu_atau_tamu(): void
    {
        $this->get('/laporan/unduh/rekap')->assertRedirect(route('login'));
        $this->actingAs(User::factory()->ibu()->create())->get('/laporan/unduh/rekap')->assertForbidden();
    }

    public function test_jenis_unduhan_tidak_dikenal_ditolak(): void
    {
        $this->actingAs(User::factory()->kader()->create())->get('/laporan/unduh/semua')->assertNotFound();
    }

    // ---------- isi laporan ----------

    public function test_hanya_pengukuran_pada_bulan_yang_dipilih(): void
    {
        $a = $this->anak('Anak Bulan Ini');
        $b = $this->anak('Anak Bulan Lalu');
        $this->ukur($a, $this->tglBulanIni());
        $this->ukur($b, $this->tglBulanLalu());

        $ini = $this->bangun();
        $this->assertSame(1, $ini['diukur']);
        $this->assertSame('Anak Bulan Ini', $ini['baris'][0]->nama);

        $lalu = now()->startOfMonth()->subMonthNoOverflow();
        $sebelumnya = $this->bangun($lalu->year, $lalu->month);
        $this->assertSame(1, $sebelumnya['diukur']);
        $this->assertSame('Anak Bulan Lalu', $sebelumnya['baris'][0]->nama);
    }

    public function test_anak_dihitung_dari_pengukuran_terakhir_di_bulan_itu(): void
    {
        $a = $this->anak('Dua Kali Diukur');
        $this->ukur($a, $this->tglBulanIni(2), 8.0, 70.0);
        $this->ukur($a, $this->tglBulanIni(10), 8.9, 71.2);

        $lap = $this->bangun();

        $this->assertSame(1, $lap['diukur']);
        $this->assertEqualsWithDelta(8.9, (float) $lap['baris'][0]->berat, 0.001);
        $this->assertSame($this->tglBulanIni(10), $lap['baris'][0]->tanggal);
    }

    public function test_sasaran_dan_belum_diukur(): void
    {
        $diukur = $this->anak('Sudah Diukur');
        $this->anak('Belum Diukur Aktif');
        $this->anak('Nonaktif Tanpa Ukur', ['is_active' => false]);
        $nonaktifDiukur = $this->anak('Nonaktif Tapi Diukur', ['is_active' => false]);
        $this->anak('Daftar Bulan Depan', ['tanggal_daftar' => now()->addMonthNoOverflow()->startOfMonth()->addDay()->toDateString()]);
        $this->ukur($diukur, $this->tglBulanIni());
        $this->ukur($nonaktifDiukur, $this->tglBulanIni());

        $lap = $this->bangun();

        $this->assertSame(3, $lap['sasaran']);   // Sudah Diukur, Belum Diukur Aktif, Nonaktif Tapi Diukur
        $this->assertSame(2, $lap['diukur']);
        $this->assertSame(1, $lap['belum']);
        $this->assertSame('Belum Diukur Aktif', $lap['belum_diukur'][0]->nama);
    }

    public function test_perlu_tinjau_hanya_berisi_kategori_bermasalah(): void
    {
        $baik = $this->anak('Anak Baik');
        $pendek = $this->anak('Anak Pendek');
        $kurus = $this->anak('Anak Kurus');
        $this->ukur($baik, $this->tglBulanIni());
        $this->ukur($pendek, $this->tglBulanIni(), 8.0, 66.0, ['Berat badan normal', 'Pendek', 'Gizi baik']);
        $this->ukur($kurus, $this->tglBulanIni(), 6.0, 70.0, ['Berat badan kurang', 'Normal', 'Gizi kurang']);

        $lap = $this->bangun();

        $this->assertSame(['Anak Kurus', 'Anak Pendek'], $lap['perlu_tinjau']->pluck('nama')->all());
        $this->assertSame('Pendek', $lap['perlu_tinjau']->firstWhere('nama', 'Anak Pendek')->kategori_bermasalah);
        $this->assertSame('Berat badan kurang, Gizi kurang', $lap['perlu_tinjau']->firstWhere('nama', 'Anak Kurus')->kategori_bermasalah);
    }

    public function test_distribusi_kategori_dihitung_benar(): void
    {
        $this->ukur($this->anak('A'), $this->tglBulanIni());
        $this->ukur($this->anak('B'), $this->tglBulanIni());
        $this->ukur($this->anak('C'), $this->tglBulanIni(), 7, 66, ['Berat badan kurang', 'Pendek', 'Gizi kurang']);
        $this->ukur($this->anak('D'), $this->tglBulanIni(), 7, 66, ['Berat badan normal', null, null]);

        $d = $this->bangun()['distribusi'];
        $hitung = fn (string $kunci) => collect($d[$kunci]['isi'])->mapWithKeys(fn ($b) => [$b[0] => $b[1]])->all();

        $this->assertSame(3, $hitung('bbu')['Berat badan normal']);
        $this->assertSame(1, $hitung('bbu')['Berat badan kurang']);
        $this->assertSame(0, $hitung('bbu')['Berat badan sangat kurang']);
        $this->assertSame(2, $hitung('tbu')['Normal']);
        $this->assertSame(1, $hitung('tbu')['Pendek']);
        $this->assertSame(1, $hitung('tbu')['Tidak dapat dihitung']);
        $this->assertSame(2, $hitung('bbtb')['Gizi baik']);
        $this->assertSame(1, $hitung('bbtb')['Gizi kurang']);
    }

    public function test_halaman_menampilkan_ringkasan_dan_daftar(): void
    {
        $this->ukur($this->anak('Rafi Pratama', [], 'Siti Rahma', '08111'), $this->tglBulanIni(), 8.5, 70.5);
        $this->anak('Belum Datang', [], 'Rina Marlina', '08222');

        $this->actingAs(User::factory()->bidan()->create())->get('/laporan')->assertOk()
            ->assertSee(Tanggal::namaBulan(now()->month) . ' ' . now()->year)
            ->assertSee('Rafi Pratama')
            ->assertSee('8,5 kg')
            ->assertSee('Belum Datang')
            ->assertSee('Rina Marlina')
            ->assertSee('Unduh CSV');
    }

    public function test_tanpa_pengukuran_menampilkan_pesan_kosong_tanpa_tombol_unduh_rekap(): void
    {
        $this->actingAs(User::factory()->kader()->create())->get('/laporan')->assertOk()
            ->assertSee('Belum ada pengukuran pada bulan ini')
            ->assertDontSee('/laporan/unduh/rekap', false);
    }

    public function test_periode_tidak_masuk_akal_kembali_ke_bulan_ini(): void
    {
        $this->actingAs(User::factory()->kader()->create())->get('/laporan?bulan=13&tahun=1999')->assertOk()
            ->assertSee(Tanggal::namaBulan(now()->month) . ' ' . now()->year);
        $this->actingAs(User::factory()->kader()->create())->get('/laporan?bulan=abc&tahun=xyz')->assertOk();
    }

    public function test_nama_anak_di_halaman_laporan_di_escape(): void
    {
        $this->ukur($this->anak('<script>alert(1)</script>'), $this->tglBulanIni());

        $this->actingAs(User::factory()->kader()->create())->get('/laporan')->assertDontSee('<script>alert(1)</script>', false);
    }

    // ---------- CSV ----------

    public function test_csv_rekap_memuat_header_baris_dan_format_indonesia(): void
    {
        $this->ukur($this->anak('Rafi Pratama', [], 'Siti Rahma'), $this->tglBulanIni(), 8.5, 70.5);
        $kader = User::factory()->kader()->create();

        $r = $this->actingAs($kader)->get(sprintf('/laporan/unduh/rekap?bulan=%d&tahun=%d', now()->month, now()->year));

        $r->assertOk();
        $this->assertStringContainsString('text/csv', $r->headers->get('Content-Type'));
        $this->assertStringContainsString(sprintf('laporan-rekap-pengukuran-%04d-%02d.csv', now()->year, now()->month), $r->headers->get('Content-Disposition'));

        $isi = $r->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $isi);
        $this->assertStringContainsString('Nama anak;Jenis kelamin;Umur;Tanggal ukur;Berat (kg);', $isi);
        $this->assertStringContainsString('Rafi Pratama;L;', $isi);
        $this->assertStringContainsString(';8,5;70,5;berbaring;', $isi);                  // koma desimal
        $this->assertStringContainsString(Tanggal::hmt($this->tglBulanIni()), $isi);       // dd/mm/yyyy
        $this->assertStringContainsString(';Siti Rahma;Tidak', $isi);
    }

    public function test_csv_menandai_anak_yang_perlu_ditinjau(): void
    {
        $this->ukur($this->anak('Anak Pendek'), $this->tglBulanIni(), 8.0, 66.0, ['Berat badan normal', 'Pendek', 'Gizi baik']);

        $isi = $this->actingAs(User::factory()->bidan()->create())->get('/laporan/unduh/rekap')->streamedContent();

        $this->assertStringContainsString(';Ya', $isi);
    }

    public function test_csv_belum_diukur_dan_perlu_tinjau(): void
    {
        $this->anak('Belum Datang', [], 'Rina Marlina', '08222');
        $this->ukur($this->anak('Anak Kurus', [], 'Lia Susanti', '08333'), $this->tglBulanIni(), 6.0, 70.0, ['Berat badan kurang', 'Normal', 'Gizi kurang']);
        $kader = User::factory()->kader()->create();

        $belum = $this->actingAs($kader)->get('/laporan/unduh/belum')->streamedContent();
        $this->assertStringContainsString('Nama anak;Jenis kelamin;Umur;Ibu/wali;Nomor HP wali', $belum);
        $this->assertStringContainsString('Belum Datang', $belum);
        $this->assertStringContainsString('Rina Marlina;08222', $belum);
        $this->assertStringNotContainsString('Anak Kurus', $belum);

        $tinjau = $this->actingAs($kader)->get('/laporan/unduh/tinjau')->streamedContent();
        $this->assertStringContainsString('Anak Kurus', $tinjau);
        $this->assertStringContainsString('Berat badan kurang, Gizi kurang', $tinjau);
        $this->assertStringNotContainsString('Belum Datang', $tinjau);
    }

    public function test_csv_menetralkan_rumus_pada_nama(): void
    {
        $this->ukur($this->anak('=HYPERLINK("http://contoh.test")'), $this->tglBulanIni());

        $isi = $this->actingAs(User::factory()->kader()->create())->get('/laporan/unduh/rekap')->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $isi);
        $this->assertStringNotContainsString("\n=HYPERLINK", $isi);
        $this->assertStringNotContainsString(";=HYPERLINK", $isi);
        $this->assertStringNotContainsString('"=HYPERLINK', $isi);
    }

    public function test_unduhan_dicatat_di_audit_log(): void
    {
        $kader = User::factory()->kader()->create();

        $this->actingAs($kader)->get('/laporan/unduh/rekap?bulan=3&tahun=2026')->streamedContent();

        $this->assertDatabaseHas('audit_logs', [
            'aksi' => 'ekspor_laporan_rekap', 'user_id' => $kader->id, 'entitas' => 'laporan', 'entitas_id' => 202603,
        ]);
    }

    public function test_tautan_laporan_ada_di_beranda_kader_dan_bidan(): void
    {
        $this->actingAs(User::factory()->kader()->create())->get('/kader')->assertSee('Laporan bulanan');
        $this->actingAs(User::factory()->bidan()->create())->get('/bidan')->assertSee('Laporan bulanan');
    }
}
