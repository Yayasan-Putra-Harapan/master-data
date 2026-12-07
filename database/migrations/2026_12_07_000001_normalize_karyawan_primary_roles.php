<?php

use App\Models\Karyawan;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('karyawan') || !Schema::hasTable('karyawan_roles')) {
            return;
        }

        $rolesByKaryawan = DB::table('karyawan_roles')
            ->select('karyawan_id', 'role')
            ->get()
            ->groupBy('karyawan_id');

        DB::table('karyawan')
            ->select('id', 'role')
            ->orderBy('id')
            ->chunkById(100, function ($rows) use ($rolesByKaryawan) {
                foreach ($rows as $row) {
                    $roles = $rolesByKaryawan->get($row->id)?->pluck('role')->all() ?? [];
                    if ($row->role && !in_array($row->role, $roles, true)) {
                        $roles[] = $row->role;
                    }

                    $resolved = Karyawan::resolvePrimaryRole($roles, $row->role);
                    if ($resolved && $row->role !== $resolved) {
                        DB::table('karyawan')
                            ->where('id', $row->id)
                            ->update(['role' => $resolved]);

                        if (Schema::hasTable('users')) {
                            DB::table('users')
                                ->where('karyawan_id', $row->id)
                                ->whereNotIn('role', ['superadmin', 'operator'])
                                ->update(['role' => $resolved]);
                        }
                    }
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Normalisasi urutan prioritas tidak perlu dikembalikan ke state acak sebelumnya.
    }
};
