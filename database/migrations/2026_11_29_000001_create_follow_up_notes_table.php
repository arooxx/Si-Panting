<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Catatan dan edukasi dari bidan untuk satu anak.
        Schema::create('follow_up_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained('children')->restrictOnDelete();
            $table->foreignId('examination_id')->nullable()->constrained('examinations')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('jenis', 10); // catatan | edukasi
            $table->text('isi');
            $table->boolean('terlihat_ibu')->default(true);
            $table->timestamps();
            $table->index('child_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('follow_up_notes');
    }
};
