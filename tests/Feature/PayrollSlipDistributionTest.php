<?php

use App\Mail\PayrollSlipMail;
use App\Models\PayrollBatch;
use App\Models\PayrollBatchEmployee;
use App\Models\User;
use App\Services\Payroll\PayrollExportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function createPayrollBatch(User $admin, array $overrides = []): PayrollBatch
{
    return PayrollBatch::query()->create([
        'batch_number' => 'PAY-TEST-001',
        'payroll_period_start' => '2026-11-01',
        'payroll_period_end' => '2026-11-15',
        'payroll_type' => 'Biweekly',
        'description' => 'Test batch',
        'status' => PayrollBatch::STATUS_IN_PROGRESS,
        'created_by' => $admin->id,
        'updated_by' => $admin->id,
        ...$overrides,
    ]);
}

function createPayrollEmployee(PayrollBatch $batch, User $admin, array $overrides = []): PayrollBatchEmployee
{
    return PayrollBatchEmployee::query()->create([
        'payroll_batch_id' => $batch->id,
        'employee_name' => 'Budi',
        'employee_email' => 'budi@example.com',
        'email_validation_status' => PayrollBatchEmployee::EMAIL_VALID,
        'delivery_method' => PayrollBatchEmployee::METHOD_ATTACHMENT,
        'file_status' => PayrollBatchEmployee::FILE_PENDING,
        'email_status' => PayrollBatchEmployee::EMAIL_DRAFT,
        'created_by' => $admin->id,
        'updated_by' => $admin->id,
        ...$overrides,
    ]);
}

test('administrator can create a payroll batch with a generated unique batch number', function () {
    $admin = User::factory()->create(['role' => 'Administrator']);

    $this->actingAs($admin)
        ->post(route('administration.payroll.batches.store'), [
            'payroll_period_start' => '2026-11-01',
            'payroll_period_end' => '2026-11-15',
            'payroll_type' => 'Biweekly',
            'description' => 'Payroll 01-15 November',
        ])
        ->assertRedirect();

    $batch = PayrollBatch::query()->firstOrFail();

    expect($batch->batch_number)->toStartWith('PAY-202611-')
        ->and($batch->status)->toBe(PayrollBatch::STATUS_DRAFT)
        ->and($batch->created_by)->toBe($admin->id);

    $this->assertDatabaseHas('payroll_audit_logs', [
        'payroll_batch_id' => $batch->id,
        'action' => 'BATCH_CREATED',
    ]);
});

test('administrator can preview and import employees including rows without email', function () {
    $admin = User::factory()->create(['role' => 'Administrator']);
    $batch = createPayrollBatch($admin);

    $file = UploadedFile::fake()->createWithContent(
        'payroll-employees.xlsx',
        buildPayrollImportWorkbook([
            ['Budi', 'BUDI@example.com'],
            ['Siti', ''],
            ['Budi', 'budi2@example.com'],
            ['Andi', 'not-an-email'],
        ])
    );

    $this->actingAs($admin)
        ->post(route('administration.payroll.employees.import', $batch), ['file' => $file])
        ->assertRedirect(route('administration.payroll.employees.import.preview', $batch));

    $this->actingAs($admin)
        ->get(route('administration.payroll.employees.import.preview', $batch))
        ->assertOk()
        ->assertSee('Budi')
        ->assertSee('Siti')
        ->assertSee('Invalid email address');

    $this->actingAs($admin)
        ->post(route('administration.payroll.employees.import.confirm', $batch))
        ->assertRedirect(route('administration.payroll.batches.show', $batch));

    $this->assertDatabaseHas('payroll_batch_employees', [
        'payroll_batch_id' => $batch->id,
        'employee_name' => 'Budi',
        'employee_email' => 'budi@example.com',
        'email_validation_status' => PayrollBatchEmployee::EMAIL_VALID,
    ]);

    $this->assertDatabaseHas('payroll_batch_employees', [
        'payroll_batch_id' => $batch->id,
        'employee_name' => 'Siti',
        'employee_email' => null,
        'email_validation_status' => PayrollBatchEmployee::EMAIL_MISSING,
    ]);

    $this->assertDatabaseHas('payroll_batch_employees', [
        'payroll_batch_id' => $batch->id,
        'employee_name' => 'Andi',
        'email_validation_status' => PayrollBatchEmployee::EMAIL_INVALID,
    ]);

    expect($batch->employees()->count())->toBe(3);
});

test('administrator can upload a pdf slip and use a google drive link as delivery method', function () {
    Storage::fake('local');
    $admin = User::factory()->create(['role' => 'Administrator']);
    $batch = createPayrollBatch($admin);
    $employee = createPayrollEmployee($batch, $admin);

    $this->actingAs($admin)
        ->post(route('administration.payroll.employees.slip.upload', [$batch, $employee]), [
            'payroll_slip' => UploadedFile::fake()->create('slip.pdf', 120, 'application/pdf'),
        ])
        ->assertRedirect();

    $employee->refresh();

    expect($employee->file_status)->toBe(PayrollBatchEmployee::FILE_UPLOADED)
        ->and($employee->email_status)->toBe(PayrollBatchEmployee::EMAIL_READY)
        ->and($employee->payroll_slip_path)->not->toBeNull();

    Storage::disk('local')->assertExists($employee->payroll_slip_path);

    $this->actingAs($admin)
        ->post(route('administration.payroll.employees.delivery', [$batch, $employee]), [
            'delivery_method' => PayrollBatchEmployee::METHOD_GOOGLE_DRIVE,
            'google_drive_url' => 'https://evil.example.com/file',
        ])
        ->assertSessionHasErrors('google_drive_url');

    $this->actingAs($admin)
        ->post(route('administration.payroll.employees.delivery', [$batch, $employee]), [
            'delivery_method' => PayrollBatchEmployee::METHOD_GOOGLE_DRIVE,
            'google_drive_url' => 'https://drive.google.com/file/d/abc123/view',
        ])
        ->assertRedirect();

    $employee->refresh();

    expect($employee->delivery_method)->toBe(PayrollBatchEmployee::METHOD_GOOGLE_DRIVE)
        ->and($employee->google_drive_url)->toBe('https://drive.google.com/file/d/abc123/view')
        ->and($employee->payroll_slip_path)->toBeNull();

    $this->assertDatabaseHas('payroll_audit_logs', [
        'payroll_batch_id' => $batch->id,
        'action' => 'DRIVE_LINK_UPDATED',
    ]);
});

test('bulk email preview and send skips ineligible employees and prevents duplicate sends', function () {
    Mail::fake();
    Storage::fake('local');

    $admin = User::factory()->create(['role' => 'Administrator']);
    $batch = createPayrollBatch($admin);

    $eligibleOne = createPayrollEmployee($batch, $admin, [
        'employee_name' => 'Budi',
        'employee_email' => 'budi@example.com',
        'payroll_slip_path' => 'payroll-slips/'.'budi.pdf',
        'file_status' => PayrollBatchEmployee::FILE_UPLOADED,
        'email_status' => PayrollBatchEmployee::EMAIL_READY,
    ]);
    $eligibleTwo = createPayrollEmployee($batch, $admin, [
        'employee_name' => 'Siti',
        'employee_email' => 'siti@example.com',
        'payroll_slip_path' => 'payroll-slips/'.'siti.pdf',
        'file_status' => PayrollBatchEmployee::FILE_UPLOADED,
        'email_status' => PayrollBatchEmployee::EMAIL_READY,
    ]);
    createPayrollEmployee($batch, $admin, [
        'employee_name' => 'Andi',
        'employee_email' => null,
        'email_validation_status' => PayrollBatchEmployee::EMAIL_MISSING,
        'file_status' => PayrollBatchEmployee::FILE_UPLOADED,
    ]);

    Storage::disk('local')->put($eligibleOne->payroll_slip_path, '%PDF-1.4 test');
    Storage::disk('local')->put($eligibleTwo->payroll_slip_path, '%PDF-1.4 test');

    $this->actingAs($admin)
        ->get(route('administration.payroll.distribution.summary', $batch))
        ->assertOk()
        ->assertSee('Employees ready to receive email')
        ->assertSee('Employees skipped / without email');

    $this->actingAs($admin)
        ->post(route('administration.payroll.distribution.send', $batch))
        ->assertRedirect(route('administration.payroll.batches.show', $batch));

    expect(Mail::sent(PayrollSlipMail::class)->count())->toBe(2);
    expect($eligibleOne->refresh()->email_status)->toBe(PayrollBatchEmployee::EMAIL_SENT)
        ->and($eligibleTwo->refresh()->email_status)->toBe(PayrollBatchEmployee::EMAIL_SENT);

    $this->assertDatabaseHas('payroll_email_logs', [
        'payroll_batch_id' => $batch->id,
        'status' => PayrollBatchEmployee::EMAIL_SENT,
    ]);

    $this->actingAs($admin)
        ->post(route('administration.payroll.distribution.send', $batch))
        ->assertSessionHas('error');

    expect(Mail::sent(PayrollSlipMail::class)->count())->toBe(2);
});

test('retry failed emails only resends failed employees and records resend status', function () {
    Mail::fake();
    Storage::fake('local');

    $admin = User::factory()->create(['role' => 'Administrator']);
    $batch = createPayrollBatch($admin);

    $sentEmployee = createPayrollEmployee($batch, $admin, [
        'employee_name' => 'Already Sent',
        'employee_email' => 'sent@example.com',
        'payroll_slip_path' => 'payroll-slips/sent.pdf',
        'file_status' => PayrollBatchEmployee::FILE_UPLOADED,
        'email_status' => PayrollBatchEmployee::EMAIL_SENT,
        'sent_at' => now()->subDay(),
    ]);

    $failedEmployee = createPayrollEmployee($batch, $admin, [
        'employee_name' => 'Failed Employee',
        'employee_email' => 'failed@example.com',
        'payroll_slip_path' => 'payroll-slips/failed.pdf',
        'file_status' => PayrollBatchEmployee::FILE_UPLOADED,
        'email_status' => PayrollBatchEmployee::EMAIL_FAILED,
        'retry_count' => 1,
        'last_error' => 'SMTP timeout',
    ]);

    Storage::disk('local')->put($failedEmployee->payroll_slip_path, '%PDF-1.4 test');

    $this->actingAs($admin)
        ->post(route('administration.payroll.distribution.retry-failed', $batch))
        ->assertRedirect(route('administration.payroll.batches.show', $batch));

    expect(Mail::sent(PayrollSlipMail::class)->count())->toBe(1)
        ->and($failedEmployee->refresh()->email_status)->toBe(PayrollBatchEmployee::EMAIL_SENT)
        ->and($sentEmployee->refresh()->email_status)->toBe(PayrollBatchEmployee::EMAIL_SENT);

    expect($failedEmployee->refresh()->retry_count)->toBe(2);
});

test('locked payroll batch blocks slip upload and email sending', function () {
    Mail::fake();
    Storage::fake('local');

    $admin = User::factory()->create(['role' => 'Administrator']);
    $batch = createPayrollBatch($admin, [
        'status' => PayrollBatch::STATUS_LOCKED,
        'locked_at' => now(),
    ]);
    $employee = createPayrollEmployee($batch, $admin);

    $this->actingAs($admin)
        ->post(route('administration.payroll.employees.slip.upload', [$batch, $employee]), [
            'payroll_slip' => UploadedFile::fake()->create('slip.pdf', 120, 'application/pdf'),
        ])
        ->assertSessionHasErrors('payroll');

    $this->actingAs($admin)
        ->post(route('administration.payroll.distribution.send', $batch))
        ->assertSessionHas('error');

    expect(Mail::sent(PayrollSlipMail::class)->count())->toBe(0)
        ->and($employee->refresh()->payroll_slip_path)->toBeNull();
});

test('non administrator cannot access payroll management pages', function () {
    $leader = User::factory()->create(['role' => 'Leader']);

    $this->actingAs($leader)
        ->get(route('administration.payroll.batches'))
        ->assertRedirect(route('administration.login'));
});

test('distribution report exports headers and employee rows', function () {
    $admin = User::factory()->create(['role' => 'Administrator']);
    $batch = createPayrollBatch($admin);
    createPayrollEmployee($batch, $admin, [
        'employee_name' => 'Export Worker',
        'employee_email' => 'export@example.com',
        'payroll_slip_path' => 'payroll-slips/export.pdf',
        'file_status' => PayrollBatchEmployee::FILE_UPLOADED,
        'email_status' => PayrollBatchEmployee::EMAIL_SENT,
        'sent_at' => now(),
    ]);

    $path = app(PayrollExportService::class)->export($batch);

    $zip = new ZipArchive;
    expect($zip->open($path))->toBeTrue();

    $sharedStrings = $zip->getFromName('xl/sharedStrings.xml');
    $worksheet = $zip->getFromName('xl/worksheets/sheet1.xml');
    $zip->close();
    @unlink($path);

    expect($sharedStrings)
        ->toContain('Employee Name')
        ->toContain('Email Status')
        ->toContain('Export Worker')
        ->toContain('export@example.com');

    expect($worksheet)->toContain('<dimension ref="A1:K2"/>');
});

test('administrator can download the payroll employee import template', function () {
    $admin = User::factory()->create(['role' => 'Administrator']);

    $response = $this->actingAs($admin)
        ->get(route('administration.payroll.batches.template'));

    $response->assertSuccessful();
    $response->assertDownload('payroll-employees-template.xlsx');

    $contents = $response->streamedContent();
    $temporaryFile = tempnam(sys_get_temp_dir(), 'payroll-template-test-');
    file_put_contents($temporaryFile, $contents);

    $zip = new ZipArchive;
    $zip->open($temporaryFile);
    $sharedStrings = $zip->getFromName('xl/sharedStrings.xml');
    $zip->close();
    @unlink($temporaryFile);

    expect($sharedStrings)->toContain('NAMA')->toContain('EMAIL');
});

function buildPayrollImportWorkbook(array $rows): string
{
    $headers = ['NAMA', 'EMAIL'];
    $allRows = [$headers, ...$rows];
    $sharedStrings = [];
    $sharedStringLookup = [];
    $worksheetRows = [];

    foreach ($allRows as $rowIndex => $row) {
        $cells = [];

        foreach ($row as $columnIndex => $value) {
            if (! array_key_exists($value, $sharedStringLookup)) {
                $sharedStringLookup[$value] = count($sharedStrings);
                $sharedStrings[] = $value;
            }

            $column = payrollIndexToColumnReference($columnIndex);
            $cells[] = '<c r="'.$column.($rowIndex + 1).'" t="s"><v>'.$sharedStringLookup[$value].'</v></c>';
        }

        $worksheetRows[] = '<row r="'.($rowIndex + 1).'">'.implode('', $cells).'</row>';
    }

    $sharedStringItems = collect($sharedStrings)
        ->map(fn (string $value): string => '<si><t>'.e($value).'</t></si>')
        ->implode('');

    $lastColumn = payrollIndexToColumnReference(count($headers) - 1);
    $lastRow = count($allRows);
    $sheetData = implode('', $worksheetRows);
    $count = count($sharedStrings);
    $temporaryFile = tempnam(sys_get_temp_dir(), 'payroll-import-test-');
    $zip = new ZipArchive;
    $zip->open($temporaryFile, ZipArchive::CREATE | ZipArchive::OVERWRITE);

    $zip->addFromString('[Content_Types].xml', <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
    <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
    <Default Extension="xml" ContentType="application/xml"/>
    <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
    <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
    <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
    <Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>
</Types>
XML);
    $zip->addFromString('_rels/.rels', <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>
XML);
    $zip->addFromString('xl/workbook.xml', <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
    <sheets>
        <sheet name="Payroll Employees" sheetId="1" r:id="rId1"/>
    </sheets>
</workbook>
XML);
    $zip->addFromString('xl/_rels/workbook.xml.rels', <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
    <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
    <Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>
</Relationships>
XML);
    $zip->addFromString('xl/styles.xml', <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
    <fonts count="1"><font><sz val="11"/><name val="Calibri"/></font></fonts>
    <fills count="1"><fill><patternFill patternType="none"/></fill></fills>
    <borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>
    <cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
    <cellXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/></cellXfs>
    <cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>
</styleSheet>
XML);
    $zip->addFromString('xl/sharedStrings.xml', <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="{$count}" uniqueCount="{$count}">{$sharedStringItems}</sst>
XML);
    $zip->addFromString('xl/worksheets/sheet1.xml', <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
    <dimension ref="A1:{$lastColumn}{$lastRow}"/>
    <sheetData>{$sheetData}</sheetData>
</worksheet>
XML);
    $zip->close();

    $contents = file_get_contents($temporaryFile);
    @unlink($temporaryFile);

    return $contents === false ? '' : $contents;
}

function payrollIndexToColumnReference(int $index): string
{
    $reference = '';
    $number = $index + 1;

    while ($number > 0) {
        $remainder = ($number - 1) % 26;
        $reference = chr(65 + $remainder).$reference;
        $number = intdiv($number - 1, 26);
    }

    return $reference;
}

test('payroll management pages render for administrator', function () {
    $admin = User::factory()->create(['role' => 'Administrator']);
    $batch = createPayrollBatch($admin);
    createPayrollEmployee($batch, $admin);

    $this->actingAs($admin)->get(route('administration.dashboard'))->assertOk();
    $this->actingAs($admin)->get(route('administration.payroll.batches'))->assertOk()->assertSee('Payroll Slip Distribution');
    $this->actingAs($admin)->get(route('administration.payroll.batches.create'))->assertOk()->assertSee('Create New Payroll Batch');
    $this->actingAs($admin)->get(route('administration.payroll.batches.show', $batch))->assertOk()->assertSee('Budi');
    $this->actingAs($admin)->get(route('administration.payroll.email-logs'))->assertOk()->assertSee('Email Delivery Logs');
    $this->actingAs($admin)->get(route('administration.payroll.distribution.summary', $batch))->assertOk()->assertSee('Bulk Email Distribution');
});
