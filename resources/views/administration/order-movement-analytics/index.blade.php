@extends('layouts.operation')

@section('title', 'Order Movement Analytics - WIMS')

@section('content')
    <main class="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        <section class="wims-surface p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-blue-700">Administration</p>
                    <h1 class="wims-page-title">Order Movement Analytics</h1>
                    <p class="wims-page-subtitle">Pantau pergerakan order per jam, pending point per status, dan order yang
                        sudah selesai diproses.</p>
                    <p class="wims-breadcrumb">Administration / Order Movement Analytics</p>
                </div>
                <form action="{{ route('administration.order-movement-analytics.import') }}" method="POST"
                    enctype="multipart/form-data" class="w-full max-w-md rounded-xl border border-blue-200 bg-blue-50 p-3">
                    @csrf
                    <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-blue-800">Import Excel Order
                        Movement</label>
                    <div class="flex flex-col gap-2 sm:flex-row">
                        <input type="file" name="file" accept=".xlsx,.csv,.txt" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs">
                        <button type="submit" class="wims-btn wims-btn-primary whitespace-nowrap text-xs">Import</button>
                    </div>
                    <p class="mt-1 text-[11px] text-blue-700">Format XLSX, CSV, atau TXT. Tanggal acuan: kolom addTime.</p>
                </form>
            </div>

            @if (session('success'))
                <p class="mt-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('success') }}</p>
            @endif

            @if ($errors->any())
                <p class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</p>
            @endif

            <div class="mt-5 grid grid-cols-1 gap-4 xl:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)]">
                <form action="{{ route('administration.order-movement-analytics.index') }}" method="GET"
                    class="rounded-xl border border-slate-200 bg-white p-4">
                    <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p class="text-sm font-bold text-slate-800">Filter Analytics</p>
                            <p class="text-xs text-slate-500">Tanggal acuan addTime. Cutoff default 17:00.</p>
                        </div>
                        <a href="{{ route('administration.order-movement-analytics.index') }}"
                            class="text-xs font-semibold text-blue-700 hover:underline">Reset filter</a>
                    </div>

                    <div class="mt-3 grid grid-cols-1 gap-3 md:grid-cols-3">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-600">Tanggal</label>
                            <input type="date" name="date" value="{{ $filters['date'] }}"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-600">Cutoff Jam</label>
                            <input type="time" name="cutoff" value="{{ $filters['cutoff'] }}"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-600">Warehouse</label>
                            <select name="warehouse_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="">Semua Warehouse</option>
                                @foreach ($warehouses as $warehouse)
                                    <option value="{{ $warehouse }}" @selected($filters['warehouse_id'] === $warehouse)>{{ $warehouse }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-600">Goods Owner</label>
                            <select name="goods_owner" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="">Semua Goods Owner</option>
                                @foreach ($goodsOwners as $goodsOwner)
                                    <option value="{{ $goodsOwner }}" @selected($filters['goods_owner'] === $goodsOwner)>{{ $goodsOwner }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-600">Order Type</label>
                            <select name="order_type" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="">Semua Order Type</option>
                                @foreach ($orderTypes as $orderType)
                                    <option value="{{ $orderType }}" @selected($filters['order_type'] === $orderType)>{{ $orderType }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="flex items-end">
                            <button type="submit" class="wims-btn wims-btn-primary w-full">Terapkan Filter</button>
                        </div>
                    </div>

                    @if ($dates->isNotEmpty())
                        <div class="mt-4 border-t border-slate-100 pt-3">
                            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Tanggal tersedia</p>
                            <div class="mt-2 flex flex-wrap gap-2">
                                @foreach ($dates as $dateOption)
                                    <a href="{{ route('administration.order-movement-analytics.index', array_merge($filters, ['date' => $dateOption])) }}"
                                        class="rounded-full px-3 py-1 text-xs font-semibold {{ $filters['date'] === $dateOption ? 'bg-blue-700 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                                        {{ \Carbon\Carbon::parse($dateOption)->format('d M') }}
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </form>

                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm">
                    <p class="text-sm font-bold text-slate-800">Periode Analytics</p>
                    <p class="mt-2 text-2xl font-bold text-slate-900">{{ $dashboard['date']->format('d M Y') }}</p>
                    <p class="mt-1 text-slate-600">Cutoff <strong>{{ $dashboard['cutoff'] }}</strong> · data order sebelum
                        cutoff · window <strong>{{ $dashboard['window_hours'] }} jam</strong>.</p>
                    <div class="mt-3 flex flex-wrap gap-2 text-xs font-semibold">
                        <span class="rounded-full bg-white px-3 py-1 text-slate-700">Total
                            {{ number_format($dashboard['total_orders']) }}</span>
                        <span class="rounded-full bg-white px-3 py-1 text-emerald-700">Selesai
                            {{ number_format($dashboard['completed_orders']) }}</span>
                        <span class="rounded-full bg-white px-3 py-1 text-amber-700">Pending
                            {{ number_format($dashboard['pending_orders']) }}</span>
                    </div>
                    <p class="mt-3 rounded-lg bg-white px-3 py-2 text-xs text-slate-600">
                        Pending dihitung dari order yang belum berstatus <strong>Shipment Order Closed</strong>. Order
                        <strong>Shipment Order Cancelled</strong> dan <strong>Erp Cancel Flag = Yes</strong> tidak dihitung.
                    </p>
                </div>
            </div>

            @php
                $topGrowth = $dashboard['top_growth'];
                $topDrop = $dashboard['top_drop'];
            @endphp
            <div class="mt-6 flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 class="text-base font-bold uppercase tracking-wide text-slate-900">Indikator Utama</h2>
                    <p class="text-sm text-slate-600">Satu angka untuk satu indikator. Langsung baca hasilnya.</p>
                </div>
                <p class="text-xs font-semibold text-slate-500">
                    {{ number_format($dashboard['total_orders']) }} order · {{ $dashboard['window_hours'] }} jam window
                </p>
            </div>

            <div class="mt-3 grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-6">
                <article class="rounded-xl border border-slate-200 border-l-4 border-l-blue-500 bg-white p-4 shadow-sm shadow-slate-300/40">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Total Order</p>
                    <p class="mt-2 text-2xl font-bold text-slate-900">{{ number_format($dashboard['total_orders']) }}</p>
                    <p class="mt-1 text-xs text-slate-500">Masuk sebelum cutoff {{ $dashboard['cutoff'] }}</p>
                </article>

                <article class="rounded-xl border border-slate-200 border-l-4 border-l-indigo-500 bg-white p-4 shadow-sm shadow-slate-300/40">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Order per Jam</p>
                    <p class="mt-2 text-2xl font-bold text-slate-900">{{ number_format($dashboard['peak_hour_orders']) }}</p>
                    <p class="mt-1 text-xs text-slate-500">Puncak {{ $dashboard['peak_hour'] }}</p>
                </article>

                <article class="rounded-xl border border-slate-200 border-l-4 border-l-cyan-500 bg-white p-4 shadow-sm shadow-slate-300/40">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Rata-rata / Jam</p>
                    <p class="mt-2 text-2xl font-bold text-slate-900">{{ number_format($dashboard['average_per_hour'], 1) }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ number_format($dashboard['total_orders']) }} order ÷
                        {{ $dashboard['window_hours'] }} jam</p>
                </article>

                <article class="rounded-xl border border-slate-200 border-l-4 border-l-emerald-500 bg-white p-4 shadow-sm shadow-slate-300/40">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Kenaikan Tertinggi</p>
                    <p class="mt-2 text-2xl font-bold {{ $topGrowth ? 'text-emerald-700' : 'text-slate-900' }}">
                        {{ $topGrowth ? '+'.number_format($topGrowth['growth_percent'], 1).'%' : '-' }}</p>
                    <p class="mt-1 text-xs text-slate-500">
                        {{ $topGrowth ? $topGrowth['range'].' · +'.$topGrowth['delta'].' order' : 'Belum ada kenaikan' }}
                    </p>
                </article>

                <article class="rounded-xl border border-slate-200 border-l-4 border-l-amber-500 bg-white p-4 shadow-sm shadow-slate-300/40">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Pending Point</p>
                    <p class="mt-2 text-2xl font-bold text-amber-700">{{ number_format($dashboard['pending_orders']) }}</p>
                    <p class="mt-1 text-xs text-slate-500">Belum Shipment Order Closed</p>
                </article>

                <article class="rounded-xl border border-slate-200 border-l-4 border-l-green-600 bg-white p-4 shadow-sm shadow-slate-300/40">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Order Selesai</p>
                    <p class="mt-2 text-2xl font-bold text-emerald-700">{{ number_format($dashboard['completed_orders']) }}</p>
                    <p class="mt-1 text-xs text-slate-500">Completion {{ number_format($dashboard['completion_rate'], 1) }}%</p>
                </article>
            </div>

            <div class="mt-6 grid grid-cols-1 gap-4">
                <div class="rounded-xl border border-slate-200 bg-white p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 class="text-base font-bold uppercase tracking-wide text-slate-900">Pergerakan Order per Jam</h2>
                            <p class="text-sm text-slate-600">Order masuk berdasarkan addTime per rentang jam. Rentang terakhir
                                berakhir tepat di cutoff <strong>{{ $dashboard['cutoff'] }}</strong>.</p>
                        </div>
                        <div class="text-right">
                            <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">Rata-rata</p>
                            <p class="text-lg font-bold text-blue-700">{{ number_format($dashboard['average_per_hour'], 1) }}</p>
                        </div>
                    </div>

                    <div class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-2">
                        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2">
                            <p class="text-[10px] font-bold uppercase tracking-wide text-emerald-700">Kenaikan Tertinggi</p>
                            <p class="mt-1 text-sm font-semibold text-emerald-900">
                                {{ $topGrowth ? $topGrowth['range'].' · +'.$topGrowth['delta'].' order ('.number_format($topGrowth['growth_percent'], 1).'%)' : 'Belum ada kenaikan' }}
                            </p>
                        </div>
                        <div class="rounded-lg border border-red-200 bg-red-50 px-3 py-2">
                            <p class="text-[10px] font-bold uppercase tracking-wide text-red-700">Penurunan Tertinggi</p>
                            <p class="mt-1 text-sm font-semibold text-red-900">
                                {{ $topDrop ? $topDrop['range'].' · '.$topDrop['delta'].' order ('.number_format($topDrop['growth_percent'], 1).'%)' : 'Tidak ada penurunan' }}
                            </p>
                        </div>
                    </div>

                    @php $maxHourOrders = collect($dashboard['hourly'])->max('orders') ?: 1; @endphp
                    <div class="mt-4 overflow-x-auto">
                        <div class="grid min-h-44 items-end gap-2 pb-2"
                            style="grid-template-columns: repeat({{ count($dashboard['hourly']) }}, minmax(62px, 1fr));">
                            @foreach ($dashboard['hourly'] as $hour)
                                <div class="flex flex-col items-center"
                                    title="{{ $hour['range'] }} · {{ $hour['orders'] }} orders · {{ $hour['completed'] }} selesai">
                                    <p class="text-[10px] font-bold text-slate-700">{{ $hour['orders'] }}</p>
                                    <div class="w-full rounded-t bg-blue-500"
                                        style="height: {{ max(4, round($hour['orders'] / $maxHourOrders * 130)) }}px"></div>
                                    <p class="mt-1 whitespace-nowrap text-[9px] text-slate-500">{{ $hour['range'] }}</p>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="mt-3 overflow-x-auto">
                        <table class="wims-table min-w-full">
                            <thead>
                                <tr>
                                    <th>Rentang Jam</th>
                                    <th>Orders</th>
                                    <th>Selesai</th>
                                    <th>Pending</th>
                                    <th>Delta</th>
                                    <th>Kenaikan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($dashboard['hourly'] as $hour)
                                    @php
                                        $deltaClass = $hour['delta'] > 0 ? 'text-emerald-600' : ($hour['delta'] < 0 ? 'text-red-600' : 'text-slate-500');
                                        $growthClass = $hour['growth_percent'] > 0 ? 'text-emerald-600' : ($hour['growth_percent'] < 0 ? 'text-red-600' : 'text-slate-500');
                                    @endphp
                                    <tr>
                                        <td class="whitespace-nowrap font-semibold">{{ $hour['range'] }}</td>
                                        <td>{{ number_format($hour['orders']) }}</td>
                                        <td>{{ number_format($hour['completed']) }}</td>
                                        <td>{{ number_format($hour['pending']) }}</td>
                                        <td class="{{ $deltaClass }}">{{ $hour['delta'] > 0 ? '+' : '' }}{{ number_format($hour['delta']) }}</td>
                                        <td class="{{ $growthClass }}">{{ $hour['growth_percent'] > 0 ? '+' : '' }}{{ number_format($hour['growth_percent'], 1) }}%</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="space-y-4">
                    <div class="rounded-xl border border-slate-200 bg-white p-4">
                        <h2 class="text-base font-bold uppercase tracking-wide text-slate-900">Status Flow</h2>
                        <p class="text-sm text-slate-600">Distribusi status order saat ini.</p>
                        <div class="mt-3 space-y-2">
                            @foreach ($dashboard['status_flow'] as $stage)
                                <div class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2">
                                    <div>
                                        <p class="text-sm font-semibold text-slate-800">{{ $stage['label'] }}</p>
                                        <p class="text-[11px] text-slate-500">{{ number_format($stage['percent'], 1) }}%</p>
                                    </div>
                                    <p class="text-base font-bold text-slate-900">{{ number_format($stage['count']) }}</p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-6 rounded-xl border border-slate-200 bg-white p-4">
                <h2 class="text-base font-bold uppercase tracking-wide text-slate-900">Pending Point per Warehouse</h2>
                <p class="text-sm text-slate-600">Sebaran pending order berdasarkan warehouse dan status.</p>
                <div class="mt-3 overflow-x-auto">
                    <table class="wims-table min-w-full">
                        <thead>
                            <tr>
                                <th>Warehouse</th>
                                @foreach ($dashboard['pending_stages'] as $stage)
                                    <th>{{ $stage['label'] }}</th>
                                @endforeach
                                <th>Total Pending</th>
                                <th>Selesai</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($dashboard['pending_by_warehouse'] as $warehouse)
                                <tr>
                                    <td class="font-semibold text-slate-900">{{ $warehouse['warehouse_id'] }}</td>
                                    @foreach ($dashboard['pending_stages'] as $stage)
                                        <td>{{ number_format($warehouse['stages'][$stage['key']] ?? 0) }}</td>
                                    @endforeach
                                    <td class="font-semibold text-amber-700">{{ number_format($warehouse['pending']) }}</td>
                                    <td>{{ number_format($warehouse['completed']) }}</td>
                                    <td class="font-semibold">{{ number_format($warehouse['total']) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ 4 + count($dashboard['pending_stages']) }}">
                                        <div class="wims-empty-state">Belum ada data order pada filter ini.</div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            </section>
    </main>
@endsection