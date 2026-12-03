<?php

namespace App\Http\Controllers;

use App\Models\PayrollBatch;
use App\Models\PayrollBatchEmployee;
use App\Models\PayrollEmailLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PayrollEmailLogController extends Controller
{
    public function index(Request $request)
    {
        if ($redirect = $this->ensureAdmin()) {
            return $redirect;
        }

        $query = PayrollEmailLog::query()
            ->with(['batch', 'employee', 'creator'])
            ->latest();

        if ($request->filled('batch')) {
            $query->where('payroll_batch_id', $request->integer('batch'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('q')) {
            $keyword = trim($request->string('q')->toString());

            $query->where(function ($builder) use ($keyword): void {
                $builder->where('employee_name', 'like', '%'.$keyword.'%')
                    ->orWhere('recipient_email', 'like', '%'.$keyword.'%');
            });
        }

        return view('administration.payroll.email-logs', [
            'rows' => $query->paginate(30)->withQueryString(),
            'filters' => $request->only('batch', 'status', 'q'),
            'batches' => PayrollBatch::query()->orderByDesc('payroll_period_start')->get(['id', 'batch_number', 'payroll_period_start', 'payroll_period_end']),
            'statuses' => PayrollBatchEmployee::EMAIL_STATUSES,
        ]);
    }

    private function ensureAdmin()
    {
        if (! Auth::check() || Auth::user()->role !== 'Administrator') {
            return redirect()->route('administration.login');
        }

        return null;
    }
}
