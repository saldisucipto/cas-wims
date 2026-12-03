<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PayrollBatch extends Model
{
    public const STATUS_DRAFT = 'DRAFT';

    public const STATUS_IN_PROGRESS = 'IN_PROGRESS';

    public const STATUS_COMPLETED = 'COMPLETED';

    public const STATUS_LOCKED = 'LOCKED';

    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_IN_PROGRESS,
        self::STATUS_COMPLETED,
        self::STATUS_LOCKED,
    ];

    public const TYPES = ['Weekly', 'Biweekly', 'Monthly'];

    protected $fillable = [
        'batch_number',
        'payroll_period_start',
        'payroll_period_end',
        'payroll_type',
        'description',
        'status',
        'created_by',
        'updated_by',
        'locked_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'payroll_period_start' => 'date',
            'payroll_period_end' => 'date',
            'locked_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function employees()
    {
        return $this->hasMany(PayrollBatchEmployee::class);
    }

    public function emailLogs()
    {
        return $this->hasMany(PayrollEmailLog::class);
    }

    public function auditLogs()
    {
        return $this->hasMany(PayrollAuditLog::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function isLocked(): bool
    {
        return $this->status === self::STATUS_LOCKED || $this->locked_at !== null;
    }

    public function periodLabel(): string
    {
        return $this->payroll_period_start->format('d M Y').' - '.$this->payroll_period_end->format('d M Y');
    }

    public function emailSubject(): string
    {
        return 'Payroll Slip - '.$this->periodLabel();
    }
}
