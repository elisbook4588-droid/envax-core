<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('site_id');
            $table->string('sku');
            $table->string('name');
            $table->string('external_trade_item_id')->nullable(); // GTIN mapeado, no SKU obligatorio
            $table->string('uom')->default('UN'); // unidad de medida
            $table->decimal('cost', 12, 4)->default(0); // solo referencia, valoración es de ERP
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['organization_id', 'site_id', 'sku']);
            $table->index(['organization_id', 'site_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
