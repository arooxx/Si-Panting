<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class Audit
{
    /** Catat aktivitas penting. Jangan memasukkan data pribadi ke kolom mana pun. */
    public static function catat(string $aksi, ?int $userId = null, ?string $entitas = null, ?int $entitasId = null): void
    {
        DB::table('audit_logs')->insert([
            'user_id' => $userId,
            'aksi' => $aksi,
            'entitas' => $entitas,
            'entitas_id' => $entitasId,
            'ip_address' => request()?->ip(),
            'created_at' => now(),
        ]);
    }
}
