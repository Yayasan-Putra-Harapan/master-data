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
        Schema::table('units', function (Blueprint $table) {
            $table->enum('jenjang', [
                'TPA',
                'PG',
                'TK',
                'SD',
                'SMP',
                'SMA',
                'BOARDING',
                'SMP_BOARDING',
                'SMA_BOARDING',
            ])->change();
        });

        $boardingUnitIds = DB::table('units')
            ->where('jenjang', 'BOARDING')
            ->pluck('id');

        foreach ($boardingUnitIds as $unitId) {
            $kelasQuery = DB::table('kelas')
                ->where('unit_id', $unitId)
                ->whereNull('deleted_at');

            $hasClasses = (clone $kelasQuery)->exists();
            $hasSeniorClass = (clone $kelasQuery)->where('tingkat', '>=', 10)->exists();

            $targetJenjang = ($hasClasses && !$hasSeniorClass)
                ? 'SMP_BOARDING'
                : 'SMA_BOARDING';

            DB::table('units')
                ->where('id', $unitId)
                ->update(['jenjang' => $targetJenjang]);
        }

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
                'BOARDING',
                'SMP_BOARDING',
                'SMA_BOARDING',
            ])->change();
        });

        DB::table('units')
            ->whereIn('jenjang', ['SMP_BOARDING', 'SMA_BOARDING'])
            ->update(['jenjang' => 'BOARDING']);

        Schema::table('units', function (Blueprint $table) {
            $table->enum('jenjang', [
                'TPA',
                'PG',
                'TK',
                'SD',
                'SMP',
                'SMA',
                'BOARDING',
            ])->change();
        });
    }
};
