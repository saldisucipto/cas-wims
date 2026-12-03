<?php

namespace App\Services\OrderMovement;

use App\Models\OrderMovement;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class OrderMovementAnalyticsService
{
    /**
     * @param  array{date:string,cutoff:string,warehouse_id?:string,goods_owner?:string,order_type?:string}  $filters
     * @return array<string, mixed>
     */
    public function dashboard(array $filters): array
    {
        $date = Carbon::parse($filters['date'])->startOfDay();
        $cutoff = $filters['cutoff'] ?? '17:00';
        $cutoffAt = $date->copy()->setTimeFromTimeString($cutoff);

        $orders = $this->baseQuery($filters, $date, $cutoffAt)->get();

        $totalOrders = $orders->count();
        $completedOrders = $orders->filter(fn (OrderMovement $order): bool => $order->isCompleted())->count();
        $pendingOrders = $totalOrders - $completedOrders;

        $hourly = $this->hourlyMovement($orders, $date, $cutoffAt);
        $windowHours = max(1, count($hourly));
        $totalHourlyOrders = collect($hourly)->sum('orders');
        $peak = collect($hourly)->sortByDesc('orders')->first();
        $growthRows = collect($hourly)->filter(fn (array $hour): bool => $hour['delta'] !== 0);
        $topGrowth = $growthRows->filter(fn (array $hour): bool => $hour['delta'] > 0)->sortByDesc('growth_percent')->first();
        $topDrop = $growthRows->filter(fn (array $hour): bool => $hour['delta'] < 0)->sortBy('growth_percent')->first();

        $statusFlow = $this->statusFlow($orders);
        $pendingStages = collect($statusFlow)
            ->filter(fn (array $stage): bool => in_array($stage['key'], OrderMovement::PENDING_STAGE_ORDER, true))
            ->values();
        $pendingByWarehouse = $this->pendingByWarehouse($orders);
        $pendingOrderDetails = $orders
            ->reject(fn (OrderMovement $order): bool => $order->isCompleted())
            ->sortBy('add_time')
            ->take(100)
            ->map(fn (OrderMovement $order): array => [
                'order_no' => $order->order_no,
                'status_label' => $order->statusLabel(),
                'status_key' => $order->statusKey(),
                'add_time' => $order->add_time,
                'warehouse_id' => $order->warehouse_id,
                'goods_owner' => $order->goods_owner,
                'wave_no' => $order->wave_no,
                'carrier_name' => $order->carrier_name,
                'age_hours' => $order->add_time ? (int) floor($order->add_time->diffInHours(now())) : null,
            ])
            ->values();

        return [
            'date' => $date,
            'cutoff' => $cutoff,
            'cutoff_at' => $cutoffAt,
            'total_orders' => $totalOrders,
            'completed_orders' => $completedOrders,
            'pending_orders' => $pendingOrders,
            'completion_rate' => $totalOrders > 0 ? round(($completedOrders / $totalOrders) * 100, 1) : 0.0,
            'average_per_hour' => round($totalHourlyOrders / $windowHours, 1),
            'window_hours' => $windowHours,
            'peak_hour' => $peak['hour'] ?? '-',
            'peak_hour_range' => $peak['range'] ?? '-',
            'peak_hour_orders' => $peak['orders'] ?? 0,
            'top_growth' => $topGrowth,
            'top_drop' => $topDrop,
            'hourly' => $hourly,
            'status_flow' => $statusFlow,
            'pending_stages' => $pendingStages,
            'pending_by_warehouse' => $pendingByWarehouse,
            'pending_order_details' => $pendingOrderDetails,
            'pending_order_details_total' => $pendingOrders,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function baseQuery(array $filters, Carbon $date, Carbon $cutoffAt)
    {
        $query = OrderMovement::query()
            ->analyticsEligible()
            ->where('add_time', '>=', $date->copy()->startOfDay())
            ->where('add_time', '<', $cutoffAt);

        if (! empty($filters['warehouse_id'])) {
            $query->where('warehouse_id', $filters['warehouse_id']);
        }

        if (! empty($filters['goods_owner'])) {
            $query->where('goods_owner', $filters['goods_owner']);
        }

        if (! empty($filters['order_type'])) {
            $query->where('order_type', $filters['order_type']);
        }

        return $query;
    }

    /**
     * @param  Collection<int, OrderMovement>  $orders
     * @return array<int, array<string, mixed>>
     */
    private function hourlyMovement(Collection $orders, Carbon $date, Carbon $cutoffAt): array
    {
        $windowMinutes = max(60, (int) ceil($date->diffInMinutes($cutoffAt, false)));
        $windowHours = (int) ceil($windowMinutes / 60);

        $ordersByHour = $orders->groupBy(fn (OrderMovement $order): int => (int) $order->add_time->format('G'));
        $completedByHour = $orders
            ->filter(fn (OrderMovement $order): bool => $order->isCompleted())
            ->groupBy(fn (OrderMovement $order): int => (int) $order->add_time->format('G'));

        $rows = [];
        $previous = 0;

        for ($hour = 0; $hour < $windowHours; $hour++) {
            $count = $ordersByHour->get($hour, collect())->count();
            $completed = $completedByHour->get($hour, collect())->count();
            $delta = $count - $previous;
            $growth = $previous > 0
                ? round(($delta / $previous) * 100, 1)
                : ($count > 0 ? 100.0 : 0.0);

            $hourLabel = str_pad((string) $hour, 2, '0', STR_PAD_LEFT).':00';
            $hourEndLabel = str_pad((string) ($hour + 1), 2, '0', STR_PAD_LEFT).':00';

            $rows[] = [
                'hour' => $hourLabel,
                'range' => $hourLabel.' - '.$hourEndLabel,
                'orders' => $count,
                'completed' => $completed,
                'pending' => $count - $completed,
                'delta' => $delta,
                'growth_percent' => $growth,
            ];

            $previous = $count;
        }

        return $rows;
    }

    /**
     * @param  Collection<int, OrderMovement>  $orders
     * @return array<int, array<string, mixed>>
     */
    private function statusFlow(Collection $orders): array
    {
        $groups = $orders->groupBy(fn (OrderMovement $order): string => $order->statusKey());
        $total = max(1, $orders->count());
        $flow = [];

        foreach (OrderMovement::STAGE_ORDER as $key) {
            $count = $groups->get($key, collect())->count();

            $flow[$key] = [
                'key' => $key,
                'label' => OrderMovement::STATUS_LABELS[$key],
                'count' => $count,
                'percent' => round(($count / $total) * 100, 1),
            ];
        }

        foreach ($groups as $key => $group) {
            if (isset($flow[$key]) || $key === '') {
                continue;
            }

            $count = $group->count();
            $flow[$key] = [
                'key' => $key,
                'label' => $group->first()->statusLabel(),
                'count' => $count,
                'percent' => round(($count / $total) * 100, 1),
            ];
        }

        return array_values($flow);
    }

    /**
     * @param  Collection<int, OrderMovement>  $orders
     * @return array<int, array<string, mixed>>
     */
    private function pendingByWarehouse(Collection $orders): array
    {
        return $orders
            ->groupBy(fn (OrderMovement $order): string => (string) ($order->warehouse_id ?: 'Tanpa Warehouse'))
            ->map(function (Collection $group, string $warehouse): array {
                $stages = [];

                foreach (OrderMovement::PENDING_STAGE_ORDER as $key) {
                    $stages[$key] = $group->filter(fn (OrderMovement $order): bool => $order->statusKey() === $key)->count();
                }

                $completed = $group->filter(fn (OrderMovement $order): bool => $order->isCompleted())->count();
                $pending = $group->count() - $completed;

                return [
                    'warehouse_id' => $warehouse,
                    'total' => $group->count(),
                    'pending' => $pending,
                    'completed' => $completed,
                    'stages' => $stages,
                ];
            })
            ->sortByDesc('pending')
            ->values()
            ->all();
    }
}
