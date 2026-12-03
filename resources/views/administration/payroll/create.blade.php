@extends('layouts.operation')

@section('title', 'Create Payroll Batch - WIMS')

@section('content')
    <main class="mx-auto w-full max-w-4xl px-4 py-6 sm:px-6 lg:px-8">
        <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm shadow-slate-300/40">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-blue-700">Payroll Management</p>
                    <h1 class="mt-1 text-2xl font-bold text-slate-900">Create New Payroll Batch</h1>
                </div>
                <a href="{{ route('administration.payroll.batches') }}"
                    class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100">Back</a>
            </div>

            @if ($errors->any())
                <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    <ul class="list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('administration.payroll.batches.store') }}" method="POST"
                class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-2">
                @csrf
                <div>
                    <label class="text-sm font-semibold text-slate-700">Payroll Period Start</label>
                    <input type="date" name="payroll_period_start" value="{{ old('payroll_period_start') }}" required
                        class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="text-sm font-semibold text-slate-700">Payroll Period End</label>
                    <input type="date" name="payroll_period_end" value="{{ old('payroll_period_end') }}" required
                        class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="text-sm font-semibold text-slate-700">Payroll Type</label>
                    <select name="payroll_type" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($types as $type)
                            <option value="{{ $type }}" @selected(old('payroll_type') === $type)>{{ $type }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label class="text-sm font-semibold text-slate-700">Description / Notes</label>
                    <textarea name="description" rows="3" placeholder="Optional notes for this payroll period..."
                        class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('description') }}</textarea>
                </div>
                <div class="md:col-span-2">
                    <p class="text-xs text-slate-500">Batch number is generated automatically and is unique for each payroll period.</p>
                    <button type="submit"
                        class="mt-3 rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">Create Batch</button>
                </div>
            </form>
        </section>
    </main>
@endsection
