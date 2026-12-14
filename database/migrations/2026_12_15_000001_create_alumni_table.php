<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('alumni', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('jenjang_lulus', 30);
            $table->unsignedSmallInteger('tahun_lulus');
            $table->text('catatan')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['siswa_id', 'unit_id'], 'alumni_siswa_unit_unique');
            $table->index(['unit_id', 'tahun_lulus'], 'alumni_unit_tahun_idx');
            $table->index(['jenjang_lulus', 'tahun_lulus'], 'alumni_jenjang_tahun_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('alumni');
    }
};
