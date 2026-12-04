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
                'ketua_yayasan',
                'kepala_sekolah',
                'staf',
                'keuangan',
                'administrasi',
            ])->change();
        });

        Schema::create('karyawan_roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('karyawan_id')->constrained('karyawan')->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('role', 50);
            $table->timestamps();

            $table->unique(['karyawan_id', 'role']);
            $table->index(['role', 'karyawan_id']);
        });

        $now = now();
        $rows = DB::table('karyawan')
            ->select('id', 'role')
            ->whereNotNull('role')
            ->get()
            ->map(fn ($k) => [
                'karyawan_id' => $k->id,
                'role' => $k->role,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->all();

        if (!empty($rows)) {
            DB::table('karyawan_roles')->insertOrIgnore($rows);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('karyawan_roles');

        Schema::table('karyawan', function (Blueprint $table) {
            $table->enum('role', [
                'guru',
                'staf',
                'kepala_sekolah',
                'ketua_yayasan',
                'keuangan',
                'administrasi',
            ])->change();
        });
    }
};
