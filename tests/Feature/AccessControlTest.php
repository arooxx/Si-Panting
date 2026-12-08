<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PENTING: RefreshDatabase menghapus seluruh tabel. Tes ini HANYA boleh jalan
 * di SQLite memori (phpunit.xml). Kalau tidak, tes dilewati supaya TiDB aman.
 */
class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        $koneksi = $_ENV['DB_CONNECTION'] ?? getenv('DB_CONNECTION') ?: null;
        $db = $_ENV['DB_DATABASE'] ?? getenv('DB_DATABASE') ?: null;

        if ($koneksi !== 'sqlite' || $db !== ':memory:') {
            $this->markTestSkipped('Dilewati: phpunit.xml belum memakai sqlite :memory:, database asli tidak boleh disentuh.');
        }

        parent::setUp();
    }

    public function test_tamu_dialihkan_ke_halaman_masuk(): void
    {
        $this->get('/beranda')->assertRedirect(route('login'));
        $this->get('/kader')->assertRedirect(route('login'));
        $this->get('/bidan')->assertRedirect(route('login'));
    }

    public function test_ibu_hanya_boleh_ke_halaman_ibu(): void
    {
        $ibu = User::factory()->ibu()->create();

        $this->actingAs($ibu)->get('/ibu')->assertOk();
        $this->actingAs($ibu)->get('/kader')->assertForbidden();
        $this->actingAs($ibu)->get('/bidan')->assertForbidden();
    }

    public function test_kader_tidak_boleh_ke_halaman_bidan_atau_ibu(): void
    {
        $kader = User::factory()->kader()->create();

        $this->actingAs($kader)->get('/kader')->assertOk();
        $this->actingAs($kader)->get('/bidan')->assertForbidden();
        $this->actingAs($kader)->get('/ibu')->assertForbidden();
    }

    public function test_bidan_boleh_ke_halaman_bidan(): void
    {
        $bidan = User::factory()->bidan()->create();

        $this->actingAs($bidan)->get('/bidan')->assertOk();
    }

    public function test_beranda_mengarahkan_sesuai_peran(): void
    {
        $this->actingAs(User::factory()->kader()->create())->get('/beranda')->assertRedirect(route('kader.beranda'));
    }

    public function test_login_berhasil_dengan_password_benar(): void
    {
        User::factory()->kader()->create(['username' => 'kader.uji', 'password' => 'rahasia-uji-123']);

        $this->post('/masuk', ['username' => 'kader.uji', 'password' => 'rahasia-uji-123'])
            ->assertRedirect(route('beranda'));
        $this->assertAuthenticated();
    }

    public function test_login_gagal_dengan_password_salah(): void
    {
        User::factory()->kader()->create(['username' => 'kader.uji', 'password' => 'rahasia-uji-123']);

        $this->post('/masuk', ['username' => 'kader.uji', 'password' => 'salah'])
            ->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_akun_nonaktif_tidak_bisa_masuk(): void
    {
        User::factory()->nonaktif()->create(['username' => 'lama.uji', 'password' => 'rahasia-uji-123']);

        $this->post('/masuk', ['username' => 'lama.uji', 'password' => 'rahasia-uji-123'])
            ->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_akun_dinonaktifkan_saat_login_langsung_dikeluarkan(): void
    {
        $user = User::factory()->kader()->create();
        $this->actingAs($user);
        $user->update(['is_active' => false]);

        $this->get('/kader')->assertRedirect(route('login'));
    }

    public function test_dibatasi_setelah_lima_kali_gagal(): void
    {
        User::factory()->kader()->create(['username' => 'kader.uji', 'password' => 'rahasia-uji-123']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/masuk', ['username' => 'kader.uji', 'password' => 'salah']);
        }

        // Percobaan keenam ditolak walau password benar.
        $this->post('/masuk', ['username' => 'kader.uji', 'password' => 'rahasia-uji-123'])
            ->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_keluar_menghapus_sesi(): void
    {
        $this->actingAs(User::factory()->ibu()->create())->post('/keluar')->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
