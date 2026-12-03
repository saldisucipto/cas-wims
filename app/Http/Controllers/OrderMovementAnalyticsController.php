<?php

namespace App\Http\Controllers;

use App\Models\OrderMovement;
use App\Services\OrderMovement\OrderMovementAnalyticsService;
use App\Services\OrderMovement\OrderMovementImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\File;

class OrderMovementAnalyticsController extends Controller
{
    public function __construct(
        private OrderMovementAnalyticsService $analytics,
        private OrderMovementImportService $importService,
    ) {}

    public function index(Request $request)
    {
        if ($redirect = $this->ensureAdmin()) {
            return $redirect;
        }

        $data = $request->validate([
            'date' => ['nullable', 'date'],
            'cutoff' => ['nullable', 'date_format:H:i'],
            'warehouse_id' => ['nullable', 'string', 'max:100'],
            'goods_owner' => ['nullable', 'string', 'max:100'],
            'order_type' => ['nullable', 'string', 'max:100'],
        ]);

        $filters = [
            'date' => $data['date'] ?? today()->toDateString(),
            'cutoff' => $data['cutoff'] ?? '17:00',
            'warehouse_id' => $data['warehouse_id'] ?? '',
            'goods_owner' => $data['goods_owner'] ?? '',
            'order_type' => $data['order_type'] ?? '',
        ];

        return view('administration.order-movement-analytics.index', [
            'dashboard' => $this->analytics->dashboard($filters),
            'filters' => $filters,
            'warehouses' => OrderMovement::query()->distinct()->whereNotNull('warehouse_id')->orderBy('warehouse_id')->pluck('warehouse_id'),
            'goodsOwners' => OrderMovement::query()->distinct()->whereNotNull('goods_owner')->orderBy('goods_owner')->pluck('goods_owner'),
            'orderTypes' => OrderMovement::query()->distinct()->whereNotNull('order_type')->orderBy('order_type')->pluck('order_type'),
            'dates' => OrderMovement::query()
                ->selectRaw('DATE(add_time) as movement_date')
                ->whereNotNull('add_time')
                ->distinct()
                ->orderByDesc('movement_date')
                ->limit(14)
                ->pluck('movement_date'),
        ]);
    }

    public function import(Request $request)
    {
        if ($redirect = $this->ensureAdmin()) {
            return $redirect;
        }

        $request->validate([
            'file' => ['required', File::types(['xlsx', 'csv', 'txt'])->max('30mb')],
        ]);

        $result = $this->importService->import($request->file('file'));

        return redirect()
            ->route('administration.order-movement-analytics.index')
            ->with('success', "Order movement import completed. {$result['created']} created, {$result['updated']} updated, {$result['skipped']} skipped, {$result['excluded']} excluded as cancelled.");
    }

    private function ensureAdmin()
    {
        if (! Auth::check() || Auth::user()->role !== 'Administrator') {
            return redirect()->route('administration.login');
        }

        return null;
    }
}
