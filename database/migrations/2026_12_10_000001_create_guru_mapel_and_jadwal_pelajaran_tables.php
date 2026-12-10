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
        Schema::create('guru_mapel', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('mata_pelajaran_id')->constrained('mata_pelajaran')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('guru_id')->constrained('karyawan')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajaran')->cascadeOnUpdate()->restrictOnDelete();
            $table->boolean('is_aktif')->default(true);
            $table->string('keterangan')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['kelas_id', 'mata_pelajaran_id', 'guru_id', 'tahun_ajaran_id'], 'guru_mapel_unique_assignment');
            $table->index(['tahun_ajaran_id', 'kelas_id'], 'guru_mapel_ta_kelas_idx');
            $table->index(['guru_id', 'tahun_ajaran_id'], 'guru_mapel_guru_ta_idx');
        });

        Schema::create('jadwal_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajaran')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('mata_pelajaran_id')->constrained('mata_pelajaran')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('guru_id')->constrained('karyawan')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('guru_mapel_id')->nullable()->constrained('guru_mapel')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('ruang_id')->nullable()->constrained('ruang')->cascadeOnUpdate()->nullOnDelete();
            $table->enum('hari', ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu']);
            $table->unsignedTinyInteger('jam_ke')->nullable();
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->boolean('is_aktif')->default(true);
            $table->string('keterangan')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tahun_ajaran_id', 'hari', 'kelas_id'], 'jadwal_ta_hari_kelas_idx');
            $table->index(['tahun_ajaran_id', 'hari', 'guru_id'], 'jadwal_ta_hari_guru_idx');
            $table->index(['tahun_ajaran_id', 'hari', 'ruang_id'], 'jadwal_ta_hari_ruang_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jadwal_pelajaran');
        Schema::dropIfExists('guru_mapel');
    }
};
