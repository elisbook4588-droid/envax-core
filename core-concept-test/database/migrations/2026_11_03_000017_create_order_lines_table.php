<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_lines', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('site_id');
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('product_id'); // referencia suelta a Warehouse products
            $table->string('product_sku_snapshot'); // snapshot del SKU al momento del pedido
            $table->decimal('quantity_ordered', 12, 4);
            $table->decimal('quantity_fulfilled', 12, 4)->default(0);
            $table->decimal('quantity_remaining', 12, 4);
            $table->decimal('unit_price', 12, 4);
            $table->string('status')->default('pending'); // pending, fulfilled, partially_fulfilled, cancelled
            $table->timestamps();

            $table->index(['organization_id', 'site_id', 'order_id']);
            $table->index('product_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_lines');
    }
};
