<?php

namespace App\Jobs;

use App\Mail\PayrollSlipMail;
use App\Models\PayrollBatchEmployee;
use App\Models\PayrollEmailLog;
use App\Services\Payroll\PayrollDistributionService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class SendPayrollSlipEmail implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $backoff = 30;

    public function __construct(
        public int $payrollBatchEmployeeId,
        public int $payrollEmailLogId,
    ) {}

    public function uniqueId(): string
    {
        return 'payroll-slip-'.$this->payrollBatchEmployeeId.'-'.$this->payrollEmailLogId;
    }

    /**
     * @return array<int, object>
     */
    public function middleware(): array
    {
        return [
            (new WithoutOverlapping('payroll-employee-'.$this->payrollBatchEmployeeId))->expireAfter(300),
        ];
    }

    public function handle(PayrollDistributionService $distribution): void
    {
        $employee = PayrollBatchEmployee::query()->with('batch')->find($this->payrollBatchEmployeeId);
        $log = PayrollEmailLog::query()->find($this->payrollEmailLogId);

        if ($employee === null || $log === null) {
            return;
        }

        if ($employee->email_status !== PayrollBatchEmployee::EMAIL_QUEUED) {
            return;
        }

        if (! $employee->hasValidEmail()) {
            $this->markSkipped($employee, $log, 'Employee does not have a valid email address.');

            return;
        }

        if (! $employee->hasSlip()) {
            $this->markSkipped($employee, $log, 'Payroll slip is not available.');

            return;
        }

        try {
            $mailable = new PayrollSlipMail($employee->batch, $employee);

            if ($employee->delivery_method === PayrollBatchEmployee::METHOD_ATTACHMENT) {
                $contents = Storage::disk((string) config('payroll.disk'))->get((string) $employee->payroll_slip_path);

                if ($contents === null) {
                    throw new \RuntimeException('Payroll slip file could not be read from storage.');
                }

                $mailable->attachData(
                    $contents,
                    $employee->payroll_slip_original_name ?: 'payroll-slip.pdf',
                    ['mime' => 'application/pdf'],
                );
            }

            Mail::to($employee->employee_email)->send($mailable);

            $wasResent = in_array($employee->email_status_original, [
                PayrollBatchEmployee::EMAIL_SENT,
                PayrollBatchEmployee::EMAIL_RESENT,
            ], true);

            $employee->update([
                'email_status' => $wasResent ? PayrollBatchEmployee::EMAIL_RESENT : PayrollBatchEmployee::EMAIL_SENT,
                'sent_at' => now(),
                'last_error' => null,
            ]);

            $log->update([
                'status' => $employee->email_status,
                'message_reference' => (string) Str::uuid(),
                'sent_at' => now(),
                'error_message' => null,
            ]);
        } catch (Throwable $exception) {
            $employee->update([
                'email_status' => PayrollBatchEmployee::EMAIL_FAILED,
                'last_error' => Str::limit($exception->getMessage(), 900),
            ]);

            $log->update([
                'status' => PayrollBatchEmployee::EMAIL_FAILED,
                'error_message' => Str::limit($exception->getMessage(), 900),
            ]);

            throw $exception;
        } finally {
            $distribution->refreshBatchStatus($employee->batch);
        }
    }

    private function markSkipped(PayrollBatchEmployee $employee, PayrollEmailLog $log, string $reason): void
    {
        $employee->update([
            'email_status' => PayrollBatchEmployee::EMAIL_SKIPPED,
            'last_error' => $reason,
        ]);

        $log->update([
            'status' => PayrollBatchEmployee::EMAIL_SKIPPED,
            'error_message' => $reason,
        ]);
    }
}
