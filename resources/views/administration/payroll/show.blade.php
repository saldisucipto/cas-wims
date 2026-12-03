@extends('layouts.operation')

@section('title', 'Payroll Batch - WIMS')

@section('content')
    @php
        $batchBadge = fn (string $status) => match ($status) {
            'COMPLETED' => 'bg-emerald-100 text-emerald-700',
            'IN_PROGRESS' => 'bg-blue-100 text-blue-700',
            'LOCKED' => 'bg-slate-800 text-white',
            default => 'bg-amber-100 text-amber-700',
        };
        $fileBadge = fn (string $status) => match ($status) {
            'UPLOADED' => 'bg-emerald-100 text-emerald-700',
            'MISSING' => 'bg-red-100 text-red-700',
            default => 'bg-amber-100 text-amber-700',
        };
        $emailBadge = fn (string $status) => match ($status) {
            'SENT', 'RESENT' => 'bg-emerald-100 text-emerald-700',
            'FAILED' => 'bg-red-100 text-red-700',
            'QUEUED' => 'bg-blue-100 text-blue-700',
            'SKIPPED' => 'bg-slate-200 text-slate-700',
            'READY' => 'bg-teal-100 text-teal-700',
            default => 'bg-amber-100 text-amber-700',
        };
        $cards = [
            ['label' => 'Total Daily Workers', 'value' => $summary['total'], 'tone' => 'text-slate-900'],
            ['label' => 'Workers with Email', 'value' => $summary['with_email'], 'tone' => 'text-blue-700'],
            ['label' => 'Workers without Email', 'value' => $summary['without_email'], 'tone' => 'text-slate-500'],
            ['label' => 'Payroll Slips Uploaded', 'value' => $summary['uploaded'], 'tone' => 'text-emerald-700'],
            ['label' => 'Payroll Slips Pending', 'value' => $summary['total'] - $summary['uploaded'], 'tone' => 'text-amber-600'],
            ['label' => 'Emails Sent', 'value' => $summary['sent'], 'tone' => 'text-emerald-700'],
            ['label' => 'Emails Failed', 'value' => $summary['failed'], 'tone' => 'text-red-700'],
            ['label' => 'Not Yet Sent', 'value' => $summary['not_sent'] + $summary['queued'], 'tone' => 'text-slate-700'],
        ];
    @endphp

    <main class="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm shadow-slate-300/40">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-blue-700">Payroll Slip Distribution</p>
                    <h1 class="mt-1 text-2xl font-bold text-slate-900">{{ $batch->batch_number }}</h1>
                    <p class="mt-1 text-sm text-slate-600">{{ $batch->periodLabel() }} &middot; {{ $batch->payroll_type }}</p>
                    @if ($batch->description)
                        <p class="mt-1 text-sm text-slate-500">{{ $batch->description }}</p>
                    @endif
                    <div class="mt-2 flex flex-wrap items-center gap-3 text-xs text-slate-500">
                        <span class="inline-flex rounded-full px-2.5 py-1 font-semibold {{ $batchBadge($batch->status) }}">{{ $batch->status }}</span>
                        <span>Created by {{ $batch->creator?->name ?? '-' }}</span>
                        <span>{{ $batch->created_at?->format('d M Y H:i') }}</span>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('administration.payroll.batches') }}"
                        class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100">Back</a>
                    <a href="{{ route('administration.payroll.batches.export', $batch) }}"
                        class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100">Export Excel</a>
                    <a href="{{ route('administration.payroll.distribution.summary', $batch) }}"
                        class="rounded-lg bg-blue-700 px-3 py-2 text-sm font-semibold text-white hover:bg-blue-800">Bulk Email Distribution</a>
                    @if ($batch->isLocked())
                        <form action="{{ route('administration.payroll.batches.unlock', $batch) }}" method="POST"
                            onsubmit="return confirm('Unlock this payroll batch? All changes will be recorded in the audit log.');">
                            @csrf
                            <button class="rounded-lg bg-amber-600 px-3 py-2 text-sm font-semibold text-white hover:bg-amber-700">Unlock</button>
                        </form>
                    @else
                        <form action="{{ route('administration.payroll.batches.lock', $batch) }}" method="POST"
                            onsubmit="return confirm('Lock this payroll batch against modification?');">
                            @csrf
                            <button class="rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-800">Lock Batch</button>
                        </form>
                    @endif
                </div>
            </div>

            @if (session('success'))
                <p class="mt-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('success') }}</p>
            @endif

            @if (session('error'))
                <p class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</p>
            @endif

            @if ($errors->any())
                <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    <ul class="list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($batch->isLocked())
                <p class="mt-4 rounded-lg border border-slate-300 bg-slate-100 px-4 py-3 text-sm text-slate-700">
                    This batch is locked. Download and export remain available; modifications and email sending are disabled until unlocked.
                </p>
            @endif
        </section>

        <section class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($cards as $card)
                <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm shadow-slate-300/40">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $card['label'] }}</p>
                    <p class="mt-2 text-2xl font-bold {{ $card['tone'] }}">{{ $card['value'] }}</p>
                </article>
            @endforeach
        </section>

        @unless ($batch->isLocked())
            <section class="mt-5 rounded-xl border border-slate-200 bg-slate-50 p-5 shadow-sm shadow-slate-300/40">
                <div class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900">Import Daily Worker Data</h2>
                        <p class="mt-1 text-sm text-slate-600">Upload an Excel file with columns <strong>NAMA</strong> and <strong>EMAIL</strong>. Email may be empty.</p>
                    </div>
                    <a href="{{ route('administration.payroll.batches.template') }}"
                        class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100">Download Template</a>
                </div>
                <form action="{{ route('administration.payroll.employees.import', $batch) }}" method="POST"
                    enctype="multipart/form-data" class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-[minmax(0,1fr)_auto]">
                    @csrf
                    <input type="file" name="file" accept=".xlsx,.csv" required
                        class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 file:mr-3 file:rounded-md file:border-0 file:bg-slate-900 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-white">
                    <button type="submit"
                        class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">Preview Import</button>
                </form>
            </section>
        @endunless

        <section class="mt-5 rounded-xl border border-slate-200 bg-white p-6 shadow-sm shadow-slate-300/40">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <h2 class="text-lg font-semibold text-slate-900">Employee Distribution</h2>
                <p class="text-xs text-slate-500">Maximum payroll slip size: {{ number_format($maxFileSizeKb / 1024, 1) }} MB</p>
            </div>

            <form action="{{ route('administration.payroll.batches.show', $batch) }}" method="GET"
                class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-7">
                <input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search employee name or email..."
                    class="rounded-lg border border-slate-300 px-3 py-2 text-sm md:col-span-2">
                <select name="email_status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">All Email Status</option>
                    @foreach (\App\Models\PayrollBatchEmployee::EMAIL_STATUSES as $status)
                        <option value="{{ $status }}" @selected(($filters['email_status'] ?? '') === $status)>{{ $status }}</option>
                    @endforeach
                </select>
                <select name="file_status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">All File Status</option>
                    @foreach ([\App\Models\PayrollBatchEmployee::FILE_UPLOADED, \App\Models\PayrollBatchEmployee::FILE_PENDING, \App\Models\PayrollBatchEmployee::FILE_MISSING] as $status)
                        <option value="{{ $status }}" @selected(($filters['file_status'] ?? '') === $status)>{{ ucfirst(strtolower($status)) }}</option>
                    @endforeach
                </select>
                <label class="flex items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700">
                    <input type="checkbox" name="without_email" value="1" @checked($filters['without_email'] ?? false)>
                    No Email
                </label>
                <label class="flex items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700">
                    <input type="checkbox" name="missing_slips" value="1" @checked($filters['missing_slips'] ?? false)>
                    Missing Slip
                </label>
                <button class="rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white">Filter</button>
            </form>

            <div class="mt-5 overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="bg-slate-50 text-slate-600">
                        <tr>
                            <th class="px-3 py-2">No</th>
                            <th class="px-3 py-2">Employee Name</th>
                            <th class="px-3 py-2">Email</th>
                            <th class="px-3 py-2">Payroll Slip</th>
                            <th class="px-3 py-2">File Status</th>
                            <th class="px-3 py-2">Email Status</th>
                            <th class="px-3 py-2">Sent At</th>
                            <th class="px-3 py-2">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($rows as $employee)
                            <tr class="align-top">
                                <td class="px-3 py-3">{{ ($rows->firstItem() ?? 1) + $loop->index }}</td>
                                <td class="px-3 py-3">
                                    <p class="font-semibold text-slate-900">{{ $employee->employee_name }}</p>
                                    @if ($employee->dailyWorker)
                                        <p class="text-xs text-slate-500">Matched: {{ $employee->dailyWorker->name }}</p>
                                    @endif
                                </td>
                                <td class="px-3 py-3">
                                    @if ($employee->employee_email)
                                        <p class="text-slate-700">{{ $employee->employee_email }}</p>
                                        @if ($employee->email_validation_status !== \App\Models\PayrollBatchEmployee::EMAIL_VALID)
                                            <p class="text-xs font-semibold text-red-600">Invalid email</p>
                                        @endif
                                    @else
                                        <span class="text-xs font-semibold text-slate-500">No email</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3">
                                    @if ($employee->delivery_method === \App\Models\PayrollBatchEmployee::METHOD_GOOGLE_DRIVE && $employee->google_drive_url)
                                        <a href="{{ $employee->google_drive_url }}" target="_blank" rel="noopener noreferrer"
                                            class="text-blue-700 underline">Google Drive Link</a>
                                    @elseif ($employee->payroll_slip_path)
                                        <a href="{{ route('administration.payroll.employees.slip.download', [$batch, $employee]) }}"
                                            class="text-blue-700 underline">{{ $employee->payroll_slip_original_name ?: 'Download PDF' }}</a>
                                        <a href="{{ route('administration.payroll.employees.slip.preview', [$batch, $employee]) }}" target="_blank"
                                            class="mt-1 block text-xs font-semibold text-slate-600 underline">Preview PDF</a>
                                    @else
                                        <span class="text-xs text-slate-500">-</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $fileBadge($employee->file_status) }}">{{ $employee->fileStatusLabel() }}</span>
                                </td>
                                <td class="px-3 py-3">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $emailBadge($employee->email_status) }}">{{ $employee->emailStatusLabel() }}</span>
                                    @if ($employee->last_error)
                                        <p class="mt-1 max-w-xs text-xs text-red-600">{{ \Illuminate\Support\Str::limit($employee->last_error, 90) }}</p>
                                    @endif
                                    @if ($employee->retry_count > 0)
                                        <p class="mt-1 text-xs text-slate-500">Retries: {{ $employee->retry_count }}</p>
                                    @endif
                                </td>
                                <td class="px-3 py-3 text-xs text-slate-600">{{ $employee->sent_at?->format('d M Y H:i') ?? '-' }}</td>
                                <td class="px-3 py-3">
                                    <div class="flex flex-wrap gap-2">
                                        @if ($employee->wasSent() || $employee->email_status === \App\Models\PayrollBatchEmployee::EMAIL_FAILED)
                                            @unless ($batch->isLocked())
                                                <form action="{{ route('administration.payroll.employees.resend', [$batch, $employee]) }}" method="POST">
                                                    @csrf
                                                    <button class="rounded border border-blue-300 px-2 py-1 text-xs font-semibold text-blue-700 hover:bg-blue-50">
                                                        {{ $employee->wasSent() ? 'Resend' : 'Retry' }}
                                                    </button>
                                                </form>
                                            @endunless
                                        @endif
                                        @if (! $batch->isLocked() && ! $employee->wasSent() && $employee->email_status !== \App\Models\PayrollBatchEmployee::EMAIL_QUEUED)
                                            <form action="{{ route('administration.payroll.employees.skip', [$batch, $employee]) }}" method="POST"
                                                onsubmit="return confirm('Skip this employee from email distribution?');">
                                                @csrf
                                                <button class="rounded border border-slate-300 px-2 py-1 text-xs font-semibold text-slate-600 hover:bg-slate-100">Skip</button>
                                            </form>
                                        @endif
                                    </div>

                                    @unless ($batch->isLocked())
                                        <details class="mt-2">
                                            <summary class="cursor-pointer text-xs font-semibold text-blue-700">Manage</summary>
                                            <div class="mt-2 space-y-3 rounded-lg border border-slate-200 bg-slate-50 p-3">
                                                <form action="{{ route('administration.payroll.employees.slip.upload', [$batch, $employee]) }}"
                                                    method="POST" enctype="multipart/form-data" class="space-y-2">
                                                    @csrf
                                                    <label class="block text-xs font-semibold text-slate-600">PDF Payroll Slip</label>
                                                    <input type="file" name="payroll_slip" accept="application/pdf,.pdf"
                                                        class="w-full rounded border border-slate-300 bg-white px-2 py-1 text-xs">
                                                    <button class="rounded bg-slate-900 px-2 py-1 text-xs font-semibold text-white">
                                                        {{ $employee->payroll_slip_path ? 'Replace PDF' : 'Upload PDF' }}
                                                    </button>
                                                </form>

                                                @if ($employee->payroll_slip_path)
                                                    <form action="{{ route('administration.payroll.employees.slip.delete', [$batch, $employee]) }}" method="POST"
                                                        onsubmit="return confirm('Delete this payroll slip?');">
                                                        @csrf
                                                        <button class="text-xs font-semibold text-red-700">Delete PDF</button>
                                                    </form>
                                                @endif

                                                <form action="{{ route('administration.payroll.employees.delivery', [$batch, $employee]) }}"
                                                    method="POST" class="space-y-2">
                                                    @csrf
                                                    <label class="block text-xs font-semibold text-slate-600">Delivery Method</label>
                                                    <select name="delivery_method" class="w-full rounded border border-slate-300 px-2 py-1 text-xs">
                                                        <option value="attachment" @selected($employee->delivery_method === 'attachment')>PDF Attachment</option>
                                                        <option value="google_drive" @selected($employee->delivery_method === 'google_drive')>Google Drive Link</option>
                                                    </select>
                                                    <input name="google_drive_url" value="{{ $employee->google_drive_url }}"
                                                        placeholder="https://drive.google.com/..."
                                                        class="w-full rounded border border-slate-300 px-2 py-1 text-xs">
                                                    <button class="rounded bg-blue-700 px-2 py-1 text-xs font-semibold text-white">Save Method</button>
                                                </form>

                                                <form action="{{ route('administration.payroll.employees.email', [$batch, $employee]) }}"
                                                    method="POST" class="space-y-2">
                                                    @csrf
                                                    <label class="block text-xs font-semibold text-slate-600">Employee Email</label>
                                                    <input name="employee_email" type="email" value="{{ $employee->employee_email }}"
                                                        class="w-full rounded border border-slate-300 px-2 py-1 text-xs">
                                                    <button class="rounded bg-slate-700 px-2 py-1 text-xs font-semibold text-white">Save Email</button>
                                                </form>
                                            </div>
                                        </details>
                                    @endunless
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-3 py-6 text-center text-sm text-slate-500">No employees in this batch yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">{{ $rows->links() }}</div>
        </section>

        @if ($recentAudits->isNotEmpty())
            <section class="mt-5 rounded-xl border border-slate-200 bg-white p-6 shadow-sm shadow-slate-300/40">
                <h2 class="text-lg font-semibold text-slate-900">Recent Audit Log</h2>
                <ul class="mt-3 space-y-2 text-sm text-slate-700">
                    @foreach ($recentAudits as $auditLog)
                        <li class="flex flex-col gap-1 rounded-lg border border-slate-100 bg-slate-50 px-3 py-2 sm:flex-row sm:items-center sm:justify-between">
                            <span><strong>{{ $auditLog->action }}</strong> &middot; {{ $auditLog->description }}</span>
                            <span class="text-xs text-slate-500">{{ $auditLog->actor?->name ?? 'System' }} &middot; {{ $auditLog->created_at?->format('d M Y H:i') }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </main>
@endsection
