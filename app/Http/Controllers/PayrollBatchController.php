<?php

namespace App\Http\Controllers;

use App\Models\PayrollBatch;
use App\Models\PayrollBatchEmployee;
use App\Services\Payroll\PayrollAuditService;
use App\Services\Payroll\PayrollDistributionService;
use App\Services\Payroll\PayrollExportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PayrollBatchController extends Controller
{
    public function __construct(
        private PayrollDistributionService $distribution,
        private PayrollExportService $export,
        private PayrollAuditService $audit,
    ) {}

    public function index(Request $request)
    {
        if ($redirect = $this->ensureAdmin()) {
            return $redirect;
        }

        $query = PayrollBatch::query()
            ->with('creator')
            ->withCount([
                'employees',
                'employees as uploaded_count' => fn ($builder) => $builder->where('file_status', PayrollBatchEmployee::FILE_UPLOADED),
                'employees as sent_count' => fn ($builder) => $builder->whereIn('email_status', [PayrollBatchEmployee::EMAIL_SENT, PayrollBatchEmployee::EMAIL_RESENT]),
                'employees as failed_count' => fn ($builder) => $builder->where('email_status', PayrollBatchEmployee::EMAIL_FAILED),
                'employees as skipped_count' => fn ($builder) => $builder->where('email_status', PayrollBatchEmployee::EMAIL_SKIPPED),
            ])
            ->orderByDesc('payroll_period_start')
            ->orderByDesc('id');

        if ($request->filled('q')) {
            $keyword = trim($request->string('q')->toString());

            $query->where(function ($builder) use ($keyword): void {
                $builder->where('batch_number', 'like', '%'.$keyword.'%')
                    ->orWhere('description', 'like', '%'.$keyword.'%');
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('payroll_type')) {
            $query->where('payroll_type', $request->string('payroll_type'));
        }

        return view('administration.payroll.batches', [
            'rows' => $query->paginate(15)->withQueryString(),
            'filters' => $request->only('q', 'status', 'payroll_type'),
            'statuses' => PayrollBatch::STATUSES,
            'types' => PayrollBatch::TYPES,
        ]);
    }

    public function create()
    {
        if ($redirect = $this->ensureAdmin()) {
            return $redirect;
        }

        return view('administration.payroll.create', [
            'types' => PayrollBatch::TYPES,
        ]);
    }

    public function store(Request $request)
    {
        if ($redirect = $this->ensureAdmin()) {
            return $redirect;
        }

        $data = $request->validate([
            'payroll_period_start' => ['required', 'date'],
            'payroll_period_end' => ['required', 'date', 'after_or_equal:payroll_period_start'],
            'payroll_type' => ['required', 'in:'.implode(',', PayrollBatch::TYPES)],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $batch = DB::transaction(function () use ($data): PayrollBatch {
            return PayrollBatch::query()->create([
                'batch_number' => $this->generateBatchNumber(Carbon::parse($data['payroll_period_start'])),
                'payroll_period_start' => $data['payroll_period_start'],
                'payroll_period_end' => $data['payroll_period_end'],
                'payroll_type' => $data['payroll_type'],
                'description' => $data['description'] ?? null,
                'status' => PayrollBatch::STATUS_DRAFT,
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);
        });

        $this->audit->record(
            $batch->id,
            null,
            'BATCH_CREATED',
            "Created payroll batch {$batch->batch_number}.",
            ['period' => $batch->periodLabel(), 'type' => $batch->payroll_type],
        );

        return redirect()
            ->route('administration.payroll.batches.show', $batch)
            ->with('success', "Payroll batch {$batch->batch_number} created.");
    }

    public function show(Request $request, PayrollBatch $payrollBatch)
    {
        if ($redirect = $this->ensureAdmin()) {
            return $redirect;
        }

        $query = $payrollBatch->employees()->orderBy('employee_name');

        if ($request->filled('q')) {
            $keyword = trim($request->string('q')->toString());

            $query->where(function ($builder) use ($keyword): void {
                $builder->where('employee_name', 'like', '%'.$keyword.'%')
                    ->orWhere('employee_email', 'like', '%'.$keyword.'%');
            });
        }

        if ($request->filled('email_status')) {
            $query->where('email_status', $request->string('email_status'));
        }

        if ($request->filled('file_status')) {
            $query->where('file_status', $request->string('file_status'));
        }

        if ($request->boolean('without_email')) {
            $query->where(function ($builder): void {
                $builder->whereNull('employee_email')
                    ->orWhere('email_validation_status', '!=', PayrollBatchEmployee::EMAIL_VALID);
            });
        }

        if ($request->boolean('missing_slips')) {
            $query->where('file_status', '!=', PayrollBatchEmployee::FILE_UPLOADED);
        }

        return view('administration.payroll.show', [
            'batch' => $payrollBatch->load('creator'),
            'summary' => $this->distribution->summary($payrollBatch),
            'rows' => $query->paginate(25)->withQueryString(),
            'filters' => [
                ...$request->only('q', 'email_status', 'file_status'),
                'without_email' => $request->boolean('without_email'),
                'missing_slips' => $request->boolean('missing_slips'),
            ],
            'recentAudits' => $payrollBatch->auditLogs()->with('actor')->latest()->take(10)->get(),
            'maxFileSizeKb' => (int) config('payroll.max_file_size_kb'),
        ]);
    }

    public function lock(PayrollBatch $payrollBatch)
    {
        if ($redirect = $this->ensureAdmin()) {
            return $redirect;
        }

        if (! $payrollBatch->isLocked()) {
            $payrollBatch->update([
                'status' => PayrollBatch::STATUS_LOCKED,
                'locked_at' => now(),
                'updated_by' => Auth::id(),
            ]);

            $this->audit->record(
                $payrollBatch->id,
                null,
                'BATCH_LOCKED',
                "Locked payroll batch {$payrollBatch->batch_number}.",
            );
        }

        return back()->with('success', 'Payroll batch locked.');
    }

    public function unlock(PayrollBatch $payrollBatch)
    {
        if ($redirect = $this->ensureAdmin()) {
            return $redirect;
        }

        if ($payrollBatch->isLocked()) {
            $payrollBatch->update([
                'status' => PayrollBatch::STATUS_IN_PROGRESS,
                'locked_at' => null,
                'updated_by' => Auth::id(),
            ]);

            $this->audit->record(
                $payrollBatch->id,
                null,
                'BATCH_UNLOCKED',
                "Unlocked payroll batch {$payrollBatch->batch_number}.",
            );
        }

        return back()->with('success', 'Payroll batch unlocked.');
    }

    public function export(PayrollBatch $payrollBatch)
    {
        if ($redirect = $this->ensureAdmin()) {
            return $redirect;
        }

        $path = $this->export->export($payrollBatch);
        $filename = 'payroll-distribution-'.$payrollBatch->batch_number.'.xlsx';

        $this->audit->record(
            $payrollBatch->id,
            null,
            'REPORT_EXPORTED',
            "Exported distribution report for batch {$payrollBatch->batch_number}.",
        );

        return response()->download(
            $path,
            $filename,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        )->deleteFileAfterSend(true);
    }

    public function downloadTemplate()
    {
        if ($redirect = $this->ensureAdmin()) {
            return $redirect;
        }

        $path = $this->export->template();

        return response()->download(
            $path,
            'payroll-employees-template.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        )->deleteFileAfterSend(true);
    }

    private function generateBatchNumber(Carbon $start): string
    {
        $prefix = 'PAY-'.$start->format('Ym').'-';
        $lastBatchNumber = PayrollBatch::query()
            ->where('batch_number', 'like', $prefix.'%')
            ->orderByDesc('batch_number')
            ->value('batch_number');

        $sequence = $lastBatchNumber
            ? ((int) substr($lastBatchNumber, strlen($prefix))) + 1
            : 1;

        do {
            $candidate = $prefix.str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
            $exists = PayrollBatch::query()->where('batch_number', $candidate)->exists();
            $sequence++;
        } while ($exists);

        return $candidate;
    }

    private function ensureAdmin()
    {
        if (! Auth::check() || Auth::user()->role !== 'Administrator') {
            return redirect()->route('administration.login');
        }

        return null;
    }
}
