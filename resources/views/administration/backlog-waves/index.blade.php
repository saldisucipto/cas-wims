@extends('layouts.operation')

@section('title', 'Backlog Wave Order - WIMS')

@section('content')
    <main class="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        <section class="wims-surface p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-blue-700">Administration</p>
                    <h1 class="wims-page-title">Backlog Wave Order</h1>
                    <p class="wims-page-subtitle">Upload data wave pagi. Fokus wave Allocated dengan addTime sebelum
                        {{ $cutoffDate->format('d M Y') }}, urut paling lama.</p>
                    <p class="wims-breadcrumb">Administration / Backlog Wave Order</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('administration.backlog-waves.print', array_filter($filters)) }}" target="_blank"
                        class="wims-btn wims-btn-primary">Print Barcode List</a>
                    <a href="{{ route('administration.backlog-waves.export', array_filter($filters)) }}"
                        class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100">Export Excel</a>
                </div>
            </div>

            @if (session('success'))
                <p class="mt-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('success') }}</p>
            @endif

            @if ($errors->any())
                <p class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</p>
            @endif

            <div class="mt-5 grid grid-cols-1 gap-4 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)]">
                <form action="{{ route('administration.backlog-waves.import') }}" method="POST" enctype="multipart/form-data"
                    class="rounded-xl border border-blue-200 bg-blue-50 p-4">
                    @csrf
                    <p class="text-sm font-bold text-blue-800">Import Data Wave</p>
                    <p class="mt-1 text-xs text-blue-700">Format XLSX, CSV, atau TXT. Header wajib mengandung WaveNO dan addTime.</p>
                    <div class="mt-3 flex flex-col gap-2 sm:flex-row">
                        <input type="file" name="file" accept=".xlsx,.csv,.txt" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <button type="submit" class="wims-btn wims-btn-primary whitespace-nowrap">Import Wave Data</button>
                    </div>
                </form>

                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm">
                    <p class="text-sm font-bold text-slate-800">Backlog Snapshot</p>
                    <div class="mt-3 grid grid-cols-2 gap-3">
                        <div class="rounded-lg bg-white p-3">
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Allocated</p>
                            <p class="mt-1 text-2xl font-bold text-slate-900">{{ number_format($allocatedCount) }}</p>
                        </div>
                        <div class="rounded-lg bg-white p-3">
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Last Updated</p>
                            <p class="mt-1 text-sm font-semibold text-slate-900">
                                {{ $lastUpdatedAt ? \Carbon\Carbon::parse($lastUpdatedAt)->format('d M Y H:i') : '-' }}
                            </p>
                        </div>
                    </div>
                    <p class="mt-3 rounded-lg bg-white px-3 py-2 text-xs font-semibold text-blue-700">
                        Cutoff: addTime &lt; {{ $cutoffDate->format('d M Y') }} (backlog kemarin dan sebelumnya)
                    </p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        @forelse ($statusCounts as $status => $total)
                            <span class="inline-flex rounded-full bg-white px-3 py-1 text-xs font-semibold text-slate-700">
                                {{ $status ?: '-' }}: {{ number_format($total) }}
                            </span>
                        @empty
                            <span class="text-xs text-slate-500">No wave data imported yet.</span>
                        @endforelse
                    </div>
                </div>
            </div>

            <form action="{{ route('administration.backlog-waves.index') }}" method="GET"
                class="mt-5 grid grid-cols-1 gap-3 md:grid-cols-4">
                <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search wave no..."
                    class="rounded-lg border border-slate-300 px-3 py-2 text-sm md:col-span-2">
                <select name="warehouse_id" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">All Warehouses</option>
                    @foreach ($warehouses as $warehouse)
                        <option value="{{ $warehouse }}" @selected(($filters['warehouse_id'] ?? '') === $warehouse)>{{ $warehouse }}</option>
                    @endforeach
                </select>
                <div class="flex gap-2">
                    <button type="submit" class="wims-btn wims-btn-primary flex-1">Apply Filters</button>
                    <a href="{{ route('administration.backlog-waves.index') }}"
                        class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100">Reset</a>
                </div>
            </form>

            <div class="mt-6 overflow-x-auto rounded-xl border border-slate-200">
                <table class="wims-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Wave No</th>
                            <th>Wave Date</th>
                            <th>Wave Time</th>
                            <th>Wave Status</th>
                            <th>Description</th>
                            <th>Nama Picker</th>
                            <th>Goods Owner</th>
                            <th>Warehouse</th>
                            <th>Priority</th>
                            <th>Wave Rule</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $index => $wave)
                            <tr>
                                <td>{{ $rows->firstItem() + $index }}</td>
                                <td class="font-semibold text-slate-900">{{ $wave->wave_no }}</td>
                                <td>{{ $wave->add_time?->format('d M Y') ?? '-' }}</td>
                                <td>{{ $wave->add_time?->format('H:i:s') ?? '-' }}</td>
                                <td>
                                    <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-700">
                                        {{ $wave->wave_status ?? '-' }}
                                    </span>
                                </td>
                                <td>{{ $wave->description ?? '-' }}</td>
                                <td>{{ $wave->picker_name ?? '-' }}</td>
                                <td>{{ $wave->goods_owner ?? '-' }}</td>
                                <td>{{ $wave->warehouse_id ?? '-' }}</td>
                                <td>{{ $wave->priority ?? '-' }}</td>
                                <td>{{ $wave->wave_rule ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11">
                                    <div class="wims-empty-state">Belum ada wave Allocated dengan addTime sebelum
                                        {{ $cutoffDate->format('d M Y') }}. Upload file wave terlebih dahulu.</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $rows->links() }}
            </div>

            @if ($allocatedCount > 0)
                <form action="{{ route('administration.backlog-waves.clear') }}" method="POST" class="mt-5"
                    onsubmit="return confirm('Clear all backlog wave data?');">
                    @csrf
                    <button type="submit"
                        class="inline-flex items-center justify-center rounded-lg border border-red-300 px-4 py-2 text-sm font-semibold text-red-700 hover:bg-red-50">Clear
                        Backlog Data</button>
                </form>
            @endif
        </section>
    </main>
@endsection
