<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('site_id');
            $table->string('order_number')->unique();
            $table->unsignedBigInteger('customer_id'); // referencia suelta a CRM customers (no FK cross-domain)
            $table->string('status')->default('draft'); // draft, confirmed, in_preparation, cancelled
            $table->decimal('total_amount', 12, 4)->default(0);
            $table->string('currency')->default('USD');
            $table->text('conditions_snapshot')->nullable(); // snapshot de condiciones al aceptar
            $table->timestamp('released_at')->nullable(); // demanda liberada a WMS
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'site_id', 'status']);
            $table->index('customer_id');
            $table->index('order_number');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
