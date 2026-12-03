<?php

use App\Models\OrderMovement;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

uses(RefreshDatabase::class);

beforeEach(function () {
    Carbon::setTestNow('2026-12-02 18:00:00');
});

afterEach(function () {
    Carbon::setTestNow();
});

function orderMovementRows(): array
{
    return [
        ['OrderNO', 'Order Type', 'SO Status', 'Goods Owner', 'Warehouse ID', 'Erp Cancel Flag', 'addTime', 'WaveNO', 'Carrier Name'],
        ['SO-1', 'SO', 'Create SO', 'W3KSW', 'INCAS001', 'No', '2026-12-02 08:15:00', '-', 'J&T - Express'],
        ['SO-2', 'SO', 'Allocated', 'W3KSW', 'INCAS002', 'No', '2026-12-02 08:30:00', 'W-2', 'GTL - Reguler'],
        ['SO-3', 'SO', 'Allocated', 'W3KSW', 'INCAS001', 'No', '2026-12-02 08:45:00', 'W-3', 'J&T - Express'],
        ['SO-4', 'SO', 'Picked', 'W3KSW', 'INCAS001', 'No', '2026-12-02 09:10:00', 'W-4', 'GTL - Reguler'],
        ['SO-5', 'SO', 'Cartonized', 'W3KSW', 'INCAS001', 'No', '2026-12-02 10:20:00', 'W-5', 'J&T - Express'],
        ['SO-6', 'SO', 'Shipment Order Closed', 'W3KSW', 'INCAS001', 'No', '2026-12-02 11:30:00', 'W-6', 'GTL - Reguler'],
        ['SO-CANCELLED', 'SO', 'Shipment Order Cancelled', 'W3KSW', 'INCAS001', 'No', '2026-12-02 12:00:00', '-', 'J&T - Express'],
        ['SO-ERP-CANCELLED', 'SO', 'Create SO', 'W3KSW', 'INCAS001', 'Yes', '2026-12-02 13:00:00', '-', 'J&T - Express'],
        ['SO-AFTER-CUTOFF', 'SO', 'Create SO', 'W3KSW', 'INCAS001', 'No', '2026-12-02 17:30:00', '-', 'J&T - Express'],
        ['SO-AFTER-CUTOFF-2', 'SO', 'Allocated', 'W3KSW', 'INCAS001', 'No', '2026-12-02 18:00:00', 'W-9', 'GTL - Reguler'],
        ['SO-YESTERDAY', 'SO', 'Create SO', 'W3KSW', 'INCAS001', 'No', '2026-12-01 09:00:00', '-', 'J&T - Express'],
    ];
}

function orderMovementFile(): UploadedFile
{
    $content = collect(orderMovementRows())
        ->map(fn (array $row): string => implode("\t", $row))
        ->implode("\n");

    return UploadedFile::fake()->createWithContent('order-movement.txt', $content);
}

test('order movement analytics page requires administrator', function () {
    $this->get(route('administration.order-movement-analytics.index'))
        ->assertRedirect(route('administration.login'));
});

test('import maps order statuses and dashboard excludes cancelled and uses 17 cutoff', function () {
    $this->actingAs(User::factory()->create(['role' => 'Administrator']));

    $this->post(route('administration.order-movement-analytics.import'), [
        'file' => orderMovementFile(),
    ])->assertRedirect(route('administration.order-movement-analytics.index'));

    $this->assertDatabaseHas('order_movements', [
        'order_no' => 'SO-CANCELLED',
        'so_status' => 'Shipment Order Cancelled',
    ]);
    $this->assertDatabaseHas('order_movements', [
        'order_no' => 'SO-ERP-CANCELLED',
        'erp_cancel_flag' => 'Yes',
    ]);

    $this->get(route('administration.order-movement-analytics.index'))
        ->assertOk()
        ->assertViewHas('dashboard', function (array $dashboard): bool {
            expect($dashboard['total_orders'])->toBe(6)
                ->and($dashboard['completed_orders'])->toBe(1)
                ->and($dashboard['pending_orders'])->toBe(5)
                ->and($dashboard['average_per_hour'])->toBe(0.4)
                ->and($dashboard['peak_hour'])->toBe('08:00')
                ->and($dashboard['peak_hour_orders'])->toBe(3)
                ->and(collect($dashboard['hourly'])->last()['range'])->toBe('16:00 - 17:00')
                ->and($dashboard['top_growth']['range'])->toBe('08:00 - 09:00')
                ->and($dashboard['top_growth']['delta'])->toBe(3)
                ->and($dashboard['top_drop']['range'])->toBe('12:00 - 13:00')
                ->and($dashboard['top_drop']['growth_percent'])->toBe(-100.0);

            $flow = collect($dashboard['status_flow'])->keyBy('key');
            expect($flow['create so']['count'])->toBe(1)
                ->and($flow['allocated']['count'])->toBe(2)
                ->and($flow['picked']['count'])->toBe(1)
                ->and($flow['cartonized']['count'])->toBe(1)
                ->and($flow['shipment order closed']['count'])->toBe(1)
                ->and($flow['create so']['label'])->toBe('Order Baru')
                ->and($flow['allocated']['label'])->toBe('Task Picking')
                ->and($flow['picked']['label'])->toBe('Task Packing')
                ->and($flow['cartonized']['label'])->toBe('Task yang sudah di packing')
                ->and($flow['shipment order closed']['label'])->toBe('Selesai');

            return true;
        })
        ->assertDontSee('SO-CANCELLED')
        ->assertDontSee('SO-ERP-CANCELLED')
        ->assertDontSee('SO-AFTER-CUTOFF');
});

test('analytics filters by warehouse, date, and cutoff', function () {
    $this->actingAs(User::factory()->create(['role' => 'Administrator']));
    $this->post(route('administration.order-movement-analytics.import'), ['file' => orderMovementFile()]);

    $this->get(route('administration.order-movement-analytics.index', ['warehouse_id' => 'INCAS002']))
        ->assertOk()
        ->assertViewHas('dashboard', fn (array $dashboard): bool => $dashboard['total_orders'] === 1);

    $this->get(route('administration.order-movement-analytics.index', ['date' => '2026-12-01']))
        ->assertOk()
        ->assertViewHas('dashboard', fn (array $dashboard): bool => $dashboard['total_orders'] === 1);

    $this->get(route('administration.order-movement-analytics.index', ['cutoff' => '09:00']))
        ->assertOk()
        ->assertViewHas('dashboard', fn (array $dashboard): bool => $dashboard['total_orders'] === 3);
});

test('import updates existing order status instead of creating a duplicate', function () {
    $this->actingAs(User::factory()->create(['role' => 'Administrator']));
    $this->post(route('administration.order-movement-analytics.import'), ['file' => orderMovementFile()]);

    $order = OrderMovement::query()->where('order_no', 'SO-1')->firstOrFail();
    expect($order->statusLabel())->toBe('Order Baru');

    $rows = orderMovementRows();
    $rows[1][2] = 'Allocated';

    $this->post(route('administration.order-movement-analytics.import'), [
        'file' => UploadedFile::fake()->createWithContent(
            'order-movement.txt',
            collect($rows)->map(fn (array $row): string => implode("\t", $row))->implode("\n")
        ),
    ])->assertRedirect(route('administration.order-movement-analytics.index'));

    expect($order->fresh()->statusLabel())->toBe('Task Picking');
    $this->assertDatabaseCount('order_movements', 11);
});
