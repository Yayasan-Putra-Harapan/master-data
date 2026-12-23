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
        Schema::create('kurikulum', function (Blueprint $table) {
            $table->id();
            $table->string('kode_kurikulum', 30)->unique();
            $table->string('nama_kurikulum', 120);
            $table->text('deskripsi')->nullable();
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index('is_aktif');
        });

        Schema::create('kurikulum_mata_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kurikulum_id')->constrained('kurikulum')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('mata_pelajaran_id')->constrained('mata_pelajaran')->cascadeOnUpdate()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['kurikulum_id', 'mata_pelajaran_id'], 'kurikulum_mapel_unique');
        });

        Schema::table('tahun_ajaran', function (Blueprint $table) {
            $table->foreignId('kurikulum_id')
                ->nullable()
                ->after('semester')
                ->constrained('kurikulum')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        });

        Schema::create('tahun_ajaran_kurikulum', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajaran')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('kurikulum_id')->constrained('kurikulum')->cascadeOnUpdate()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['tahun_ajaran_id', 'unit_id'], 'ta_unit_kurikulum_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tahun_ajaran_kurikulum');

        Schema::table('tahun_ajaran', function (Blueprint $table) {
            $table->dropConstrainedForeignId('kurikulum_id');
        });

        Schema::dropIfExists('kurikulum_mata_pelajaran');
        Schema::dropIfExists('kurikulum');
    }
};
