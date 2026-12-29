<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_price_tiers', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('site_id');
            $table->unsignedBigInteger('product_id');
            $table->decimal('minimum_quantity', 12, 4);
            $table->decimal('unit_price', 12, 4);
            $table->string('currency', 3);
            $table->timestamp('active_from')->nullable();
            $table->timestamp('active_until')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['organization_id', 'site_id', 'product_id', 'currency', 'minimum_quantity'], 'product_price_tiers_unique');
            $table->index(['organization_id', 'site_id', 'product_id', 'currency', 'is_active']);
        });

        Schema::table('sale_lines', function (Blueprint $table): void {
            $table->unsignedBigInteger('price_tier_id')->nullable();
            $table->jsonb('pricing_snapshot')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('sale_lines', function (Blueprint $table): void {
            $table->dropColumn(['price_tier_id', 'pricing_snapshot']);
        });
        Schema::dropIfExists('product_price_tiers');
    }
};
