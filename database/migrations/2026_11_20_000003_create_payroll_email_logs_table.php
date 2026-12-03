<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_email_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_batch_id')->constrained('payroll_batches')->cascadeOnDelete();
            $table->foreignId('payroll_batch_employee_id')->constrained('payroll_batch_employees')->cascadeOnDelete();
            $table->string('recipient_email')->nullable();
            $table->string('employee_name');
            $table->string('delivery_method');
            $table->string('payroll_slip_reference')->nullable();
            $table->string('status');
            $table->text('error_message')->nullable();
            $table->unsignedInteger('retry_count')->default(0);
            $table->string('message_reference')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['payroll_batch_id', 'status']);
            $table->index(['payroll_batch_employee_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_email_logs');
    }
};
