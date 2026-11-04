<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cycle_count_lines', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('site_id');
            $table->unsignedBigInteger('cycle_count_id');
            $table->unsignedBigInteger('product_id');
            $table->string('location');
            $table->string('lot_serial')->nullable();
            $table->decimal('system_quantity', 12, 4)->default(0);
            $table->decimal('counted_quantity', 12, 4)->default(0);
            $table->decimal('difference', 12, 4)->default(0); // evidencia, no ajusta saldo automáticamente
            $table->text('evidence')->nullable(); // foto, escaneo, operador
            $table->timestamps();

            $table->unique(['cycle_count_id', 'product_id', 'location', 'lot_serial']);
            $table->index(['organization_id', 'site_id', 'cycle_count_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cycle_count_lines');
    }
};
