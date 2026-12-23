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
        Schema::table('ekstrakurikuler', function (Blueprint $table) {
            $table->foreignId('tahun_ajaran_id')
                ->nullable()
                ->after('unit_id')
                ->constrained('tahun_ajaran')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->foreignId('pembina_id')
                ->nullable()
                ->after('tahun_ajaran_id')
                ->constrained('karyawan')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->foreignId('ruang_id')
                ->nullable()
                ->after('pembina_id')
                ->constrained('ruang')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->enum('hari', [
                'senin',
                'selasa',
                'rabu',
                'kamis',
                'jumat',
                'sabtu',
                'minggu',
            ])->nullable()->after('kuota_default');
            $table->time('jam_mulai')->nullable()->after('hari');
            $table->time('jam_selesai')->nullable()->after('jam_mulai');
            $table->string('lokasi', 120)->nullable()->after('jam_selesai');

            $table->index(['unit_id', 'tahun_ajaran_id']);
            $table->index(['tahun_ajaran_id', 'hari']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ekstrakurikuler', function (Blueprint $table) {
            $table->dropIndex(['unit_id', 'tahun_ajaran_id']);
            $table->dropIndex(['tahun_ajaran_id', 'hari']);
            $table->dropConstrainedForeignId('tahun_ajaran_id');
            $table->dropConstrainedForeignId('pembina_id');
            $table->dropConstrainedForeignId('ruang_id');
            $table->dropColumn(['hari', 'jam_mulai', 'jam_selesai', 'lokasi']);
        });
    }
};
