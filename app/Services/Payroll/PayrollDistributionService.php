<?php

namespace App\Services\Payroll;

use App\Jobs\SendPayrollSlipEmail;
use App\Models\PayrollBatch;
use App\Models\PayrollBatchEmployee;
use App\Models\PayrollEmailLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PayrollDistributionService
{
    public function __construct(private PayrollAuditService $audit) {}

    /**
     * @return array<string, int>
     */
    public function summary(PayrollBatch $batch): array
    {
        $employees = $batch->employees()->get();

        $summary = [
            'total' => $employees->count(),
            'with_email' => 0,
            'without_email' => 0,
            'uploaded' => 0,
            'pending_slips' => 0,
            'missing_slips' => 0,
            'ready' => 0,
            'sent' => 0,
            'failed' => 0,
            'queued' => 0,
            'skipped' => 0,
            'not_sent' => 0,
        ];

        foreach ($employees as $employee) {
            if ($employee->hasValidEmail()) {
                $summary['with_email']++;
            } else {
                $summary['without_email']++;
            }

            if ($employee->hasSlip()) {
                $summary['uploaded']++;
            } elseif ($employee->hasValidEmail()) {
                $summary['missing_slips']++;
            } else {
                $summary['pending_slips']++;
            }

            if ($employee->isReadyForEmail()) {
                $summary['ready']++;
            }

            if ($employee->wasSent()) {
                $summary['sent']++;
            } elseif ($employee->email_status === PayrollBatchEmployee::EMAIL_FAILED) {
                $summary['failed']++;
            } elseif ($employee->email_status === PayrollBatchEmployee::EMAIL_QUEUED) {
                $summary['queued']++;
            } elseif ($employee->email_status === PayrollBatchEmployee::EMAIL_SKIPPED) {
                $summary['skipped']++;
            } elseif (in_array($employee->email_status, [PayrollBatchEmployee::EMAIL_DRAFT, PayrollBatchEmployee::EMAIL_READY], true)) {
                $summary['not_sent']++;
            }
        }

        return $summary;
    }

    /**
     * @return array{queued:int,skipped:int}
     */
    public function queueBatch(PayrollBatch $batch, int $actorId, bool $retryFailed = false): array
    {
        $this->ensureNotLocked($batch);

        $employees = $batch->employees()
            ->when($retryFailed, fn ($query) => $query->where('email_status', PayrollBatchEmployee::EMAIL_FAILED))
            ->when(! $retryFailed, fn ($query) => $query->whereIn('email_status', [
                PayrollBatchEmployee::EMAIL_DRAFT,
                PayrollBatchEmployee::EMAIL_READY,
                PayrollBatchEmployee::EMAIL_FAILED,
            ]))
            ->get();

        $queued = 0;
        $skipped = 0;
        $delaySeconds = max((int) config('payroll.send_delay_seconds'), 0);
        $queuedIndex = 0;

        foreach ($employees as $employee) {
            $log = DB::transaction(function () use ($batch, $employee, $actorId, $retryFailed): ?PayrollEmailLog {
                $lockedEmployee = PayrollBatchEmployee::query()
                    ->whereKey($employee->id)
                    ->lockForUpdate()
                    ->first();

                if ($lockedEmployee === null) {
                    return null;
                }

                if ($retryFailed && $lockedEmployee->email_status !== PayrollBatchEmployee::EMAIL_FAILED) {
                    return null;
                }

                if (! $lockedEmployee->isReadyForEmail() && $lockedEmployee->email_status !== PayrollBatchEmployee::EMAIL_FAILED) {
                    return null;
                }

                $lockedEmployee->update([
                    'email_status' => PayrollBatchEmployee::EMAIL_QUEUED,
                    'retry_count' => $retryFailed ? $lockedEmployee->retry_count + 1 : $lockedEmployee->retry_count,
                    'last_error' => null,
                    'updated_by' => $actorId,
                ]);

                return PayrollEmailLog::query()->create([
                    'payroll_batch_id' => $batch->id,
                    'payroll_batch_employee_id' => $lockedEmployee->id,
                    'recipient_email' => $lockedEmployee->employee_email,
                    'employee_name' => $lockedEmployee->employee_name,
                    'delivery_method' => $lockedEmployee->delivery_method,
                    'payroll_slip_reference' => $lockedEmployee->slipReference(),
                    'status' => PayrollBatchEmployee::EMAIL_QUEUED,
                    'retry_count' => $lockedEmployee->retry_count,
                    'created_by' => $actorId,
                    'updated_by' => $actorId,
                ]);
            });

            if ($log === null) {
                $skipped++;

                continue;
            }

            SendPayrollSlipEmail::dispatch($employee->id, $log->id)
                ->delay(now()->addSeconds($queuedIndex * $delaySeconds));

            $queuedIndex++;
            $queued++;
        }

        if ($queued > 0) {
            $batch->update([
                'status' => PayrollBatch::STATUS_IN_PROGRESS,
                'updated_by' => $actorId,
            ]);

            $this->audit->record(
                $batch->id,
                null,
                $retryFailed ? 'FAILED_EMAILS_RETRIED' : 'BULK_EMAIL_QUEUED',
                "{$queued} payroll email(s) queued for batch {$batch->batch_number}.",
                ['queued' => $queued, 'skipped' => $skipped],
                $actorId,
            );
        }

        return ['queued' => $queued, 'skipped' => $skipped];
    }

    public function queueSingle(PayrollBatchEmployee $employee, int $actorId): PayrollEmailLog
    {
        $batch = $employee->batch;
        $this->ensureNotLocked($batch);

        $log = DB::transaction(function () use ($employee, $batch, $actorId): PayrollEmailLog {
            $lockedEmployee = PayrollBatchEmployee::query()
                ->whereKey($employee->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedEmployee->hasValidEmail()) {
                throw ValidationException::withMessages([
                    'email' => ['Employee does not have a valid email address.'],
                ]);
            }

            if (! $lockedEmployee->hasSlip()) {
                throw ValidationException::withMessages([
                    'email' => ['Payroll slip is not available for this employee.'],
                ]);
            }

            if ($lockedEmployee->email_status === PayrollBatchEmployee::EMAIL_QUEUED) {
                throw ValidationException::withMessages([
                    'email' => ['This payroll slip is already queued.'],
                ]);
            }

            $isResend = $lockedEmployee->wasSent();

            $lockedEmployee->update([
                'email_status' => PayrollBatchEmployee::EMAIL_QUEUED,
                'email_status_original' => $isResend ? $lockedEmployee->email_status : $lockedEmployee->email_status_original,
                'retry_count' => $lockedEmployee->email_status === PayrollBatchEmployee::EMAIL_FAILED
                    ? $lockedEmployee->retry_count + 1
                    : $lockedEmployee->retry_count,
                'last_error' => null,
                'updated_by' => $actorId,
            ]);

            return PayrollEmailLog::query()->create([
                'payroll_batch_id' => $batch->id,
                'payroll_batch_employee_id' => $lockedEmployee->id,
                'recipient_email' => $lockedEmployee->employee_email,
                'employee_name' => $lockedEmployee->employee_name,
                'delivery_method' => $lockedEmployee->delivery_method,
                'payroll_slip_reference' => $lockedEmployee->slipReference(),
                'status' => PayrollBatchEmployee::EMAIL_QUEUED,
                'retry_count' => $lockedEmployee->retry_count,
                'created_by' => $actorId,
                'updated_by' => $actorId,
            ]);
        });

        SendPayrollSlipEmail::dispatch($employee->id, $log->id);

        $this->audit->record(
            $batch->id,
            $employee->id,
            'EMAIL_QUEUED',
            "Payroll email queued for {$employee->employee_name}.",
            ['is_resend' => $employee->wasSent()],
            $actorId,
        );

        return $log;
    }

    public function markSkipped(PayrollBatchEmployee $employee, int $actorId): PayrollBatchEmployee
    {
        $batch = $employee->batch;
        $this->ensureNotLocked($batch);

        $employee->update([
            'email_status' => PayrollBatchEmployee::EMAIL_SKIPPED,
            'updated_by' => $actorId,
        ]);

        $this->audit->record(
            $batch->id,
            $employee->id,
            'EMAIL_SKIPPED',
            "Payroll email skipped for {$employee->employee_name}.",
            [],
            $actorId,
        );

        return $employee->refresh();
    }

    public function refreshBatchStatus(PayrollBatch $batch): void
    {
        if ($batch->isLocked()) {
            return;
        }

        $hasQueued = $batch->employees()
            ->where('email_status', PayrollBatchEmployee::EMAIL_QUEUED)
            ->exists();

        if ($hasQueued) {
            return;
        }

        $hasPending = $batch->employees()
            ->whereIn('email_status', [PayrollBatchEmployee::EMAIL_DRAFT, PayrollBatchEmployee::EMAIL_READY])
            ->whereNotNull('employee_email')
            ->exists();

        if ($hasPending) {
            return;
        }

        $batch->update([
            'status' => PayrollBatch::STATUS_COMPLETED,
            'completed_at' => now(),
        ]);
    }

    private function ensureNotLocked(PayrollBatch $batch): void
    {
        if ($batch->isLocked()) {
            throw ValidationException::withMessages([
                'email' => ['This payroll batch is locked and cannot be modified.'],
            ]);
        }
    }
}
