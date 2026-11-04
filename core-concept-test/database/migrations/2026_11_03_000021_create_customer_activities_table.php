<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_activities', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('customer_id'); // referencia a customers
            $table->string('activity_type'); // call, visit, email, meeting
            $table->text('summary')->nullable();
            $table->timestamp('occurred_at');
            $table->unsignedBigInteger('created_by'); // usuario de CRM
            $table->timestamps();

            $table->index(['organization_id', 'customer_id']);
            $table->index('occurred_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_activities');
    }
};
