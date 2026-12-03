@extends('layouts.operation')

@section('title', 'Bulk Email Distribution - WIMS')

@section('content')
    @php
        $items = [
            ['label' => 'Total employees in batch', 'value' => $summary['total']],
            ['label' => 'Employees with valid email', 'value' => $summary['with_email']],
            ['label' => 'Employees with uploaded slips', 'value' => $summary['uploaded']],
            ['label' => 'Employees ready to receive email', 'value' => $summary['ready']],
            ['label' => 'Employees skipped / without email', 'value' => $summary['without_email']],
            ['label' => 'Employees with missing slips', 'value' => $summary['missing_slips']],
            ['label' => 'Already sent', 'value' => $summary['sent']],
            ['label' => 'Failed emails', 'value' => $summary['failed']],
        ];
    @endphp

    <main class="mx-auto w-full max-w-5xl px-4 py-6 sm:px-6 lg:px-8">
        <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm shadow-slate-300/40">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-blue-700">Bulk Email Distribution</p>
                    <h1 class="mt-1 text-2xl font-bold text-slate-900">{{ $batch->batch_number }}</h1>
                    <p class="mt-1 text-sm text-slate-600">{{ $batch->periodLabel() }} &middot; Confirmation summary before sending.</p>
                </div>
                <a href="{{ route('administration.payroll.batches.show', $batch) }}"
                    class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100">Back</a>
            </div>

            @if (session('error'))
                <p class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</p>
            @endif

            @if ($batch->isLocked())
                <p class="mt-4 rounded-lg border border-slate-300 bg-slate-100 px-4 py-3 text-sm text-slate-700">
                    This batch is locked. Unlock the batch before sending emails.
                </p>
            @endif

            <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($items as $item)
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                        <p class="text-xs font-semibold uppercase text-slate-500">{{ $item['label'] }}</p>
                        <p class="mt-1 text-2xl font-bold text-slate-900">{{ $item['value'] }}</p>
                    </div>
                @endforeach
            </div>

            <p class="mt-5 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                Only employees with a valid email address and an available payroll slip will be queued. Emails are processed asynchronously and individually.
            </p>

            <div class="mt-6 flex flex-wrap gap-3">
                <form action="{{ route('administration.payroll.distribution.send', $batch) }}" method="POST"
                    onsubmit="return confirm('Queue payroll emails for all eligible employees?');">
                    @csrf
                    <button @disabled($batch->isLocked() || $summary['ready'] === 0)
                        class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800 disabled:cursor-not-allowed disabled:bg-slate-400">
                        Send {{ $summary['ready'] }} Email(s) Now
                    </button>
                </form>

                @if ($summary['failed'] > 0)
                    <form action="{{ route('administration.payroll.distribution.retry-failed', $batch) }}" method="POST"
                        onsubmit="return confirm('Queue retry for all failed emails?');">
                        @csrf
                        <button @disabled($batch->isLocked())
                            class="rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700 disabled:cursor-not-allowed disabled:bg-slate-400">
                            Retry {{ $summary['failed'] }} Failed Email(s)
                        </button>
                    </form>
                @endif
            </div>

            @if ($failedEmployees->isNotEmpty())
                <div class="mt-6">
                    <h2 class="text-sm font-semibold text-slate-900">Failed Email Details</h2>
                    <ul class="mt-2 divide-y divide-slate-200 text-sm">
                        @foreach ($failedEmployees as $employee)
                            <li class="flex flex-col gap-1 py-2 sm:flex-row sm:items-center sm:justify-between">
                                <span class="font-semibold text-slate-800">{{ $employee->employee_name }} &middot; {{ $employee->employee_email ?? 'no email' }}</span>
                                <span class="text-xs text-red-600">{{ \Illuminate\Support\Str::limit($employee->last_error ?? 'Unknown error', 120) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </section>
    </main>
@endsection
