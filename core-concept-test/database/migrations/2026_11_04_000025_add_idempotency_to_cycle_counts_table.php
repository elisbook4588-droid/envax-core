<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cycle_counts', function (Blueprint $table) {
            // Nullable para permitir migrar instalaciones con conteos históricos.
            // Los nuevos registros son obligatorios en el caso de uso y el controlador.
            $table->string('device_id', 128)->nullable()->after('created_by');
            $table->string('idempotency_key', 128)->nullable()->after('device_id');
            $table->unique(['created_by', 'device_id', 'idempotency_key'], 'cycle_counts_idempotency_unique');
        });
    }

    public function down(): void
    {
        Schema::table('cycle_counts', function (Blueprint $table) {
            $table->dropUnique('cycle_counts_idempotency_unique');
            $table->dropColumn(['device_id', 'idempotency_key']);
        });
    }
};
