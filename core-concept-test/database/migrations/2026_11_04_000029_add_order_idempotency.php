<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('idempotency_key')->nullable();
            $table->string('idempotency_fingerprint', 64)->nullable();
            $table->unique(['organization_id', 'idempotency_key'], 'orders_idempotency_unique');
        });
        Schema::table('order_status_history', function (Blueprint $table) {
            $table->string('operation')->nullable();
            $table->string('idempotency_key')->nullable();
            $table->string('idempotency_fingerprint', 64)->nullable();
            $table->unique(['order_id', 'operation', 'idempotency_key'], 'order_status_idempotency_unique');
        });
    }

    public function down(): void
    {
        Schema::table('order_status_history', function (Blueprint $table) {
            $table->dropUnique('order_status_idempotency_unique');
            $table->dropColumn(['operation', 'idempotency_key', 'idempotency_fingerprint']);
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique('orders_idempotency_unique');
            $table->dropColumn(['idempotency_key', 'idempotency_fingerprint']);
        });
    }
};
