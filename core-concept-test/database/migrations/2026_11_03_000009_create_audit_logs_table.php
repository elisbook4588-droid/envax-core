<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null');
            $table->string('action'); // ej: login, create, update, delete, approve
            $table->string('subject_type')->nullable(); // modelo afectado (polimórfico)
            $table->unsignedBigInteger('subject_id')->nullable(); // ID del sujeto sin FK cross-domain
            $table->string('subject_reference')->nullable(); // referencia externa estable
            $table->text('old_values')->nullable(); // JSON
            $table->text('new_values')->nullable(); // JSON
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->string('correlation_id')->nullable(); // para trazabilidad cross-domain
            $table->timestamp('created_at');
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->index(['organization_id', 'created_at']);
            $table->index(['user_id', 'created_at']);
            $table->index(['action', 'created_at']);
            $table->index('correlation_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
