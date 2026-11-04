<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_counts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('site_id');
            $table->unsignedBigInteger('cash_session_id');
            $table->unsignedBigInteger('counted_by');
            $table->decimal('declared_amount', 12, 4);
            $table->decimal('expected_amount', 12, 4);
            $table->decimal('difference', 12, 4);
            $table->string('status')->default('pending_review'); // pending_review, approved, rejected
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('evidence')->nullable(); // foto del conteo, etc.
            $table->timestamps();

            $table->index(['organization_id', 'site_id', 'cash_session_id']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_counts');
    }
};
