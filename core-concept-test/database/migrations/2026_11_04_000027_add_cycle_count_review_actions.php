<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cycle_counts', function (Blueprint $table) {
            $table->string('approval_idempotency_key', 128)->nullable()->after('review_notes');
            $table->string('recount_idempotency_key', 128)->nullable()->after('approval_idempotency_key');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE UNIQUE INDEX cycle_counts_approval_idempotency_unique ON cycle_counts (approval_idempotency_key) WHERE approval_idempotency_key IS NOT NULL');
            DB::statement('CREATE UNIQUE INDEX cycle_counts_recount_idempotency_unique ON cycle_counts (recount_idempotency_key) WHERE recount_idempotency_key IS NOT NULL');
        } else {
            Schema::table('cycle_counts', function (Blueprint $table) {
                $table->unique('approval_idempotency_key', 'cycle_counts_approval_idempotency_unique');
                $table->unique('recount_idempotency_key', 'cycle_counts_recount_idempotency_unique');
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS cycle_counts_approval_idempotency_unique');
            DB::statement('DROP INDEX IF EXISTS cycle_counts_recount_idempotency_unique');
        } else {
            Schema::table('cycle_counts', function (Blueprint $table) {
                $table->dropUnique('cycle_counts_approval_idempotency_unique');
                $table->dropUnique('cycle_counts_recount_idempotency_unique');
            });
        }

        Schema::table('cycle_counts', function (Blueprint $table) {
            $table->dropColumn(['approval_idempotency_key', 'recount_idempotency_key']);
        });
    }
};
