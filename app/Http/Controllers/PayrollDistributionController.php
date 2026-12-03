<?php

namespace App\Http\Controllers;

use App\Models\PayrollBatch;
use App\Models\PayrollBatchEmployee;
use App\Services\Payroll\PayrollDistributionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class PayrollDistributionController extends Controller
{
    public function __construct(private PayrollDistributionService $distribution) {}

    public function summary(PayrollBatch $payrollBatch)
    {
        if ($redirect = $this->ensureAdmin()) {
            return $redirect;
        }

        return view('administration.payroll.send-confirm', [
            'batch' => $payrollBatch,
            'summary' => $this->distribution->summary($payrollBatch),
            'failedEmployees' => $payrollBatch->employees()
                ->where('email_status', PayrollBatchEmployee::EMAIL_FAILED)
                ->orderBy('employee_name')
                ->get(),
        ]);
    }

    public function send(Request $request, PayrollBatch $payrollBatch)
    {
        if ($redirect = $this->ensureAdmin()) {
            return $redirect;
        }

        try {
            $result = $this->distribution->queueBatch($payrollBatch, (int) Auth::id());
        } catch (ValidationException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        if ($result['queued'] === 0) {
            return back()->with('error', 'No eligible employee found. Ensure each selected employee has a valid email address and a payroll slip.');
        }

        return redirect()
            ->route('administration.payroll.batches.show', $payrollBatch)
            ->with('success', "{$result['queued']} payroll email(s) queued. {$result['skipped']} employee(s) skipped.");
    }

    public function retryFailed(PayrollBatch $payrollBatch)
    {
        if ($redirect = $this->ensureAdmin()) {
            return $redirect;
        }

        try {
            $result = $this->distribution->queueBatch($payrollBatch, (int) Auth::id(), true);
        } catch (ValidationException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        if ($result['queued'] === 0) {
            return back()->with('error', 'No failed email is eligible for retry.');
        }

        return redirect()
            ->route('administration.payroll.batches.show', $payrollBatch)
            ->with('success', "{$result['queued']} failed email(s) queued for retry.");
    }

    private function ensureAdmin()
    {
        if (! Auth::check() || Auth::user()->role !== 'Administrator') {
            return redirect()->route('administration.login');
        }

        return null;
    }
}
