<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $table): void {
            $table->id(); $table->unsignedBigInteger('organization_id'); $table->string('supplier_number', 80); $table->string('name'); $table->boolean('is_active')->default(true); $table->timestamps();
            $table->unique(['organization_id', 'supplier_number']);
        });
        Schema::create('purchase_orders', function (Blueprint $table): void {
            $table->id(); $table->unsignedBigInteger('organization_id'); $table->unsignedBigInteger('site_id'); $table->unsignedBigInteger('supplier_id'); $table->unsignedBigInteger('user_id'); $table->string('purchase_number', 80)->unique(); $table->string('status', 30)->default('open'); $table->string('currency', 3)->default('COP'); $table->string('idempotency_key', 120); $table->string('idempotency_fingerprint', 64); $table->timestamps();
            $table->unique(['organization_id', 'site_id', 'idempotency_key'], 'purchase_order_idempotency_unique');
        });
        Schema::create('purchase_order_lines', function (Blueprint $table): void {
            $table->id(); $table->unsignedBigInteger('organization_id'); $table->unsignedBigInteger('site_id'); $table->unsignedBigInteger('purchase_order_id'); $table->unsignedBigInteger('product_id'); $table->string('product_sku_snapshot'); $table->string('product_name_snapshot'); $table->decimal('quantity_ordered', 12, 4); $table->decimal('quantity_received', 12, 4)->default(0); $table->decimal('unit_cost', 12, 4); $table->timestamps();
            $table->index(['organization_id', 'site_id', 'purchase_order_id']);
        });
        Schema::create('purchase_receipts', function (Blueprint $table): void {
            $table->id(); $table->unsignedBigInteger('organization_id'); $table->unsignedBigInteger('site_id'); $table->unsignedBigInteger('purchase_order_id'); $table->unsignedBigInteger('user_id'); $table->string('receipt_number', 80)->unique(); $table->string('idempotency_key', 120); $table->string('idempotency_fingerprint', 64); $table->timestamp('received_at'); $table->timestamps();
            $table->unique(['organization_id', 'site_id', 'idempotency_key'], 'purchase_receipt_idempotency_unique');
        });
        Schema::create('purchase_receipt_lines', function (Blueprint $table): void {
            $table->id(); $table->unsignedBigInteger('purchase_receipt_id'); $table->unsignedBigInteger('purchase_order_line_id'); $table->unsignedBigInteger('product_id'); $table->decimal('quantity', 12, 4); $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_receipt_lines'); Schema::dropIfExists('purchase_receipts'); Schema::dropIfExists('purchase_order_lines'); Schema::dropIfExists('purchase_orders'); Schema::dropIfExists('suppliers');
    }
};
