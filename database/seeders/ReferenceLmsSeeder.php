<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Mengimpor parameter L, M, S dari database/data/who/lms.csv.
 * CSV dibuat dari file Excel resmi WHO dengan tools/convert_who.py.
 * Seeder ini sengaja TIDAK berisi angka apa pun.
 */
class ReferenceLmsSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('data/who/lms.csv');
        if (! is_file($path)) {
            $this->command->error("Tidak ada: $path. Buat dulu dengan tools/convert_who.py.");
            return;
        }

        $h = fopen($path, 'r');
        $header = fgetcsv($h);
        $expected = ['indikator', 'jenis_kelamin', 'x', 'l', 'm', 's', 'versi'];
        if ($header !== $expected) {
            $this->command->error('Header CSV harus: ' . implode(',', $expected));
            return;
        }

        $batch = [];
        $total = 0;
        while (($r = fgetcsv($h)) !== false) {
            $batch[] = array_combine($expected, $r);
            if (count($batch) >= 500) {
                $this->flush($batch);
                $total += count($batch);
                $batch = [];
            }
        }
        if ($batch) {
            $this->flush($batch);
            $total += count($batch);
        }
        fclose($h);
        $this->command->info("Diimpor: $total baris.");
    }

    private function flush(array $rows): void
    {
        DB::table('reference_lms')->upsert(
            $rows,
            ['indikator', 'jenis_kelamin', 'x', 'versi'],
            ['l', 'm', 's']
        );
    }
}
