<?php

namespace Tests\Feature;

use App\Models\Guardian;
use App\Models\User;
use App\Support\Tanggal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\HanyaSqliteMemori;
use Tests\TestCase;

class JadwalTest extends TestCase
{
    use RefreshDatabase, HanyaSqliteMemori;

    protected function setUp(): void
    {
        $this->pastikanDatabaseUji();
        parent::setUp();
    }

    private function hariDepan(int $n): string
    {
        return now()->addDays($n)->toDateString();
    }

    private function jadwal(array $ubah = []): int
    {
        $kader = User::query()->where('role', 'kader')->first() ?? User::factory()->kader()->create();

        return DB::table('schedules')->insertGetId(array_merge([
            'tanggal' => $this->hariDepan(7), 'jam_mulai' => '08:00:00', 'jam_selesai' => '11:00:00',
            'lokasi' => 'Balai Dusun Bunikerta', 'keterangan' => null, 'dibuat_oleh' => $kader->id,
            'created_at' => now(), 'updated_at' => now(),
        ], $ubah));
    }

    private function isiForm(array $ubah = []): array
    {
        return array_merge([
            'tanggal' => $this->hariDepan(10), 'jam_mulai' => '08:00', 'jam_selesai' => '11:00',
            'lokasi' => 'Balai Dusun Bunikerta', 'keterangan' => 'Imunisasi campak',
        ], $ubah);
    }

    public function test_semua_peran_melihat_jadwal_tetapi_tamu_dialihkan(): void
    {
        $this->jadwal();

        $this->get('/jadwal')->assertRedirect(route('login'));
        foreach ([User::factory()->kader()->create(), User::factory()->bidan()->create(), User::factory()->ibu()->create()] as $u) {
            $this->actingAs($u)->get('/jadwal')->assertOk()->assertSee('Jadwal Posyandu')->assertSee('Balai Dusun Bunikerta');
        }
    }

    public function test_ibu_dan_bidan_tidak_bisa_mengelola_jadwal(): void
    {
        $id = $this->jadwal();

        foreach ([User::factory()->ibu()->create(), User::factory()->bidan()->create()] as $u) {
            $this->actingAs($u)->get('/jadwal/buat')->assertForbidden();
            $this->actingAs($u)->post('/jadwal', $this->isiForm())->assertForbidden();
            $this->actingAs($u)->get("/jadwal/{$id}/ubah")->assertForbidden();
            $this->actingAs($u)->put("/jadwal/{$id}", $this->isiForm())->assertForbidden();
            $this->actingAs($u)->delete("/jadwal/{$id}")->assertForbidden();
        }

        $this->assertSame(1, DB::table('schedules')->count());
    }

    public function test_tombol_kelola_hanya_tampil_untuk_kader(): void
    {
        $this->jadwal();

        $this->actingAs(User::factory()->kader()->create())->get('/jadwal')->assertSee('Tambah jadwal')->assertSee('Hapus');
        $this->actingAs(User::factory()->ibu()->create())->get('/jadwal')->assertDontSee('Tambah jadwal')->assertDontSee('Hapus');
        $this->actingAs(User::factory()->bidan()->create())->get('/jadwal')->assertDontSee('Tambah jadwal')->assertDontSee('Hapus');
    }

    public function test_kader_membuat_jadwal(): void
    {
        $kader = User::factory()->kader()->create();

        $this->actingAs($kader)->post('/jadwal', $this->isiForm())->assertRedirect(route('jadwal.index'));

        $this->assertDatabaseHas('schedules', [
            'tanggal' => $this->hariDepan(10), 'jam_mulai' => '08:00:00', 'jam_selesai' => '11:00:00',
            'lokasi' => 'Balai Dusun Bunikerta', 'keterangan' => 'Imunisasi campak', 'dibuat_oleh' => $kader->id,
        ]);
        $id = DB::table('schedules')->value('id');
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'tambah_jadwal', 'entitas_id' => $id, 'user_id' => $kader->id]);
    }

    public function test_jam_selesai_boleh_kosong(): void
    {
        $this->actingAs(User::factory()->kader()->create())
            ->post('/jadwal', $this->isiForm(['jam_selesai' => '', 'keterangan' => '']))->assertRedirect(route('jadwal.index'));

        $this->assertDatabaseHas('schedules', ['jam_selesai' => null, 'keterangan' => null]);
    }

    public function test_validasi_membuat_jadwal(): void
    {
        $kader = User::factory()->kader()->create();

        $this->actingAs($kader)->post('/jadwal', $this->isiForm(['tanggal' => now()->subDay()->toDateString()]))->assertSessionHasErrors('tanggal');
        $this->actingAs($kader)->post('/jadwal', $this->isiForm(['tanggal' => '']))->assertSessionHasErrors('tanggal');
        $this->actingAs($kader)->post('/jadwal', $this->isiForm(['jam_mulai' => '']))->assertSessionHasErrors('jam_mulai');
        $this->actingAs($kader)->post('/jadwal', $this->isiForm(['jam_mulai' => '8 pagi']))->assertSessionHasErrors('jam_mulai');
        $this->actingAs($kader)->post('/jadwal', $this->isiForm(['jam_selesai' => '07:00']))->assertSessionHasErrors('jam_selesai');
        $this->actingAs($kader)->post('/jadwal', $this->isiForm(['jam_selesai' => '08:00']))->assertSessionHasErrors('jam_selesai');
        $this->actingAs($kader)->post('/jadwal', $this->isiForm(['lokasi' => '']))->assertSessionHasErrors('lokasi');
        $this->actingAs($kader)->post('/jadwal', $this->isiForm(['keterangan' => str_repeat('a', 201)]))->assertSessionHasErrors('keterangan');

        $this->assertSame(0, DB::table('schedules')->count());
    }

    public function test_jadwal_hari_ini_diterima(): void
    {
        $this->actingAs(User::factory()->kader()->create())
            ->post('/jadwal', $this->isiForm(['tanggal' => now()->toDateString()]))->assertSessionHasNoErrors();

        $this->assertSame(1, DB::table('schedules')->count());
    }

    public function test_jadwal_ganda_ditolak(): void
    {
        $kader = User::factory()->kader()->create();
        $this->actingAs($kader)->post('/jadwal', $this->isiForm());

        $this->actingAs($kader)->post('/jadwal', $this->isiForm())->assertSessionHasErrors('tanggal');
        $this->actingAs($kader)->post('/jadwal', $this->isiForm(['lokasi' => 'Rumah Pak RT']))->assertSessionHasNoErrors(); // lokasi beda boleh
        $this->assertSame(2, DB::table('schedules')->count());
    }

    public function test_kader_mengubah_jadwal(): void
    {
        $kader = User::factory()->kader()->create();
        $id = $this->jadwal();

        $this->actingAs($kader)->get("/jadwal/{$id}/ubah")->assertOk()->assertSee('Balai Dusun Bunikerta');
        $this->actingAs($kader)->put("/jadwal/{$id}", $this->isiForm(['lokasi' => 'Rumah Pak RT', 'jam_mulai' => '09:30', 'jam_selesai' => '']))
            ->assertRedirect(route('jadwal.index'));

        $this->assertDatabaseHas('schedules', ['id' => $id, 'lokasi' => 'Rumah Pak RT', 'jam_mulai' => '09:30:00', 'jam_selesai' => null]);
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'ubah_jadwal', 'entitas_id' => $id]);
    }

    public function test_jadwal_yang_sudah_lewat_boleh_diperbaiki_tanpa_mengubah_tanggal(): void
    {
        $kader = User::factory()->kader()->create();
        $lampau = now()->subDays(20)->toDateString();
        $id = $this->jadwal(['tanggal' => $lampau]);

        $this->actingAs($kader)->put("/jadwal/{$id}", $this->isiForm(['tanggal' => $lampau, 'keterangan' => 'Perbaikan catatan']))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('schedules', ['id' => $id, 'keterangan' => 'Perbaikan catatan']);

        // Memindahkan ke tanggal lain di masa lalu tetap ditolak.
        $this->actingAs($kader)->put("/jadwal/{$id}", $this->isiForm(['tanggal' => now()->subDays(5)->toDateString()]))
            ->assertSessionHasErrors('tanggal');
        $this->assertDatabaseHas('schedules', ['id' => $id, 'tanggal' => $lampau]);
    }

    public function test_mengubah_menjadi_kembar_dengan_jadwal_lain_ditolak_tetapi_dirinya_sendiri_boleh(): void
    {
        $kader = User::factory()->kader()->create();
        $a = $this->jadwal(['tanggal' => $this->hariDepan(7)]);
        $b = $this->jadwal(['tanggal' => $this->hariDepan(14)]);

        $this->actingAs($kader)->put("/jadwal/{$b}", $this->isiForm(['tanggal' => $this->hariDepan(7)]))->assertSessionHasErrors('tanggal');
        $this->actingAs($kader)->put("/jadwal/{$a}", $this->isiForm(['tanggal' => $this->hariDepan(7), 'keterangan' => 'Sama saja']))
            ->assertSessionHasNoErrors();
    }

    public function test_kader_menghapus_jadwal(): void
    {
        $kader = User::factory()->kader()->create();
        $id = $this->jadwal();

        $this->actingAs($kader)->delete("/jadwal/{$id}")->assertRedirect(route('jadwal.index'));

        $this->assertDatabaseMissing('schedules', ['id' => $id]);
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'hapus_jadwal', 'entitas_id' => $id, 'user_id' => $kader->id]);
        $this->actingAs($kader)->delete("/jadwal/{$id}")->assertNotFound();
    }

    public function test_jadwal_tidak_ditemukan(): void
    {
        $kader = User::factory()->kader()->create();

        $this->actingAs($kader)->get('/jadwal/999/ubah')->assertNotFound();
        $this->actingAs($kader)->put('/jadwal/999', $this->isiForm())->assertNotFound();
    }

    public function test_urutan_dan_penanda_berikutnya(): void
    {
        $this->jadwal(['tanggal' => $this->hariDepan(30), 'lokasi' => 'Lokasi Jauh']);
        $this->jadwal(['tanggal' => $this->hariDepan(3), 'lokasi' => 'Lokasi Dekat']);
        $this->jadwal(['tanggal' => now()->subDays(8)->toDateString(), 'lokasi' => 'Lokasi Lampau']);

        $r = $this->actingAs(User::factory()->ibu()->create())->get('/jadwal');

        $r->assertSeeInOrder(['Berikutnya', 'Lokasi Dekat', 'Akan datang', 'Lokasi Dekat', 'Lokasi Jauh', 'Sudah lewat', 'Lokasi Lampau']);
        $r->assertSee(Tanggal::hariHmt($this->hariDepan(3)));
    }

    public function test_tanpa_jadwal_menampilkan_pesan_kosong(): void
    {
        $this->actingAs(User::factory()->ibu()->create())->get('/jadwal')->assertOk()->assertSee('Belum ada jadwal');
        $this->actingAs(User::factory()->kader()->create())->get('/jadwal')->assertOk()->assertSee('Tambahkan jadwal Posyandu berikutnya');
    }

    public function test_beranda_ibu_menampilkan_jadwal_berikutnya_dengan_nama_hari(): void
    {
        $ibu = User::factory()->ibu()->create();
        Guardian::create(['user_id' => $ibu->id, 'nama' => 'Ibu Uji']);
        $this->jadwal(['tanggal' => $this->hariDepan(5), 'lokasi' => 'Balai Uji']);

        $this->actingAs($ibu)->get('/ibu')->assertOk()
            ->assertSee(Tanggal::hariHmt($this->hariDepan(5)))
            ->assertSee('08.00')
            ->assertSee('Balai Uji')
            ->assertSee('Lihat jadwal');
    }

    public function test_beranda_ibu_tanpa_jadwal(): void
    {
        $ibu = User::factory()->ibu()->create();
        Guardian::create(['user_id' => $ibu->id, 'nama' => 'Ibu Uji']);

        $this->actingAs($ibu)->get('/ibu')->assertOk()->assertSee('Belum ada jadwal');
    }

    public function test_jadwal_yang_sudah_lewat_tidak_menjadi_berikutnya_di_beranda(): void
    {
        $ibu = User::factory()->ibu()->create();
        Guardian::create(['user_id' => $ibu->id, 'nama' => 'Ibu Uji']);
        $this->jadwal(['tanggal' => now()->subDays(3)->toDateString(), 'lokasi' => 'Sudah Lewat Banget']);

        $this->actingAs($ibu)->get('/ibu')->assertDontSee('Sudah Lewat Banget')->assertSee('Belum ada jadwal');
    }

    public function test_beranda_kader_dan_bidan_menampilkan_jadwal_berikutnya(): void
    {
        $this->jadwal(['tanggal' => $this->hariDepan(4), 'lokasi' => 'Balai Uji']);

        $this->actingAs(User::factory()->kader()->create())->get('/kader')->assertOk()
            ->assertSee('Jadwal Posyandu')->assertSee('Balai Uji')->assertSee(Tanggal::hariHmt($this->hariDepan(4)));
        $this->actingAs(User::factory()->bidan()->create())->get('/bidan')->assertOk()
            ->assertSee('Posyandu berikutnya')->assertSee('Balai Uji');
    }

    public function test_beranda_bidan_tanpa_jadwal_tidak_menampilkan_pita_jadwal(): void
    {
        $this->actingAs(User::factory()->bidan()->create())->get('/bidan')->assertOk()->assertDontSee('Posyandu berikutnya');
    }

    public function test_isi_jadwal_di_escape(): void
    {
        $kader = User::factory()->kader()->create();
        $this->actingAs($kader)->post('/jadwal', $this->isiForm([
            'lokasi' => '<script>alert(1)</script>', 'keterangan' => '<img src=x onerror=alert(1)>',
        ]));

        $r = $this->actingAs(User::factory()->ibu()->create())->get('/jadwal');
        $r->assertDontSee('<script>alert(1)</script>', false)->assertDontSee('<img src=x onerror=alert(1)>', false);
    }
}
