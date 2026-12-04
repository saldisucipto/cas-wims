<?php

use App\Models\Consumable;
use App\Models\ConsumableRequest;
use App\Models\DailyWorker;
use App\Models\StockTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function leaderPanelWorker(string $name = 'Leader Test Worker', string $code = 'LEADER-EMP-1'): DailyWorker
{
    return DailyWorker::query()->create([
        'employee_code' => $code,
        'name' => $name,
        'function' => 'Outbound',
        'division' => 'Outbound',
        'position' => 'Picker',
        'status' => 'Active',
        'is_active' => true,
    ]);
}

function pendingConsumableRequest(DailyWorker $worker, string $number): ConsumableRequest
{
    return ConsumableRequest::query()->create([
        'request_number' => $number,
        'daily_worker_id' => $worker->id,
        'status' => 'Pending',
        'requested_at' => now(),
    ]);
}

test('leader can validate all pending consumable requests at once', function () {
    $leader = User::factory()->create(['role' => 'Leader']);
    $worker = leaderPanelWorker();
    $consumable = Consumable::query()->create(['name' => 'Sarung Tangan', 'stock' => 10, 'unit' => 'Pcs']);

    $firstRequest = pendingConsumableRequest($worker, 'REQ-001');
    $firstRequest->items()->create(['consumable_id' => $consumable->id, 'quantity' => 2]);

    $secondRequest = pendingConsumableRequest($worker, 'REQ-002');
    $secondRequest->items()->create(['consumable_id' => $consumable->id, 'quantity' => 3]);

    $rejectedRequest = ConsumableRequest::query()->create([
        'request_number' => 'REQ-003',
        'daily_worker_id' => $worker->id,
        'status' => 'Rejected',
        'requested_at' => now(),
        'rejected_at' => now(),
    ]);

    $this->actingAs($leader)
        ->postJson(route('leader.requests.validate-all'))
        ->assertSuccessful()
        ->assertJson(['message' => '2 consumable request berhasil divalidasi.']);

    expect($firstRequest->fresh()->status)->toBe('Validated')
        ->and($secondRequest->fresh()->status)->toBe('Validated')
        ->and($rejectedRequest->fresh()->status)->toBe('Rejected')
        ->and($consumable->fresh()->stock)->toBe(5)
        ->and(StockTransaction::query()->count())->toBe(2);
});

test('bulk validation rolls back when stock is insufficient', function () {
    $leader = User::factory()->create(['role' => 'Leader']);
    $worker = leaderPanelWorker();
    $sufficient = Consumable::query()->create(['name' => 'Masker', 'stock' => 10, 'unit' => 'Pcs']);
    $insufficient = Consumable::query()->create(['name' => 'Lakban', 'stock' => 1, 'unit' => 'Pcs']);

    $firstRequest = pendingConsumableRequest($worker, 'REQ-101');
    $firstRequest->items()->create(['consumable_id' => $sufficient->id, 'quantity' => 2]);

    $secondRequest = pendingConsumableRequest($worker, 'REQ-102');
    $secondRequest->items()->create(['consumable_id' => $insufficient->id, 'quantity' => 5]);

    $this->actingAs($leader)
        ->postJson(route('leader.requests.validate-all'))
        ->assertStatus(422)
        ->assertJson(['message' => 'Stok Lakban tidak mencukupi untuk divalidasi.']);

    expect($firstRequest->fresh()->status)->toBe('Pending')
        ->and($secondRequest->fresh()->status)->toBe('Pending')
        ->and($sufficient->fresh()->stock)->toBe(10)
        ->and($insufficient->fresh()->stock)->toBe(1)
        ->and(StockTransaction::query()->count())->toBe(0);
});

test('bulk validation fails when there are no pending requests', function () {
    $leader = User::factory()->create(['role' => 'Leader']);

    $this->actingAs($leader)
        ->postJson(route('leader.requests.validate-all'))
        ->assertStatus(422)
        ->assertJson(['message' => 'Tidak ada consumable request yang menunggu validasi.']);
});
