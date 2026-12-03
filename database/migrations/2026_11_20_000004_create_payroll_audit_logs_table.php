<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_batch_id')->nullable()->constrained('payroll_batches')->cascadeOnDelete();
            $table->foreignId('payroll_batch_employee_id')->nullable()->constrained('payroll_batch_employees')->nullOnDelete();
            $table->string('action');
            $table->string('description');
            $table->json('metadata')->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['payroll_batch_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_audit_logs');
    }
};
