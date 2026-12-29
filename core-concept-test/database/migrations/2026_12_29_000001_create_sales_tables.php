<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('site_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('cash_session_id');
            $table->string('sale_number')->unique();
            $table->string('status')->default('completed');
            $table->decimal('total_amount', 12, 4);
            $table->string('currency', 3)->default('COP');
            $table->string('idempotency_key', 120);
            $table->string('idempotency_fingerprint', 64);
            $table->timestamp('completed_at');
            $table->timestamps();
            $table->unique(['organization_id', 'site_id', 'idempotency_key'], 'sales_idempotency_unique');
            $table->index(['organization_id', 'site_id', 'completed_at']);
        });

        Schema::create('sale_lines', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('site_id');
            $table->unsignedBigInteger('sale_id');
            $table->unsignedBigInteger('product_id');
            $table->string('product_sku_snapshot');
            $table->string('product_name_snapshot');
            $table->decimal('quantity', 12, 4);
            $table->decimal('unit_price', 12, 4);
            $table->decimal('line_total', 12, 4);
            $table->timestamps();
            $table->index(['organization_id', 'site_id', 'sale_id']);
        });

        Schema::create('sale_payments', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('site_id');
            $table->unsignedBigInteger('sale_id');
            $table->string('method');
            $table->decimal('amount', 12, 4);
            $table->string('currency', 3)->default('COP');
            $table->string('status')->default('captured');
            $table->string('provider_reference')->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'site_id', 'sale_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_payments');
        Schema::dropIfExists('sale_lines');
        Schema::dropIfExists('sales');
    }
};
