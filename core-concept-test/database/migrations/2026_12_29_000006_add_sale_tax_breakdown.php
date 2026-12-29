<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table): void {
            $table->decimal('subtotal_amount', 12, 4)->default(0);
            $table->decimal('tax_total', 12, 4)->default(0);
        });
        Schema::table('sale_lines', function (Blueprint $table): void {
            $table->string('tax_code', 40)->nullable();
            $table->decimal('tax_rate_percent', 5, 2)->nullable();
            $table->boolean('tax_included')->nullable();
            $table->decimal('taxable_amount', 12, 4)->default(0);
            $table->decimal('tax_amount', 12, 4)->default(0);
        });
        DB::table('sales')->update(['subtotal_amount' => DB::raw('total_amount')]);
        DB::table('sale_lines')->update(['taxable_amount' => DB::raw('line_total')]);
    }

    public function down(): void
    {
        Schema::table('sale_lines', function (Blueprint $table): void {
            $table->dropColumn(['tax_code', 'tax_rate_percent', 'tax_included', 'taxable_amount', 'tax_amount']);
        });
        Schema::table('sales', function (Blueprint $table): void {
            $table->dropColumn(['subtotal_amount', 'tax_total']);
        });
    }
};
