<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Akun DEMO dengan nama fiktif. Password dibaca dari DEMO_PASSWORD di .env,
 * tidak pernah ditulis di kode. Jangan pakai data warga sebenarnya.
 */
class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        $password = env('DEMO_PASSWORD');
        if (! $password || strlen($password) < 10) {
            $this->command->error('Isi DEMO_PASSWORD (minimal 10 karakter) di .env, lalu jalankan lagi.');
            return;
        }

        $akun = [
            ['nama' => 'Bidan Demo', 'username' => 'bidan.demo', 'role' => 'bidan'],
            ['nama' => 'Kader Demo Satu', 'username' => 'kader1.demo', 'role' => 'kader'],
            ['nama' => 'Kader Demo Dua', 'username' => 'kader2.demo', 'role' => 'kader'],
            ['nama' => 'Ibu Demo Satu', 'username' => 'ibu1.demo', 'role' => 'ibu'],
            ['nama' => 'Ibu Demo Dua', 'username' => 'ibu2.demo', 'role' => 'ibu'],
        ];

        DB::transaction(function () use ($akun, $password) {
            foreach ($akun as $a) {
                $user = User::updateOrCreate(
                    ['username' => $a['username']],
                    ['nama' => $a['nama'], 'role' => $a['role'], 'password' => $password, 'is_active' => true]
                );

                if ($a['role'] === 'ibu') {
                    DB::table('guardians')->updateOrInsert(
                        ['user_id' => $user->id],
                        ['nama' => $a['nama'], 'updated_at' => now(), 'created_at' => now()]
                    );
                }
            }
        });

        $this->command->info('Akun demo siap: ' . count($akun) . ' akun.');
    }
}
