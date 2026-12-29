<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->string('brand')->nullable();
            $table->json('categories')->nullable();
            $table->string('tax_code', 40)->nullable();
            $table->decimal('tax_rate_percent', 5, 2)->nullable();
            $table->boolean('tax_included')->nullable();
            $table->decimal('low_stock_threshold', 12, 4)->nullable();
            $table->json('packaging_units')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn([
                'brand', 'categories', 'tax_code', 'tax_rate_percent',
                'tax_included', 'low_stock_threshold', 'packaging_units',
            ]);
        });
    }
};
