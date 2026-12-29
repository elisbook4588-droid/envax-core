<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cash_sessions', function (Blueprint $table): void {
            $table->char('currency', 3)->default('COP');
        });

        Schema::table('cash_counts', function (Blueprint $table): void {
            $table->json('denominations')->nullable();
        });

        Schema::table('cash_expenses', function (Blueprint $table): void {
            $table->string('support_path')->nullable();
        });

        Schema::create('cash_handoffs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('site_id');
            $table->unsignedBigInteger('cash_session_id');
            $table->unsignedBigInteger('from_user_id');
            $table->unsignedBigInteger('to_user_id');
            $table->decimal('expected_amount', 12, 4);
            $table->decimal('declared_amount', 12, 4);
            $table->decimal('difference', 12, 4);
            $table->json('denominations');
            $table->text('note')->nullable();
            $table->string('status', 32);
            $table->string('idempotency_key', 120);
            $table->string('idempotency_fingerprint', 64);
            $table->timestamps();
            $table->unique(['organization_id', 'site_id', 'idempotency_key'], 'cash_handoffs_idempotency_unique');
            $table->index(['cash_session_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_handoffs');
        Schema::table('cash_expenses', fn (Blueprint $table) => $table->dropColumn('support_path'));
        Schema::table('cash_counts', fn (Blueprint $table) => $table->dropColumn('denominations'));
        Schema::table('cash_sessions', fn (Blueprint $table) => $table->dropColumn('currency'));
    }
};
