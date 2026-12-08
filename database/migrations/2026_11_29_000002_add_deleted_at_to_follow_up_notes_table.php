<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Catatan yang "dihapus" hanya disembunyikan; barisnya tetap ada sebagai jejak.
        Schema::table('follow_up_notes', function (Blueprint $table) {
            $table->timestamp('deleted_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('follow_up_notes', function (Blueprint $table) {
            $table->dropColumn('deleted_at');
        });
    }
};
