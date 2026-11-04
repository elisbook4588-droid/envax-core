<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_sessions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('site_id');
            $table->unsignedBigInteger('user_id'); // cajero que abre la sesión
            $table->string('status')->default('open'); // open, closed
            $table->decimal('opening_amount', 12, 4)->default(0);
            $table->decimal('expected_amount', 12, 4)->default(0);
            $table->decimal('declared_amount', 12, 4)->nullable(); // conteo físico al cerrar
            $table->decimal('difference', 12, 4)->nullable();
            $table->timestamp('opened_at');
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'site_id', 'status']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_sessions');
    }
};
