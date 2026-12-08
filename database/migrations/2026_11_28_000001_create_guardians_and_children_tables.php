<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ibu / wali. Satu wali boleh punya banyak anak.
        Schema::create('guardians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()
                ->constrained('users')->nullOnDelete();
            $table->string('nama');
            $table->string('no_hp', 20)->nullable();
            $table->string('alamat')->nullable();
            $table->timestamps();
            $table->index('nama');
        });

        Schema::create('children', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guardian_id')->constrained('guardians')->restrictOnDelete();
            $table->string('nama');
            $table->char('jenis_kelamin', 1); // L | P
            $table->date('tanggal_lahir');
            $table->date('tanggal_daftar');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index('nama');
            $table->unique(['guardian_id', 'nama', 'tanggal_lahir']); // cegah data ganda
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('children');
        Schema::dropIfExists('guardians');
    }
};
