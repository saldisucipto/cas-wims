<?php

use App\Models\BacklogWave;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

uses(RefreshDatabase::class);

beforeEach(function () {
    Carbon::setTestNow('2026-12-01 06:00:00');
});

afterEach(function () {
    Carbon::setTestNow();
});

function backlogWaveRows(): array
{
    return [
        ['WaveNO', 'Goods Owner', 'addTime', 'Wave Status', 'Descr', 'Priority', 'Wave Rule', 'Warehouse ID'],
        ['WCAS-NEW', 'W3KSW', '2026-11-30 17:00:00', 'Allocated', 'Newest allocated', '3', 'MIMO 4', 'INCAS001'],
        ['WCAS-OLD', 'W3KSW', '2026-11-30 16:45:00', 'Allocated', 'Oldest allocated', '3', 'MIMO 4', 'INCAS001'],
        ['WCAS-PICKED', 'W3KSW', '2026-11-30 15:00:00', 'Picked', 'Already picked', '3', 'MIMO 4', 'INCAS001'],
        ['WCAS-CREATE', 'W3KSW', '2026-11-30 14:00:00', 'Create SO', 'Still create SO', '3', 'MIMO 4', 'INCAS001'],
        ['WCAS-TODAY', 'W3KSW', '2026-12-01 06:00:00', 'Allocated', 'Today allocated', '3', 'MIMO 4', 'INCAS001'],
    ];
}

function backlogWaveFile(): UploadedFile
{
    $content = collect(backlogWaveRows())
        ->map(fn (array $row): string => implode("\t", $row))
        ->implode("\n");

    return UploadedFile::fake()->createWithContent('waves.txt', $content);
}

test('backlog wave page requires administrator', function () {
    $this->get(route('administration.backlog-waves.index'))
        ->assertRedirect(route('administration.login'));
});

test('import stores every wave and index shows only allocated backlog before today ordered by add time', function () {
    $this->actingAs(User::factory()->create(['role' => 'Administrator']));

    $this->post(route('administration.backlog-waves.import'), [
        'file' => backlogWaveFile(),
    ])->assertRedirect(route('administration.backlog-waves.index'));

    $this->assertDatabaseCount('backlog_waves', 5);
    $this->assertDatabaseHas('backlog_waves', [
        'wave_no' => 'WCAS-PICKED',
        'wave_status' => 'Picked',
    ]);

    $oldest = BacklogWave::query()->where('wave_no', 'WCAS-OLD')->first();
    expect($oldest->description)->toBe('Oldest allocated')
        ->and($oldest->add_time->format('Y-m-d H:i:s'))->toBe('2026-11-30 16:45:00');

    $this->get(route('administration.backlog-waves.index'))
        ->assertOk()
        ->assertSeeInOrder(['WCAS-OLD', 'WCAS-NEW'])
        ->assertDontSee('WCAS-PICKED')
        ->assertDontSee('WCAS-CREATE')
        ->assertDontSee('WCAS-TODAY');
});

test('print page shows allocated waves in queue order with qr payload', function () {
    $this->actingAs(User::factory()->create(['role' => 'Administrator']));
    $this->post(route('administration.backlog-waves.import'), ['file' => backlogWaveFile()]);

    $this->get(route('administration.backlog-waves.print'))
        ->assertOk()
        ->assertSee('Nama Picker')
        ->assertSee('class="picker-input"', false)
        ->assertSee('data-detail=', false)
        ->assertSeeInOrder(['WCAS-OLD', 'WCAS-NEW'])
        ->assertDontSee('WCAS-TODAY')
        ->assertSee('data-wave="WCAS-OLD"', false)
        ->assertSee('data-wave="WCAS-NEW"', false);
});

test('picker name is saved, prefilled on print, and preserved after reimport', function () {
    $this->actingAs(User::factory()->create(['role' => 'Administrator']));
    $this->post(route('administration.backlog-waves.import'), ['file' => backlogWaveFile()]);

    $wave = BacklogWave::query()->where('wave_no', 'WCAS-OLD')->firstOrFail();

    $this->postJson(route('administration.backlog-waves.picker', $wave), [
        'picker_name' => 'Budi',
    ])->assertOk()
        ->assertJson(['saved' => true, 'picker_name' => 'Budi']);

    $this->assertDatabaseHas('backlog_waves', [
        'id' => $wave->id,
        'picker_name' => 'Budi',
    ]);

    $this->get(route('administration.backlog-waves.print'))
        ->assertOk()
        ->assertSee('value="Budi"', false);

    $this->post(route('administration.backlog-waves.import'), ['file' => backlogWaveFile()]);

    expect($wave->fresh()->picker_name)->toBe('Budi');
});

test('picker name cannot be saved without administrator access', function () {
    $wave = BacklogWave::query()->create([
        'wave_no' => 'WCAS-UNAUTH',
        'add_time' => '2026-11-30 10:00:00',
        'wave_status' => 'Allocated',
    ]);

    $this->postJson(route('administration.backlog-waves.picker', $wave), [
        'picker_name' => 'Budi',
    ])->assertUnauthorized();

    expect($wave->fresh()->picker_name)->toBeNull();
});

test('export downloads only allocated waves', function () {
    $this->actingAs(User::factory()->create(['role' => 'Administrator']));
    $this->post(route('administration.backlog-waves.import'), ['file' => backlogWaveFile()]);

    $response = $this->get(route('administration.backlog-waves.export'));

    $response->assertSuccessful();
    $response->assertDownload();

    expect($response->headers->get('content-type'))
        ->toBe('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
});

test('administrator can clear backlog data', function () {
    $this->actingAs(User::factory()->create(['role' => 'Administrator']));
    $this->post(route('administration.backlog-waves.import'), ['file' => backlogWaveFile()]);

    $this->post(route('administration.backlog-waves.clear'))
        ->assertRedirect(route('administration.backlog-waves.index'));

    $this->assertDatabaseCount('backlog_waves', 0);
});
