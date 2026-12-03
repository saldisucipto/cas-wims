<?php

namespace App\Services\Payroll;

use App\Models\PayrollAuditLog;
use Illuminate\Support\Facades\Auth;

class PayrollAuditService
{
    /**
     * @param  array<string, mixed>|null  $metadata
     */
    public function record(
        ?int $batchId,
        ?int $employeeId,
        string $action,
        string $description,
        ?array $metadata = null,
        ?int $actorId = null,
    ): PayrollAuditLog {
        return PayrollAuditLog::query()->create([
            'payroll_batch_id' => $batchId,
            'payroll_batch_employee_id' => $employeeId,
            'action' => $action,
            'description' => $description,
            'metadata' => $metadata,
            'actor_id' => $actorId ?? Auth::id(),
        ]);
    }
}
