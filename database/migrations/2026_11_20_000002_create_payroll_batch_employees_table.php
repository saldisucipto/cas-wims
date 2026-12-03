<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_batch_employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_batch_id')->constrained('payroll_batches')->cascadeOnDelete();
            $table->foreignId('daily_worker_id')->nullable()->constrained('daily_workers')->nullOnDelete();
            $table->string('employee_name');
            $table->string('employee_email')->nullable();
            $table->string('email_validation_status')->default('MISSING');
            $table->string('delivery_method')->default('attachment');
            $table->string('payroll_slip_path')->nullable();
            $table->string('payroll_slip_original_name')->nullable();
            $table->unsignedBigInteger('payroll_slip_size')->nullable();
            $table->string('google_drive_url')->nullable();
            $table->string('file_status')->default('PENDING');
            $table->string('email_status')->default('DRAFT');
            $table->string('email_status_original')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->unsignedInteger('retry_count')->default(0);
            $table->text('last_error')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['payroll_batch_id', 'employee_name']);
            $table->index(['payroll_batch_id', 'email_status']);
            $table->index(['payroll_batch_id', 'file_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_batch_employees');
    }
};
