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
        Schema::table('karyawan', function (Blueprint $table) {
            $table->enum('role', ['guru', 'staf', 'kepala_sekolah', 'ketua_yayasan', 'keuangan', 'administrasi'])->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('karyawan', function (Blueprint $table) {
            $table->enum('role', ['guru', 'staf', 'kepala_sekolah', 'keuangan', 'administrasi'])->change();
        });
    }
};
