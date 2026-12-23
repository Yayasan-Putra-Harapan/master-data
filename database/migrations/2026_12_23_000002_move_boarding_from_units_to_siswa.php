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
        Schema::table('siswa', function (Blueprint $table) {
            $table->boolean('is_boarding')->default(false)->after('status');
            $table->index(['unit_id', 'is_boarding']);
        });

        // Pindahkan siswa/data dari unit SMP_BOARDING / SMA_BOARDING ke unit reguler SMP / SMA sebelum enum disederhanakan.
        $targetUnitsByJenjang = [
            'SMP_BOARDING' => DB::table('units')->whereNull('deleted_at')->where('jenjang', 'SMP')->value('id'),
            'SMA_BOARDING' => DB::table('units')->whereNull('deleted_at')->where('jenjang', 'SMA')->value('id'),
        ];

        $boardingUnits = DB::table('units')
            ->whereIn('jenjang', ['SMP_BOARDING', 'SMA_BOARDING'])
            ->get(['id', 'jenjang']);

        foreach ($boardingUnits as $bUnit) {
            $targetId = $targetUnitsByJenjang[$bUnit->jenjang] ?? null;

            DB::table('siswa')
                ->where('unit_id', $bUnit->id)
                ->update(['is_boarding' => true]);

            if ($targetId && (int) $targetId !== (int) $bUnit->id) {
                DB::table('siswa')->where('unit_id', $bUnit->id)->update(['unit_id' => $targetId]);
                DB::table('karyawan')->where('unit_id', $bUnit->id)->update(['unit_id' => $targetId]);
                DB::table('kelas')->where('unit_id', $bUnit->id)->update(['unit_id' => $targetId]);
                DB::table('mata_pelajaran')->where('unit_id', $bUnit->id)->update(['unit_id' => $targetId]);
                DB::table('ekstrakurikuler')->where('unit_id', $bUnit->id)->update(['unit_id' => $targetId]);
                DB::table('bangunan')->where('unit_id', $bUnit->id)->update(['unit_id' => $targetId]);
                DB::table('users')->where('unit_id', $bUnit->id)->update(['unit_id' => $targetId]);

                // Untuk alumni, hindari bentrok unique(siswa_id, unit_id) jika siswa juga punya catatan di unit tujuan.
                $alumniRows = DB::table('alumni')->where('unit_id', $bUnit->id)->get(['id', 'siswa_id']);
                foreach ($alumniRows as $alum) {
                    $duplicateTarget = DB::table('alumni')
                        ->where('siswa_id', $alum->siswa_id)
                        ->where('unit_id', $targetId)
                        ->whereNull('deleted_at')
                        ->exists();

                    if ($duplicateTarget) {
                        DB::table('alumni')->where('id', $alum->id)->delete();
                    } else {
                        DB::table('alumni')->where('id', $alum->id)->update([
                            'unit_id' => $targetId,
                            'jenjang_lulus' => $bUnit->jenjang === 'SMP_BOARDING' ? 'SMP' : 'SMA',
                        ]);
                    }
                }

                DB::table('units')->where('id', $bUnit->id)->delete();
            } else {
                $fallbackJenjang = $bUnit->jenjang === 'SMP_BOARDING' ? 'SMP' : 'SMA';
                DB::table('units')->where('id', $bUnit->id)->update(['jenjang' => $fallbackJenjang]);
                DB::table('alumni')->where('unit_id', $bUnit->id)->update(['jenjang_lulus' => $fallbackJenjang]);
            }
        }

        Schema::table('units', function (Blueprint $table) {
            $table->enum('jenjang', ['TPA', 'PG', 'TK', 'SD', 'SMP', 'SMA'])->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('units', function (Blueprint $table) {
            $table->enum('jenjang', [
                'TPA',
                'PG',
                'TK',
                'SD',
                'SMP',
                'SMA',
                'SMP_BOARDING',
                'SMA_BOARDING',
            ])->change();
        });

        Schema::table('siswa', function (Blueprint $table) {
            $table->dropIndex(['unit_id', 'is_boarding']);
            $table->dropColumn('is_boarding');
        });
    }
};
