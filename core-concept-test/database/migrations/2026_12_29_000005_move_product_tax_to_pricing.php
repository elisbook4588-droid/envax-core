<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_tax_rules', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('site_id');
            $table->unsignedBigInteger('product_id');
            $table->string('tax_code', 40);
            $table->decimal('tax_rate_percent', 5, 2);
            $table->boolean('tax_included');
            $table->timestamps();
            $table->unique(['organization_id', 'site_id', 'product_id'], 'product_tax_rules_scope_unique');
            $table->index(['organization_id', 'site_id', 'tax_code']);
        });

        DB::table('products')->whereNotNull('tax_code')->orderBy('id')->get()->each(function (object $product): void {
            DB::table('product_tax_rules')->insert([
                'organization_id' => $product->organization_id,
                'site_id' => $product->site_id,
                'product_id' => $product->id,
                'tax_code' => $product->tax_code,
                'tax_rate_percent' => $product->tax_rate_percent ?? 0,
                'tax_included' => $product->tax_included ?? false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn(['tax_code', 'tax_rate_percent', 'tax_included']);
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->string('tax_code', 40)->nullable();
            $table->decimal('tax_rate_percent', 5, 2)->nullable();
            $table->boolean('tax_included')->nullable();
        });

        DB::table('product_tax_rules')->orderBy('id')->get()->each(function (object $rule): void {
            DB::table('products')->where('id', $rule->product_id)
                ->where('organization_id', $rule->organization_id)->where('site_id', $rule->site_id)
                ->update([
                    'tax_code' => $rule->tax_code,
                    'tax_rate_percent' => $rule->tax_rate_percent,
                    'tax_included' => $rule->tax_included,
                ]);
        });

        Schema::dropIfExists('product_tax_rules');
    }
};
