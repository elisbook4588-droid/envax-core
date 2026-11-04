<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('site_id');
            $table->unsignedBigInteger('product_id');
            $table->string('movement_type'); // receipt, issue, transfer, adjustment, count
            $table->decimal('quantity', 12, 4);
            $table->string('from_location')->nullable();
            $table->string('to_location')->nullable();
            $table->string('lot_serial')->nullable();
            $table->string('reference_document')->nullable(); // orden, pedido, etc.
            $table->string('reference_type')->nullable(); // order, receipt, count, etc.
            $table->unsignedBigInteger('operator_id'); // usuario que ejecutó
            $table->text('evidence')->nullable(); // JSON con escaneo, foto, etc.
            $table->timestamp('confirmed_at');
            $table->timestamps();

            $table->index(['organization_id', 'site_id', 'product_id']);
            $table->index(['organization_id', 'site_id', 'confirmed_at']);
            $table->index('movement_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
