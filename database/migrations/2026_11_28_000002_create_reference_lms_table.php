<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Parameter L, M, S resmi WHO. Diisi dari file WHO lewat ReferenceLmsSeeder,
        // tidak pernah diketik manual.
        // indikator: BB_U, PB_U, TB_U, BB_PB, BB_TB
        // x: umur dalam HARI (indikator *_U) atau panjang/tinggi dalam cm (BB_PB, BB_TB)
        Schema::create('reference_lms', function (Blueprint $table) {
            $table->id();
            $table->string('indikator', 10);
            $table->char('jenis_kelamin', 1);
            $table->decimal('x', 7, 2);
            $table->decimal('l', 12, 6);
            $table->decimal('m', 12, 6);
            $table->decimal('s', 12, 6);
            $table->string('versi', 40); // mis. "WHO-2006-expanded"
            $table->unique(['indikator', 'jenis_kelamin', 'x', 'versi'], 'ref_lms_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reference_lms');
    }
};
