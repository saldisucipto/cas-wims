<?php

namespace App\Services\Payroll;

use App\Models\DailyWorker;
use App\Models\PayrollBatch;
use App\Models\PayrollBatchEmployee;
use App\Services\Import\SpreadsheetReader;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PayrollImportService
{
    public const HEADERS = ['NAMA', 'EMAIL'];

    public function __construct(
        private SpreadsheetReader $reader,
        private PayrollAuditService $audit,
    ) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function parse(UploadedFile $file): array
    {
        $rows = $this->reader->parse($file);

        if ($rows === []) {
            throw ValidationException::withMessages([
                'file' => ['Import file is empty.'],
            ]);
        }

        $headerRow = array_shift($rows) ?? [];
        $headers = array_map(
            static fn (?string $value): string => strtoupper(trim((string) $value)),
            $headerRow
        );

        if ($headers !== self::HEADERS) {
            throw ValidationException::withMessages([
                'file' => ['Invalid template header. Expected columns: NAMA, EMAIL.'],
            ]);
        }

        $normalized = [];

        foreach ($rows as $index => $row) {
            $name = trim((string) ($row[0] ?? ''));
            $email = strtolower(trim((string) ($row[1] ?? '')));

            if ($name === '' && $email === '') {
                continue;
            }

            $normalized[] = [
                'row' => $index + 2,
                'name' => $name,
                'email' => $email === '' ? null : $email,
            ];
        }

        if ($normalized === []) {
            throw ValidationException::withMessages([
                'file' => ['Import file does not contain any employee rows.'],
            ]);
        }

        return $normalized;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    public function preview(PayrollBatch $batch, array $rows): array
    {
        $existingNames = $batch->employees()
            ->pluck('employee_name')
            ->map(fn (string $name): string => mb_strtolower(trim($name)))
            ->all();

        $workerNames = DailyWorker::query()
            ->get(['id', 'name'])
            ->mapWithKeys(fn (DailyWorker $worker): array => [mb_strtolower(trim($worker->name)) => $worker->name])
            ->all();

        $seen = [];
        $preview = [];

        foreach ($rows as $row) {
            $name = trim((string) $row['name']);
            $nameKey = mb_strtolower($name);
            $email = $row['email'] !== null && $row['email'] !== '' ? (string) $row['email'] : null;

            $emailStatus = PayrollBatchEmployee::EMAIL_MISSING;

            if ($email !== null) {
                $emailStatus = filter_var($email, FILTER_VALIDATE_EMAIL) !== false
                    ? PayrollBatchEmployee::EMAIL_VALID
                    : PayrollBatchEmployee::EMAIL_INVALID;
            }

            $duplicateInFile = $nameKey !== '' && isset($seen[$nameKey]);
            $alreadyInBatch = $nameKey !== '' && in_array($nameKey, $existingNames, true);

            $issue = null;

            if ($name === '') {
                $issue = 'Employee name is required.';
            } elseif ($duplicateInFile) {
                $issue = 'Duplicate employee name inside the import file.';
            } elseif ($alreadyInBatch) {
                $issue = 'Employee already exists in this payroll batch.';
            } elseif ($emailStatus === PayrollBatchEmployee::EMAIL_INVALID) {
                $issue = 'Invalid email address. Employee saved but excluded from email distribution.';
            }

            if ($nameKey !== '') {
                $seen[$nameKey] = true;
            }

            $preview[] = [
                'row' => $row['row'] ?? null,
                'name' => $name,
                'email' => $email,
                'email_status' => $emailStatus,
                'duplicate_in_file' => $duplicateInFile,
                'already_in_batch' => $alreadyInBatch,
                'daily_worker_match' => $workerNames[$nameKey] ?? null,
                'included' => $name !== '' && ! $duplicateInFile && ! $alreadyInBatch,
                'issue' => $issue,
            ];
        }

        return $preview;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array{created:int,skipped:int,invalid_email:int,without_email:int}
     */
    public function commit(PayrollBatch $batch, array $rows, int $actorId): array
    {
        if ($batch->isLocked()) {
            throw ValidationException::withMessages([
                'file' => ['This payroll batch is locked and cannot be modified.'],
            ]);
        }

        $preview = $this->preview($batch, $rows);
        $created = 0;
        $skipped = 0;
        $invalidEmail = 0;
        $withoutEmail = 0;

        DB::transaction(function () use ($batch, $preview, $actorId, &$created, &$skipped, &$invalidEmail, &$withoutEmail): void {
            $workerMap = DailyWorker::query()
                ->get(['id', 'name'])
                ->mapWithKeys(fn (DailyWorker $worker): array => [mb_strtolower(trim($worker->name)) => $worker->id])
                ->all();

            foreach ($preview as $row) {
                if (! $row['included']) {
                    $skipped++;

                    continue;
                }

                $nameKey = mb_strtolower(trim((string) $row['name']));

                PayrollBatchEmployee::query()->create([
                    'payroll_batch_id' => $batch->id,
                    'daily_worker_id' => $workerMap[$nameKey] ?? null,
                    'employee_name' => $row['name'],
                    'employee_email' => $row['email'],
                    'email_validation_status' => $row['email_status'],
                    'delivery_method' => PayrollBatchEmployee::METHOD_ATTACHMENT,
                    'file_status' => PayrollBatchEmployee::FILE_PENDING,
                    'email_status' => PayrollBatchEmployee::EMAIL_DRAFT,
                    'created_by' => $actorId,
                    'updated_by' => $actorId,
                ]);

                $created++;

                if ($row['email'] === null) {
                    $withoutEmail++;
                } elseif ($row['email_status'] === PayrollBatchEmployee::EMAIL_INVALID) {
                    $invalidEmail++;
                }
            }

            $batch->update([
                'status' => $batch->status === PayrollBatch::STATUS_DRAFT
                    ? PayrollBatch::STATUS_IN_PROGRESS
                    : $batch->status,
                'updated_by' => $actorId,
            ]);
        });

        $this->audit->record(
            $batch->id,
            null,
            'EMPLOYEES_IMPORTED',
            "Imported {$created} employee(s) into payroll batch {$batch->batch_number}.",
            ['created' => $created, 'skipped' => $skipped, 'invalid_email' => $invalidEmail, 'without_email' => $withoutEmail],
            $actorId,
        );

        return [
            'created' => $created,
            'skipped' => $skipped,
            'invalid_email' => $invalidEmail,
            'without_email' => $withoutEmail,
        ];
    }
}
