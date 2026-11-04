<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_balances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('site_id');
            $table->unsignedBigInteger('product_id'); // referencia suelta a products (no FK cross-domain)
            $table->string('location'); // ubicación dentro del almacén
            $table->string('lot_serial')->nullable();
            $table->decimal('quantity_on_hand', 12, 4)->default(0);
            $table->decimal('quantity_reserved', 12, 4)->default(0);
            $table->decimal('quantity_available', 12, 4)->default(0);
            $table->decimal('quantity_blocked', 12, 4)->default(0);
            $table->decimal('quantity_in_quarantine', 12, 4)->default(0);
            $table->timestamps();

            $table->unique(['organization_id', 'site_id', 'product_id', 'location', 'lot_serial']);
            $table->index(['organization_id', 'site_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_balances');
    }
};
