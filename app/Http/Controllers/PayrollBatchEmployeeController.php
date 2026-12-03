<?php

namespace App\Http\Controllers;

use App\Models\PayrollBatch;
use App\Models\PayrollBatchEmployee;
use App\Services\Payroll\PayrollAuditService;
use App\Services\Payroll\PayrollDistributionService;
use App\Services\Payroll\PayrollImportService;
use App\Services\Payroll\PayrollSlipStorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\ValidationException;

class PayrollBatchEmployeeController extends Controller
{
    public function __construct(
        private PayrollImportService $import,
        private PayrollSlipStorageService $storage,
        private PayrollDistributionService $distribution,
        private PayrollAuditService $audit,
    ) {}

    public function previewImport(Request $request, PayrollBatch $payrollBatch)
    {
        if ($redirect = $this->ensureAdmin()) {
            return $redirect;
        }

        $this->ensureNotLocked($payrollBatch);

        $data = $request->validate([
            'file' => ['required', File::types(['xlsx', 'csv'])->max('5mb')],
        ]);

        $rows = $this->import->parse($data['file']);

        session()->put('payroll_import_'.$payrollBatch->id, $rows);

        return redirect()->route('administration.payroll.employees.import.preview', $payrollBatch);
    }

    public function showImportPreview(PayrollBatch $payrollBatch)
    {
        if ($redirect = $this->ensureAdmin()) {
            return $redirect;
        }

        $rows = session('payroll_import_'.$payrollBatch->id);

        if (! is_array($rows) || $rows === []) {
            return redirect()
                ->route('administration.payroll.batches.show', $payrollBatch)
                ->with('error', 'No import file is pending. Upload an Excel file first.');
        }

        $preview = $this->import->preview($payrollBatch, $rows);

        return view('administration.payroll.import-preview', [
            'batch' => $payrollBatch,
            'preview' => $preview,
            'includedCount' => collect($preview)->where('included', true)->count(),
            'invalidEmailCount' => collect($preview)->where('email_status', PayrollBatchEmployee::EMAIL_INVALID)->count(),
            'withoutEmailCount' => collect($preview)->where('email_status', PayrollBatchEmployee::EMAIL_MISSING)->count(),
        ]);
    }

    public function confirmImport(PayrollBatch $payrollBatch)
    {
        if ($redirect = $this->ensureAdmin()) {
            return $redirect;
        }

        $this->ensureNotLocked($payrollBatch);

        $rows = session('payroll_import_'.$payrollBatch->id);

        if (! is_array($rows) || $rows === []) {
            return redirect()
                ->route('administration.payroll.batches.show', $payrollBatch)
                ->with('error', 'No import file is pending. Upload an Excel file first.');
        }

        try {
            $summary = $this->import->commit($payrollBatch, $rows, (int) Auth::id());
        } catch (ValidationException $exception) {
            return redirect()
                ->route('administration.payroll.batches.show', $payrollBatch)
                ->with('error', $exception->getMessage());
        }

        session()->forget('payroll_import_'.$payrollBatch->id);

        return redirect()
            ->route('administration.payroll.batches.show', $payrollBatch)
            ->with('success', "Import completed. {$summary['created']} employee(s) added, {$summary['skipped']} skipped, {$summary['without_email']} without email, {$summary['invalid_email']} invalid email.");
    }

    public function cancelImport(PayrollBatch $payrollBatch)
    {
        if ($redirect = $this->ensureAdmin()) {
            return $redirect;
        }

        session()->forget('payroll_import_'.$payrollBatch->id);

        return redirect()
            ->route('administration.payroll.batches.show', $payrollBatch)
            ->with('error', 'Import cancelled. No data was changed.');
    }

    public function updateEmail(Request $request, PayrollBatch $payrollBatch, PayrollBatchEmployee $payrollBatchEmployee)
    {
        if ($redirect = $this->ensureAdmin()) {
            return $redirect;
        }

        $this->ensureEmployeeBelongsToBatch($payrollBatch, $payrollBatchEmployee);
        $this->ensureNotLocked($payrollBatch);

        $data = $request->validate([
            'employee_email' => ['nullable', 'string', 'email', 'max:255'],
        ]);

        $email = $data['employee_email'] !== null ? strtolower(trim($data['employee_email'])) : null;

        $status = PayrollBatchEmployee::EMAIL_MISSING;

        if ($email !== null && $email !== '') {
            $status = filter_var($email, FILTER_VALIDATE_EMAIL) !== false
                ? PayrollBatchEmployee::EMAIL_VALID
                : PayrollBatchEmployee::EMAIL_INVALID;
        }

        $employee = $payrollBatchEmployee;
        $employee->employee_email = $email !== '' ? $email : null;
        $employee->email_validation_status = $status;
        $employee->updated_by = Auth::id();

        if (! $employee->wasSent() && $employee->email_status !== PayrollBatchEmployee::EMAIL_QUEUED) {
            $employee->email_status = $employee->hasValidEmail() && $employee->hasSlip()
                ? PayrollBatchEmployee::EMAIL_READY
                : PayrollBatchEmployee::EMAIL_DRAFT;
        }

        $employee->save();

        $this->audit->record(
            $payrollBatch->id,
            $employee->id,
            'EMAIL_UPDATED',
            "Updated email address for {$employee->employee_name}.",
            ['email' => $employee->employee_email, 'validation' => $status],
        );

        return back()->with('success', 'Employee email updated.');
    }

    public function updateDelivery(Request $request, PayrollBatch $payrollBatch, PayrollBatchEmployee $payrollBatchEmployee)
    {
        if ($redirect = $this->ensureAdmin()) {
            return $redirect;
        }

        $this->ensureEmployeeBelongsToBatch($payrollBatch, $payrollBatchEmployee);
        $this->ensureNotLocked($payrollBatch);

        $data = $request->validate([
            'delivery_method' => ['required', 'in:'.implode(',', PayrollBatchEmployee::METHODS)],
            'google_drive_url' => ['nullable', 'string', 'max:2048', 'required_if:delivery_method,google_drive'],
        ]);

        if ($data['delivery_method'] === PayrollBatchEmployee::METHOD_GOOGLE_DRIVE) {
            $this->storage->updateGoogleDriveLink(
                $payrollBatch,
                $payrollBatchEmployee,
                $data['google_drive_url'] ?? null,
                (int) Auth::id(),
            );

            return back()->with('success', 'Google Drive delivery method saved.');
        }

        if ($payrollBatchEmployee->payroll_slip_path === null) {
            throw ValidationException::withMessages([
                'delivery_method' => ['Upload a PDF payroll slip before selecting PDF attachment delivery.'],
            ]);
        }

        $payrollBatchEmployee->update([
            'delivery_method' => PayrollBatchEmployee::METHOD_ATTACHMENT,
            'file_status' => PayrollBatchEmployee::FILE_UPLOADED,
            'email_status' => $payrollBatchEmployee->wasSent()
                ? $payrollBatchEmployee->email_status
                : PayrollBatchEmployee::EMAIL_READY,
            'updated_by' => Auth::id(),
        ]);

        $this->audit->record(
            $payrollBatch->id,
            $payrollBatchEmployee->id,
            'DELIVERY_METHOD_UPDATED',
            "Delivery method set to PDF attachment for {$payrollBatchEmployee->employee_name}.",
        );

        return back()->with('success', 'Delivery method saved.');
    }

    public function uploadSlip(Request $request, PayrollBatch $payrollBatch, PayrollBatchEmployee $payrollBatchEmployee)
    {
        if ($redirect = $this->ensureAdmin()) {
            return $redirect;
        }

        $this->ensureEmployeeBelongsToBatch($payrollBatch, $payrollBatchEmployee);
        $this->ensureNotLocked($payrollBatch);

        $request->validate([
            'payroll_slip' => [
                'required',
                File::types(['pdf'])->max((int) config('payroll.max_file_size_kb')),
            ],
        ]);

        $this->storage->store(
            $payrollBatch,
            $payrollBatchEmployee,
            $request->file('payroll_slip'),
            (int) Auth::id(),
        );

        return back()->with('success', 'Payroll slip uploaded.');
    }

    public function deleteSlip(PayrollBatch $payrollBatch, PayrollBatchEmployee $payrollBatchEmployee)
    {
        if ($redirect = $this->ensureAdmin()) {
            return $redirect;
        }

        $this->ensureEmployeeBelongsToBatch($payrollBatch, $payrollBatchEmployee);
        $this->ensureNotLocked($payrollBatch);

        $this->storage->removeSlip($payrollBatch, $payrollBatchEmployee, (int) Auth::id());

        return back()->with('success', 'Payroll slip removed.');
    }

    public function downloadSlip(PayrollBatch $payrollBatch, PayrollBatchEmployee $payrollBatchEmployee)
    {
        if ($redirect = $this->ensureAdmin()) {
            return $redirect;
        }

        $this->ensureEmployeeBelongsToBatch($payrollBatch, $payrollBatchEmployee);

        $this->audit->record(
            $payrollBatch->id,
            $payrollBatchEmployee->id,
            'SLIP_DOWNLOADED',
            "Downloaded payroll slip for {$payrollBatchEmployee->employee_name}.",
        );

        return $this->storage->download($payrollBatchEmployee);
    }

    public function previewSlip(PayrollBatch $payrollBatch, PayrollBatchEmployee $payrollBatchEmployee)
    {
        if ($redirect = $this->ensureAdmin()) {
            return $redirect;
        }

        $this->ensureEmployeeBelongsToBatch($payrollBatch, $payrollBatchEmployee);

        return $this->storage->preview($payrollBatchEmployee);
    }

    public function skip(PayrollBatch $payrollBatch, PayrollBatchEmployee $payrollBatchEmployee)
    {
        if ($redirect = $this->ensureAdmin()) {
            return $redirect;
        }

        $this->ensureEmployeeBelongsToBatch($payrollBatch, $payrollBatchEmployee);

        $this->distribution->markSkipped($payrollBatchEmployee, (int) Auth::id());

        return back()->with('success', 'Employee skipped from email distribution.');
    }

    public function resend(PayrollBatch $payrollBatch, PayrollBatchEmployee $payrollBatchEmployee)
    {
        if ($redirect = $this->ensureAdmin()) {
            return $redirect;
        }

        $this->ensureEmployeeBelongsToBatch($payrollBatch, $payrollBatchEmployee);

        $this->distribution->queueSingle($payrollBatchEmployee, (int) Auth::id());

        return back()->with('success', 'Payroll email queued.');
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
                'payroll' => ['This payroll batch is locked and cannot be modified.'],
            ]);
        }
    }

    private function ensureAdmin()
    {
        if (! Auth::check() || Auth::user()->role !== 'Administrator') {
            return redirect()->route('administration.login');
        }

        return null;
    }
}
