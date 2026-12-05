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
        Schema::table('karyawan', function (Blueprint $table) {
            $table->enum('role', [
                'guru',
                'pustakawan',
                'musyrif',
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
        DB::table('karyawan')
            ->where('role', 'musyrif')
            ->update(['role' => 'staf']);

        DB::table('users')
            ->where('role', 'musyrif')
            ->update(['role' => 'staf']);

        if (Schema::hasTable('karyawan_roles')) {
            $now = now();
            $affectedIds = DB::table('karyawan_roles')
                ->where('role', 'musyrif')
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
                    ->where('role', 'musyrif')
                    ->delete();
            }
        }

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
};
