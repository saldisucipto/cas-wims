@extends('layouts.operation')

@section('title', 'Email Delivery Logs - WIMS')

@section('content')
    @php
        $statusBadge = fn (string $status) => match ($status) {
            'SENT', 'RESENT' => 'bg-emerald-100 text-emerald-700',
            'FAILED' => 'bg-red-100 text-red-700',
            'QUEUED' => 'bg-blue-100 text-blue-700',
            'SKIPPED' => 'bg-slate-200 text-slate-700',
            'READY' => 'bg-teal-100 text-teal-700',
            default => 'bg-amber-100 text-amber-700',
        };
    @endphp

    <main class="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm shadow-slate-300/40">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-blue-700">Payroll Management</p>
                    <h1 class="mt-1 text-2xl font-bold text-slate-900">Email Delivery Logs</h1>
                    <p class="mt-1 text-sm text-slate-600">SENT means the email provider accepted the message, not proof of delivery or opening.</p>
                </div>
                <a href="{{ route('administration.payroll.batches') }}"
                    class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100">Back</a>
            </div>

            <form action="{{ route('administration.payroll.email-logs') }}" method="GET"
                class="mt-5 grid grid-cols-1 gap-3 md:grid-cols-5">
                <input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search employee or email..."
                    class="rounded-lg border border-slate-300 px-3 py-2 text-sm md:col-span-2">
                <select name="batch" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">All Batches</option>
                    @foreach ($batches as $batch)
                        <option value="{{ $batch->id }}" @selected((string) ($filters['batch'] ?? '') === (string) $batch->id)>
                            {{ $batch->batch_number }} ({{ $batch->payroll_period_start?->format('d M Y') }})
                        </option>
                    @endforeach
                </select>
                <select name="status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">All Status</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $status }}</option>
                    @endforeach
                </select>
                <button class="rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white">Search</button>
            </form>

            <div class="mt-6 overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="bg-slate-50 text-slate-600">
                        <tr>
                            <th class="px-3 py-2">Batch</th>
                            <th class="px-3 py-2">Employee</th>
                            <th class="px-3 py-2">Recipient Email</th>
                            <th class="px-3 py-2">Method</th>
                            <th class="px-3 py-2">Slip Reference</th>
                            <th class="px-3 py-2">Status</th>
                            <th class="px-3 py-2">Sent At</th>
                            <th class="px-3 py-2">Retry</th>
                            <th class="px-3 py-2">Error</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($rows as $row)
                            <tr>
                                <td class="px-3 py-2">
                                    @if ($row->batch)
                                        <a href="{{ route('administration.payroll.batches.show', $row->batch) }}"
                                            class="text-blue-700 underline">{{ $row->batch->batch_number }}</a>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="px-3 py-2 font-semibold text-slate-900">{{ $row->employee_name }}</td>
                                <td class="px-3 py-2">{{ $row->recipient_email ?? '-' }}</td>
                                <td class="px-3 py-2">{{ $row->delivery_method === 'google_drive' ? 'Google Drive' : 'PDF Attachment' }}</td>
                                <td class="px-3 py-2">
                                    <span class="block max-w-[220px] truncate" title="{{ $row->payroll_slip_reference }}">{{ $row->payroll_slip_reference ?? '-' }}</span>
                                </td>
                                <td class="px-3 py-2">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusBadge($row->status) }}">{{ $row->status }}</span>
                                </td>
                                <td class="px-3 py-2 text-xs text-slate-600">{{ $row->sent_at?->format('d M Y H:i') ?? '-' }}</td>
                                <td class="px-3 py-2">{{ $row->retry_count }}</td>
                                <td class="px-3 py-2">
                                    <span class="block max-w-[260px] truncate text-xs text-red-600" title="{{ $row->error_message }}">{{ $row->error_message ?? '-' }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-3 py-6 text-center text-sm text-slate-500">No email delivery logs found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">{{ $rows->links() }}</div>
        </section>
    </main>
@endsection
