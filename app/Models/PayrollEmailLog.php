<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PayrollEmailLog extends Model
{
    protected $fillable = [
        'payroll_batch_id',
        'payroll_batch_employee_id',
        'recipient_email',
        'employee_name',
        'delivery_method',
        'payroll_slip_reference',
        'status',
        'error_message',
        'retry_count',
        'message_reference',
        'sent_at',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
            'retry_count' => 'integer',
        ];
    }

    public function batch()
    {
        return $this->belongsTo(PayrollBatch::class, 'payroll_batch_id');
    }

    public function employee()
    {
        return $this->belongsTo(PayrollBatchEmployee::class, 'payroll_batch_employee_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
