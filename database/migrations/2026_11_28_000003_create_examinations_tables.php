<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Satu baris = satu kunjungan. Tidak pernah ditimpa; perubahan dicatat di revisions.
        Schema::create('examinations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained('children')->restrictOnDelete();
            $table->date('tanggal_periksa');
            $table->unsignedSmallInteger('umur_hari'); // dihitung server saat simpan
            $table->decimal('berat_badan_kg', 5, 2);
            $table->decimal('panjang_tinggi_cm', 5, 1);
            $table->string('cara_ukur', 10); // berbaring | berdiri
            $table->decimal('lingkar_kepala_cm', 4, 1)->nullable();
            $table->text('catatan')->nullable();
            $table->foreignId('dicatat_oleh')->constrained('users')->restrictOnDelete();
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diverifikasi_pada')->nullable();
            $table->text('catatan_bidan')->nullable();
            $table->timestamps();

            $table->unique(['child_id', 'tanggal_periksa']); // tolak pengukuran ganda di tanggal sama
            $table->index('tanggal_periksa');
        });

        // Hasil per indikator, disimpan bersama versi referensi yang dipakai.
        Schema::create('examination_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('examination_id')->constrained('examinations')->cascadeOnDelete();
            $table->string('indikator', 10);
            $table->decimal('zscore', 5, 2)->nullable();
            $table->string('kategori', 40)->nullable();
            $table->string('referensi_versi', 40);
            $table->string('keterangan')->nullable(); // mis. di luar rentang tabel
            $table->timestamps();
            $table->unique(['examination_id', 'indikator']);
        });

        // Nilai lama tidak boleh hilang saat pemeriksaan dikoreksi.
        Schema::create('examination_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('examination_id')->constrained('examinations')->cascadeOnDelete();
            $table->foreignId('diubah_oleh')->constrained('users')->restrictOnDelete();
            $table->json('nilai_lama');
            $table->json('nilai_baru');
            $table->text('alasan')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('examination_revisions');
        Schema::dropIfExists('examination_results');
        Schema::dropIfExists('examinations');
    }
};
