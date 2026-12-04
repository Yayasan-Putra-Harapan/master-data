<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Normalisasi data eksisting 'administrasi' & 'keuangan' menjadi 'staf'
        DB::table('karyawan')
            ->whereIn('role', ['administrasi', 'keuangan'])
            ->update(['role' => 'staf']);

        DB::table('users')
            ->whereIn('role', ['administrasi', 'keuangan'])
            ->update(['role' => 'staf']);

        if (Schema::hasTable('karyawan_roles')) {
            $now = now();
            $affectedIds = DB::table('karyawan_roles')
                ->whereIn('role', ['administrasi', 'keuangan'])
                ->distinct()
                ->pluck('karyawan_id');

            if ($affectedIds->isNotEmpty()) {
                $rows = $affectedIds->map(fn ($id) => [
                    'karyawan_id' => $id,
                    'role' => 'staf',
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all();

                DB::table('karyawan_roles')->insertOrIgnore($rows);
                DB::table('karyawan_roles')
                    ->whereIn('role', ['administrasi', 'keuangan'])
                    ->delete();
            }
        }

        // 2. Perbarui enum karyawan.role
        Schema::table('karyawan', function (Blueprint $table) {
            $table->enum('role', [
                'guru',
                'pustakawan',
                'ketua_yayasan',
                'kepala_sekolah',
                'staf',
            ])->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('karyawan', function (Blueprint $table) {
            $table->enum('role', [
                'guru',
                'pustakawan',
                'ketua_yayasan',
                'kepala_sekolah',
                'staf',
                'keuangan',
                'administrasi',
            ])->change();
        });
    }
};
