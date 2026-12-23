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
        if (! Schema::hasTable('kurikulum_ekstrakurikuler')) {
            Schema::create('kurikulum_ekstrakurikuler', function (Blueprint $table) {
                $table->id();
                $table->foreignId('kurikulum_id')->constrained('kurikulum')->cascadeOnUpdate()->cascadeOnDelete();
                $table->foreignId('ekstrakurikuler_id')->constrained('ekstrakurikuler')->cascadeOnUpdate()->cascadeOnDelete();
                $table->boolean('is_wajib')->default(false);
                $table->timestamps();

                $table->unique(['kurikulum_id', 'ekstrakurikuler_id'], 'kurikulum_ekskul_unique');
            });
        }

        // Migrasikan keterikatan tahun_ajaran pada ekstrakurikuler yang sudah ada ke kurikulum aktif TA terkait.
        if (Schema::hasColumn('ekstrakurikuler', 'tahun_ajaran_id')) {
            $rows = DB::table('ekstrakurikuler')
                ->whereNotNull('tahun_ajaran_id')
                ->get(['id', 'unit_id', 'tahun_ajaran_id', 'kategori']);

            foreach ($rows as $row) {
                $overrideKurId = DB::table('tahun_ajaran_kurikulum')
                    ->where('tahun_ajaran_id', $row->tahun_ajaran_id)
                    ->where('unit_id', $row->unit_id)
                    ->value('kurikulum_id');

                $kurId = $overrideKurId ?? DB::table('tahun_ajaran')
                    ->where('id', $row->tahun_ajaran_id)
                    ->value('kurikulum_id');

                if ($kurId) {
                    DB::table('kurikulum_ekstrakurikuler')->updateOrInsert(
                        [
                            'kurikulum_id' => $kurId,
                            'ekstrakurikuler_id' => $row->id,
                        ],
                        [
                            'is_wajib' => $row->kategori === 'wajib',
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]
                    );
                }
            }

            // 1. Hapus foreign key tahun_ajaran_id lebih dulu agar MySQL mengizinkan penghapusan indeks terkait.
            foreach (Schema::getForeignKeys('ekstrakurikuler') as $fk) {
                if (in_array('tahun_ajaran_id', $fk['columns'] ?? [], true)) {
                    $fkName = $fk['name'] ?? null;
                    Schema::table('ekstrakurikuler', function (Blueprint $table) use ($fkName) {
                        if ($fkName) {
                            $table->dropForeign($fkName);
                        } else {
                            $table->dropForeign(['tahun_ajaran_id']);
                        }
                    });
                }
            }

            // 2. Baru hapus indeks komposit lama (idempotent jika migrasi sebelumnya sempat gagal di tengah jalan).
            if (Schema::hasIndex('ekstrakurikuler', ['unit_id', 'tahun_ajaran_id'])) {
                Schema::table('ekstrakurikuler', fn (Blueprint $table) => $table->dropIndex(['unit_id', 'tahun_ajaran_id']));
            }
            if (Schema::hasIndex('ekstrakurikuler', ['tahun_ajaran_id', 'hari'])) {
                Schema::table('ekstrakurikuler', fn (Blueprint $table) => $table->dropIndex(['tahun_ajaran_id', 'hari']));
            }

            // 3. Hapus kolom tahun_ajaran_id setelah seluruh FK dan indeksnya bersih.
            Schema::table('ekstrakurikuler', fn (Blueprint $table) => $table->dropColumn('tahun_ajaran_id'));
        }

        if (! Schema::hasIndex('ekstrakurikuler', ['pembina_id', 'hari'])) {
            Schema::table('ekstrakurikuler', fn (Blueprint $table) => $table->index(['pembina_id', 'hari']));
        }
        if (! Schema::hasIndex('ekstrakurikuler', ['ruang_id', 'hari'])) {
            Schema::table('ekstrakurikuler', fn (Blueprint $table) => $table->index(['ruang_id', 'hari']));
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasIndex('ekstrakurikuler', ['pembina_id', 'hari'])) {
            Schema::table('ekstrakurikuler', fn (Blueprint $table) => $table->dropIndex(['pembina_id', 'hari']));
        }
        if (Schema::hasIndex('ekstrakurikuler', ['ruang_id', 'hari'])) {
            Schema::table('ekstrakurikuler', fn (Blueprint $table) => $table->dropIndex(['ruang_id', 'hari']));
        }

        if (! Schema::hasColumn('ekstrakurikuler', 'tahun_ajaran_id')) {
            Schema::table('ekstrakurikuler', function (Blueprint $table) {
                $table->foreignId('tahun_ajaran_id')
                    ->nullable()
                    ->after('unit_id')
                    ->constrained('tahun_ajaran')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->index(['unit_id', 'tahun_ajaran_id']);
                $table->index(['tahun_ajaran_id', 'hari']);
            });
        }

        Schema::dropIfExists('kurikulum_ekstrakurikuler');
    }
};
