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
        Schema::create('ekstrakurikuler', function (Blueprint $table) {
            $table->id();
            $table->string('kode_ekskul', 30)->unique();
            $table->string('nama_ekskul', 100);
            $table->foreignId('unit_id')->constrained('units')->cascadeOnUpdate()->restrictOnDelete();
            $table->enum('kategori', [
                'wajib',
                'pilihan',
                'olahraga',
                'seni_budaya',
                'akademik_ilmiah',
                'keagamaan',
                'lainnya',
            ])->default('pilihan');
            $table->unsignedSmallInteger('kuota_default')->nullable();
            $table->boolean('is_aktif')->default(true);
            $table->text('deskripsi')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['unit_id', 'kategori']);
            $table->index(['unit_id', 'is_aktif']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ekstrakurikuler');
    }
};
