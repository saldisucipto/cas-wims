<?php

namespace App\Services\Payroll;

use App\Models\PayrollBatch;
use App\Models\PayrollBatchEmployee;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PayrollSlipStorageService
{
    public function __construct(private PayrollAuditService $audit) {}

    public function store(PayrollBatch $batch, PayrollBatchEmployee $employee, UploadedFile $file, int $actorId): PayrollBatchEmployee
    {
        $this->ensureEmployeeBelongsToBatch($batch, $employee);
        $this->ensureNotLocked($batch);

        $extension = strtolower($file->getClientOriginalExtension());

        if ($extension !== 'pdf') {
            throw ValidationException::withMessages([
                'payroll_slip' => ['Payroll slip must be a PDF file.'],
            ]);
        }

        if ($file->getMimeType() !== 'application/pdf') {
            throw ValidationException::withMessages([
                'payroll_slip' => ['Payroll slip must be a valid PDF file.'],
            ]);
        }

        $this->deleteStoredFile($employee);

        $directory = trim((string) config('payroll.directory'), '/').'/'.$batch->batch_number;
        $path = $file->storeAs($directory, Str::uuid()->toString().'.pdf', [
            'disk' => config('payroll.disk'),
        ]);

        if (! is_string($path)) {
            throw ValidationException::withMessages([
                'payroll_slip' => ['Unable to store the payroll slip file.'],
            ]);
        }

        $employee->update([
            'payroll_slip_path' => $path,
            'payroll_slip_original_name' => $file->getClientOriginalName(),
            'payroll_slip_size' => $file->getSize(),
            'delivery_method' => PayrollBatchEmployee::METHOD_ATTACHMENT,
            'file_status' => PayrollBatchEmployee::FILE_UPLOADED,
            'email_status' => $this->nextEmailStatus($employee),
            'updated_by' => $actorId,
        ]);

        $this->audit->record(
            $batch->id,
            $employee->id,
            'SLIP_UPLOADED',
            "Uploaded payroll slip for {$employee->employee_name}.",
            ['file' => $file->getClientOriginalName()],
            $actorId,
        );

        return $employee->refresh();
    }

    public function updateGoogleDriveLink(PayrollBatch $batch, PayrollBatchEmployee $employee, ?string $url, int $actorId): PayrollBatchEmployee
    {
        $this->ensureEmployeeBelongsToBatch($batch, $employee);
        $this->ensureNotLocked($batch);

        $url = $url !== null ? trim($url) : null;

        if ($url === '' || $url === null) {
            throw ValidationException::withMessages([
                'google_drive_url' => ['Google Drive link is required.'],
            ]);
        }

        if (! PayrollBatchEmployee::isValidGoogleDriveUrlStatic($url)) {
            throw ValidationException::withMessages([
                'google_drive_url' => ['Google Drive link must be a valid drive.google.com or docs.google.com URL.'],
            ]);
        }

        $this->deleteStoredFile($employee);

        $employee->update([
            'google_drive_url' => $url,
            'delivery_method' => PayrollBatchEmployee::METHOD_GOOGLE_DRIVE,
            'payroll_slip_path' => null,
            'payroll_slip_original_name' => null,
            'payroll_slip_size' => null,
            'file_status' => PayrollBatchEmployee::FILE_UPLOADED,
            'email_status' => $this->nextEmailStatus($employee),
            'updated_by' => $actorId,
        ]);

        $this->audit->record(
            $batch->id,
            $employee->id,
            'DRIVE_LINK_UPDATED',
            "Updated Google Drive link for {$employee->employee_name}.",
            ['url' => $url],
            $actorId,
        );

        return $employee->refresh();
    }

    public function removeSlip(PayrollBatch $batch, PayrollBatchEmployee $employee, int $actorId): PayrollBatchEmployee
    {
        $this->ensureEmployeeBelongsToBatch($batch, $employee);
        $this->ensureNotLocked($batch);

        $this->deleteStoredFile($employee);

        $employee->update([
            'payroll_slip_path' => null,
            'payroll_slip_original_name' => null,
            'payroll_slip_size' => null,
            'google_drive_url' => null,
            'file_status' => PayrollBatchEmployee::FILE_MISSING,
            'email_status' => $employee->wasSent() ? $employee->email_status : PayrollBatchEmployee::EMAIL_DRAFT,
            'updated_by' => $actorId,
        ]);

        $this->audit->record(
            $batch->id,
            $employee->id,
            'SLIP_DELETED',
            "Deleted payroll slip for {$employee->employee_name}.",
            [],
            $actorId,
        );

        return $employee->refresh();
    }

    public function download(PayrollBatchEmployee $employee): StreamedResponse
    {
        return $this->stream($employee, 'attachment');
    }

    public function preview(PayrollBatchEmployee $employee): StreamedResponse
    {
        return $this->stream($employee, 'inline');
    }

    private function stream(PayrollBatchEmployee $employee, string $disposition): StreamedResponse
    {
        if ($employee->payroll_slip_path === null) {
            abort(404, 'Payroll slip file not found.');
        }

        $disk = Storage::disk((string) config('payroll.disk'));

        if (! $disk->exists($employee->payroll_slip_path)) {
            abort(404, 'Payroll slip file not found.');
        }

        $filename = $employee->payroll_slip_original_name ?: 'payroll-slip.pdf';

        return $disk->response($employee->payroll_slip_path, $filename, [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ], $disposition);
    }

    private function deleteStoredFile(PayrollBatchEmployee $employee): void
    {
        if ($employee->payroll_slip_path === null) {
            return;
        }

        $disk = Storage::disk((string) config('payroll.disk'));

        if ($disk->exists($employee->payroll_slip_path)) {
            $disk->delete($employee->payroll_slip_path);
        }
    }

    private function nextEmailStatus(PayrollBatchEmployee $employee): string
    {
        return $employee->wasSent()
            ? $employee->email_status
            : PayrollBatchEmployee::EMAIL_READY;
    }

    private function ensureEmployeeBelongsToBatch(PayrollBatch $batch, PayrollBatchEmployee $employee): void
    {
        if ($employee->payroll_batch_id !== $batch->id) {
            abort(404);
        }
    }

    private function ensureNotLocked(PayrollBatch $batch): void
    {
        if ($batch->isLocked()) {
            throw ValidationException::withMessages([
                'payroll_slip' => ['This payroll batch is locked and cannot be modified.'],
            ]);
        }
    }
}
