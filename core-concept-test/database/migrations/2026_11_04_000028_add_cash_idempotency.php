<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cash_sessions', function (Blueprint $table) {
            $table->string('idempotency_key')->nullable();
            $table->string('idempotency_fingerprint', 64)->nullable();
            $table->unique(['organization_id', 'site_id', 'idempotency_key'], 'cash_sessions_idempotency_unique');
        });

        Schema::table('cash_movements', function (Blueprint $table) {
            $table->string('idempotency_key')->nullable();
            $table->string('idempotency_fingerprint', 64)->nullable();
            $table->unique(['organization_id', 'site_id', 'idempotency_key'], 'cash_movements_idempotency_unique');
        });

        Schema::table('cash_counts', function (Blueprint $table) {
            $table->string('idempotency_key')->nullable();
            $table->string('idempotency_fingerprint', 64)->nullable();
            $table->string('approval_idempotency_key')->nullable();
            $table->string('approval_fingerprint', 64)->nullable();
            $table->unique(['organization_id', 'site_id', 'idempotency_key'], 'cash_counts_idempotency_unique');
        });
    }

    public function down(): void
    {
        Schema::table('cash_counts', function (Blueprint $table) {
            $table->dropUnique('cash_counts_idempotency_unique');
            $table->dropColumn(['idempotency_key', 'idempotency_fingerprint', 'approval_idempotency_key', 'approval_fingerprint']);
        });
        Schema::table('cash_movements', function (Blueprint $table) {
            $table->dropUnique('cash_movements_idempotency_unique');
            $table->dropColumn(['idempotency_key', 'idempotency_fingerprint']);
        });
        Schema::table('cash_sessions', function (Blueprint $table) {
            $table->dropUnique('cash_sessions_idempotency_unique');
            $table->dropColumn(['idempotency_key', 'idempotency_fingerprint']);
        });
    }
};
