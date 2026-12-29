<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_expenses', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('site_id');
            $table->unsignedBigInteger('cash_session_id');
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->unsignedBigInteger('cash_movement_id')->nullable();
            $table->string('category', 100);
            $table->decimal('amount', 12, 4);
            $table->string('currency', 3)->default('USD');
            $table->string('description', 1000);
            $table->string('evidence')->nullable();
            $table->string('status', 32)->default('pending_review');
            $table->string('idempotency_key');
            $table->string('idempotency_fingerprint', 64);
            $table->string('approval_idempotency_key')->nullable();
            $table->string('approval_fingerprint', 64)->nullable();
            $table->timestamps();
            $table->unique(['organization_id', 'site_id', 'idempotency_key'], 'cash_expenses_idempotency_unique');
            $table->unique(['organization_id', 'site_id', 'approval_idempotency_key'], 'cash_expenses_approval_idempotency_unique');
            $table->index(['organization_id', 'site_id', 'status']);
            $table->index(['cash_session_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_expenses');
    }
};
