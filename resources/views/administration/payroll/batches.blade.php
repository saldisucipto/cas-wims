@extends('layouts.operation')

@section('title', 'Payroll Batches - WIMS')

@section('content')
    @php
        $batchBadge = fn (string $status) => match ($status) {
            'COMPLETED' => 'bg-emerald-100 text-emerald-700',
            'IN_PROGRESS' => 'bg-blue-100 text-blue-700',
            'LOCKED' => 'bg-slate-800 text-white',
            default => 'bg-amber-100 text-amber-700',
        };
    @endphp

    <main class="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm shadow-slate-300/40">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-blue-700">Payroll Management</p>
                    <h1 class="mt-1 text-2xl font-bold text-slate-900">Payroll Slip Distribution</h1>
                    <p class="mt-1 text-sm text-slate-600">Create payroll batches, import daily workers, upload slips, and distribute by email.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('administration.payroll.email-logs') }}"
                        class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100">Email Delivery Logs</a>
                    <a href="{{ route('administration.payroll.batches.create') }}"
                        class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">Create New Batch</a>
                </div>
            </div>

            @if (session('success'))
                <p class="mt-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('success') }}</p>
            @endif

            @if (session('error'))
                <p class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</p>
            @endif

            <form action="{{ route('administration.payroll.batches') }}" method="GET"
                class="mt-5 grid grid-cols-1 gap-3 md:grid-cols-5">
                <input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search batch number or notes..."
                    class="rounded-lg border border-slate-300 px-3 py-2 text-sm md:col-span-2">
                <select name="status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">All Status</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $status }}</option>
                    @endforeach
                </select>
                <select name="payroll_type" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">All Types</option>
                    @foreach ($types as $type)
                        <option value="{{ $type }}" @selected(($filters['payroll_type'] ?? '') === $type)>{{ $type }}</option>
                    @endforeach
                </select>
                <button class="rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white">Search</button>
            </form>

            <div class="mt-6 overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="bg-slate-50 text-slate-600">
                        <tr>
                            <th class="px-3 py-2">Batch Number</th>
                            <th class="px-3 py-2">Payroll Period</th>
                            <th class="px-3 py-2">Type</th>
                            <th class="px-3 py-2">Employees</th>
                            <th class="px-3 py-2">Slips Uploaded</th>
                            <th class="px-3 py-2">Emails Sent</th>
                            <th class="px-3 py-2">Failed</th>
                            <th class="px-3 py-2">Skipped</th>
                            <th class="px-3 py-2">Created By</th>
                            <th class="px-3 py-2">Created Date</th>
                            <th class="px-3 py-2">Status</th>
                            <th class="px-3 py-2">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($rows as $row)
                            <tr>
                                <td class="px-3 py-2 font-semibold text-slate-900">{{ $row->batch_number }}</td>
                                <td class="px-3 py-2">{{ $row->periodLabel() }}</td>
                                <td class="px-3 py-2">{{ $row->payroll_type }}</td>
                                <td class="px-3 py-2">{{ $row->employees_count }}</td>
                                <td class="px-3 py-2">{{ $row->uploaded_count }}</td>
                                <td class="px-3 py-2">{{ $row->sent_count }}</td>
                                <td class="px-3 py-2">{{ $row->failed_count }}</td>
                                <td class="px-3 py-2">{{ $row->skipped_count }}</td>
                                <td class="px-3 py-2">{{ $row->creator?->name ?? '-' }}</td>
                                <td class="px-3 py-2">{{ $row->created_at?->format('d M Y H:i') }}</td>
                                <td class="px-3 py-2">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $batchBadge($row->status) }}">{{ $row->status }}</span>
                                </td>
                                <td class="px-3 py-2">
                                    <a href="{{ route('administration.payroll.batches.show', $row) }}"
                                        class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">View</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="12" class="px-3 py-6 text-center text-sm text-slate-500">No payroll batches found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">{{ $rows->links() }}</div>
        </section>
    </main>
@endsection
