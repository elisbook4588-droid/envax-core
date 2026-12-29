<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $orphans = DB::table('cycle_count_lines')
            ->leftJoin('cycle_counts', 'cycle_counts.id', '=', 'cycle_count_lines.cycle_count_id')
            ->whereNull('cycle_counts.id')
            ->count();

        if ($orphans > 0) {
            throw new RuntimeException("No se puede agregar la FK: existen {$orphans} líneas de conteo huérfanas.");
        }

        Schema::table('cycle_count_lines', function (Blueprint $table) {
            $table->foreign('cycle_count_id', 'cycle_count_lines_cycle_count_id_fk')
                ->references('id')
                ->on('cycle_counts')
                ->cascadeOnDelete();
        });

        Schema::table('cycle_counts', function (Blueprint $table) {
            $table->string('idempotency_fingerprint', 64)->nullable()->after('idempotency_key');
            $table->dropUnique('cycle_counts_idempotency_unique');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE UNIQUE INDEX cycle_counts_idempotency_unique ON cycle_counts (created_by, device_id, idempotency_key) WHERE device_id IS NOT NULL AND idempotency_key IS NOT NULL');
        } else {
            Schema::table('cycle_counts', function (Blueprint $table) {
                $table->unique(['created_by', 'device_id', 'idempotency_key'], 'cycle_counts_idempotency_unique');
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS cycle_counts_idempotency_unique');
        } else {
            Schema::table('cycle_counts', function (Blueprint $table) {
                $table->dropUnique('cycle_counts_idempotency_unique');
            });
        }

        Schema::table('cycle_counts', function (Blueprint $table) {
            $table->unique(['created_by', 'device_id', 'idempotency_key'], 'cycle_counts_idempotency_unique');
            $table->dropColumn('idempotency_fingerprint');
        });

        Schema::table('cycle_count_lines', function (Blueprint $table) {
            $table->dropForeign('cycle_count_lines_cycle_count_id_fk');
        });
    }
};
