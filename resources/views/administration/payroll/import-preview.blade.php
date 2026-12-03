@extends('layouts.operation')

@section('title', 'Import Preview - WIMS')

@section('content')
    @php
        $emailBadge = fn (string $status) => match ($status) {
            'VALID' => 'bg-emerald-100 text-emerald-700',
            'INVALID' => 'bg-red-100 text-red-700',
            default => 'bg-slate-200 text-slate-700',
        };
    @endphp

    <main class="mx-auto w-full max-w-6xl px-4 py-6 sm:px-6 lg:px-8">
        <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm shadow-slate-300/40">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-blue-700">Payroll Import Review</p>
                    <h1 class="mt-1 text-2xl font-bold text-slate-900">{{ $batch->batch_number }}</h1>
                    <p class="mt-1 text-sm text-slate-600">Review imported employee data before confirmation. Nothing is saved yet.</p>
                </div>
                <a href="{{ route('administration.payroll.batches.show', $batch) }}"
                    class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100">Back</a>
            </div>

            <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                    <p class="text-xs font-semibold uppercase text-slate-500">Rows To Import</p>
                    <p class="mt-1 text-2xl font-bold text-emerald-700">{{ $includedCount }}</p>
                </div>
                <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                    <p class="text-xs font-semibold uppercase text-slate-500">Without Email</p>
                    <p class="mt-1 text-2xl font-bold text-slate-700">{{ $withoutEmailCount }}</p>
                </div>
                <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                    <p class="text-xs font-semibold uppercase text-slate-500">Invalid Email</p>
                    <p class="mt-1 text-2xl font-bold text-red-700">{{ $invalidEmailCount }}</p>
                </div>
            </div>

            <div class="mt-5 overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="bg-slate-50 text-slate-600">
                        <tr>
                            <th class="px-3 py-2">Row</th>
                            <th class="px-3 py-2">NAMA</th>
                            <th class="px-3 py-2">EMAIL</th>
                            <th class="px-3 py-2">Email Status</th>
                            <th class="px-3 py-2">Matched Daily Worker</th>
                            <th class="px-3 py-2">Result</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($preview as $row)
                            <tr>
                                <td class="px-3 py-2 text-slate-500">{{ $row['row'] }}</td>
                                <td class="px-3 py-2 font-semibold text-slate-900">{{ $row['name'] ?: '-' }}</td>
                                <td class="px-3 py-2">{{ $row['email'] ?? '-' }}</td>
                                <td class="px-3 py-2">
                                    <span class="inline-flex rounded-full px-2 py-1 text-xs font-semibold {{ $emailBadge($row['email_status']) }}">{{ $row['email_status'] }}</span>
                                </td>
                                <td class="px-3 py-2">{{ $row['daily_worker_match'] ?? '-' }}</td>
                                <td class="px-3 py-2">
                                    @if ($row['included'])
                                        <span class="text-xs font-semibold text-emerald-700">Will be imported</span>
                                    @else
                                        <span class="text-xs font-semibold text-amber-700">Skipped</span>
                                    @endif
                                    @if ($row['issue'])
                                        <p class="text-xs text-slate-500">{{ $row['issue'] }}</p>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-6 flex flex-wrap gap-3">
                <form action="{{ route('administration.payroll.employees.import.confirm', $batch) }}" method="POST">
                    @csrf
                    <button class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">Confirm Import</button>
                </form>
                <form action="{{ route('administration.payroll.employees.import.cancel', $batch) }}" method="POST">
                    @csrf
                    <button class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100">Cancel</button>
                </form>
            </div>
        </section>
    </main>
@endsection
