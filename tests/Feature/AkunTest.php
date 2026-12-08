<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\HanyaSqliteMemori;
use Tests\TestCase;

class AkunTest extends TestCase
{
    use RefreshDatabase, HanyaSqliteMemori;

    protected function setUp(): void
    {
        $this->pastikanDatabaseUji();
        parent::setUp();
    }

    public function test_kader_membuat_akun_ibu_beserta_data_wali(): void
    {
        $kader = User::factory()->kader()->create();

        $res = $this->actingAs($kader)->post('/kader/akun', [
            'nama' => 'Ibu Uji', 'username' => 'ibu.uji', 'role' => 'ibu',
        ]);

        $res->assertRedirect(route('kader.akun.index'));
        $res->assertSessionHas('sandi');

        $user = User::where('username', 'ibu.uji')->first();
        $this->assertNotNull($user);
        $this->assertSame('ibu', $user->role);
        $this->assertDatabaseHas('guardians', ['user_id' => $user->id, 'nama' => 'Ibu Uji']);
        $this->assertDatabaseHas('audit_logs', [
            'aksi' => 'buat_akun', 'user_id' => $kader->id, 'entitas' => 'user', 'entitas_id' => $user->id,
        ]);
    }

    public function test_password_sementara_bisa_dipakai_masuk(): void
    {
        $kader = User::factory()->kader()->create();
        $res = $this->actingAs($kader)->post('/kader/akun', [
            'nama' => 'Kader Baru', 'username' => 'kader.baru', 'role' => 'kader',
        ]);
        $sandi = $res->baseResponse->getSession()->get('sandi')['password'];

        $this->post('/keluar');
        $this->post('/masuk', ['username' => 'kader.baru', 'password' => $sandi])
            ->assertRedirect(route('beranda'));
        $this->assertAuthenticated();
    }

    public function test_kader_tidak_bisa_membuat_akun_bidan(): void
    {
        $kader = User::factory()->kader()->create();

        $this->actingAs($kader)->post('/kader/akun', [
            'nama' => 'Bidan Palsu', 'username' => 'bidan.palsu', 'role' => 'bidan',
        ])->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['username' => 'bidan.palsu']);
    }

    public function test_username_ganda_ditolak(): void
    {
        $kader = User::factory()->kader()->create();
        User::factory()->ibu()->create(['username' => 'sudah.ada']);

        $this->actingAs($kader)->post('/kader/akun', [
            'nama' => 'Lain', 'username' => 'sudah.ada', 'role' => 'ibu',
        ])->assertSessionHasErrors('username');
    }

    public function test_ibu_dan_bidan_tidak_boleh_membuka_kelola_akun(): void
    {
        $this->actingAs(User::factory()->ibu()->create())->get('/kader/akun')->assertForbidden();
        $this->actingAs(User::factory()->bidan()->create())->get('/kader/akun')->assertForbidden();
        $this->actingAs(User::factory()->ibu()->create())->post('/kader/akun', [])->assertForbidden();
    }

    public function test_kader_tidak_bisa_mengelola_diri_sendiri_atau_bidan(): void
    {
        $kader = User::factory()->kader()->create();
        $bidan = User::factory()->bidan()->create();

        $this->actingAs($kader)->post("/kader/akun/{$kader->id}/reset")->assertForbidden();
        $this->actingAs($kader)->post("/kader/akun/{$kader->id}/status")->assertForbidden();
        $this->actingAs($kader)->post("/kader/akun/{$bidan->id}/reset")->assertForbidden();
        $this->actingAs($kader)->post("/kader/akun/{$bidan->id}/status")->assertForbidden();
        $this->assertTrue($bidan->fresh()->is_active);
    }

    public function test_kader_menonaktifkan_ibu_lalu_ibu_tidak_bisa_masuk(): void
    {
        $kader = User::factory()->kader()->create();
        $ibu = User::factory()->ibu()->create(['username' => 'ibu.nonaktif', 'password' => 'rahasia-uji-123']);

        $this->actingAs($kader)->post("/kader/akun/{$ibu->id}/status")->assertRedirect(route('kader.akun.index'));
        $this->assertFalse($ibu->fresh()->is_active);
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'nonaktifkan_akun', 'entitas_id' => $ibu->id]);

        $this->post('/keluar');
        $this->post('/masuk', ['username' => 'ibu.nonaktif', 'password' => 'rahasia-uji-123'])
            ->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_reset_password_mengganti_password_dan_dicatat(): void
    {
        $kader = User::factory()->kader()->create();
        $ibu = User::factory()->ibu()->create(['password' => 'lama-uji-12345']);

        $res = $this->actingAs($kader)->post("/kader/akun/{$ibu->id}/reset");
        $baru = $res->baseResponse->getSession()->get('sandi')['password'];

        $this->assertTrue(Hash::check($baru, $ibu->fresh()->password));
        $this->assertFalse(Hash::check('lama-uji-12345', $ibu->fresh()->password));
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'reset_password', 'entitas_id' => $ibu->id]);
    }

    public function test_ubah_password_sendiri(): void
    {
        $user = User::factory()->ibu()->create(['password' => 'lama-uji-12345']);

        $this->actingAs($user)->post('/akun-saya', [
            'password_lama' => 'lama-uji-12345',
            'password_baru' => 'baru-uji-67890',
            'password_baru_confirmation' => 'baru-uji-67890',
        ])->assertRedirect(route('akun.password'));

        $this->assertTrue(Hash::check('baru-uji-67890', $user->fresh()->password));
    }

    public function test_ubah_password_ditolak_bila_password_lama_salah(): void
    {
        $user = User::factory()->ibu()->create(['password' => 'lama-uji-12345']);

        $this->actingAs($user)->post('/akun-saya', [
            'password_lama' => 'salah',
            'password_baru' => 'baru-uji-67890',
            'password_baru_confirmation' => 'baru-uji-67890',
        ])->assertSessionHasErrors('password_lama');

        $this->assertTrue(Hash::check('lama-uji-12345', $user->fresh()->password));
    }
}
