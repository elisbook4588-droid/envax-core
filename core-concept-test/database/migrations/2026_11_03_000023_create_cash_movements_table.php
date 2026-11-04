<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_movements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('site_id');
            $table->unsignedBigInteger('cash_session_id');
            $table->string('movement_type'); // income, expense
            $table->decimal('amount', 12, 4);
            $table->string('currency')->default('USD');
            $table->string('reference_document')->nullable(); // comprobante opcional
            $table->string('reference_type')->nullable();
            $table->text('description');
            $table->unsignedBigInteger('user_id');
            $table->timestamp('occurred_at');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'site_id', 'cash_session_id']);
            $table->index('movement_type');
            $table->index('occurred_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_movements');
    }
};
