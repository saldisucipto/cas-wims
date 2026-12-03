<?php

namespace App\Services\BacklogWave;

use App\Models\BacklogWave;
use App\Services\Import\SpreadsheetReader;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BacklogWaveImportService
{
    private const HEADER_ALIASES = [
        'waveno' => 'wave_no',
        'goodsowner' => 'goods_owner',
        'addtime' => 'add_time',
        'wavestatus' => 'wave_status',
        'descr' => 'description',
        'description' => 'description',
        'releasestatus' => 'release_status',
        'priority' => 'priority',
        'waverule' => 'wave_rule',
        'wavegroupno' => 'wave_group_no',
        'ordertype' => 'order_type',
        'addwho' => 'add_who',
        'carrierid' => 'carrier_id',
        'taskdispatchflag' => 'task_dispatch_flag',
        'warehouseid' => 'warehouse_id',
        'crossarea' => 'cross_area',
        'transportation' => 'transportation',
        'route' => 'route',
        'udf01' => 'udf01',
        'udf02' => 'udf02',
        'udf03' => 'udf03',
        'udf04' => 'udf04',
        'udf05' => 'udf05',
    ];

    public function __construct(private SpreadsheetReader $reader) {}

    /**
     * @return array{total_rows:int,created:int,updated:int,skipped:int,allocated:int,invalid_time:int}
     */
    public function import(UploadedFile $file): array
    {
        $rows = $this->readRows($file);

        if ($rows === []) {
            throw ValidationException::withMessages([
                'file' => ['The uploaded file is empty.'],
            ]);
        }

        $headerRow = array_shift($rows) ?? [];
        $columnMap = $this->columnMap($headerRow);

        if (! isset($columnMap['wave_no'])) {
            throw ValidationException::withMessages([
                'file' => ['The WaveNO column could not be found in the uploaded file.'],
            ]);
        }

        $result = [
            'total_rows' => 0,
            'created' => 0,
            'updated' => 0,
            'skipped' => 0,
            'allocated' => 0,
            'invalid_time' => 0,
        ];

        DB::transaction(function () use ($rows, $columnMap, &$result): void {
            foreach ($rows as $row) {
                $result['total_rows']++;

                $waveNo = $this->value($row, $columnMap, 'wave_no');

                if ($waveNo === '') {
                    $result['skipped']++;

                    continue;
                }

                $addTimeRaw = $this->value($row, $columnMap, 'add_time');
                $addTime = null;

                if ($addTimeRaw !== '') {
                    try {
                        $addTime = Carbon::parse($addTimeRaw);
                    } catch (\Throwable) {
                        $result['invalid_time']++;
                        $result['skipped']++;

                        continue;
                    }
                }

                $attributes = [
                    'wave_no' => $waveNo,
                    'goods_owner' => $this->nullableValue($row, $columnMap, 'goods_owner'),
                    'add_time' => $addTime,
                    'wave_status' => $this->nullableValue($row, $columnMap, 'wave_status'),
                    'description' => $this->nullableValue($row, $columnMap, 'description'),
                    'release_status' => $this->nullableValue($row, $columnMap, 'release_status'),
                    'priority' => $this->nullableValue($row, $columnMap, 'priority'),
                    'wave_rule' => $this->nullableValue($row, $columnMap, 'wave_rule'),
                    'wave_group_no' => $this->nullableValue($row, $columnMap, 'wave_group_no'),
                    'order_type' => $this->nullableValue($row, $columnMap, 'order_type'),
                    'add_who' => $this->nullableValue($row, $columnMap, 'add_who'),
                    'carrier_id' => $this->nullableValue($row, $columnMap, 'carrier_id'),
                    'task_dispatch_flag' => $this->nullableValue($row, $columnMap, 'task_dispatch_flag'),
                    'warehouse_id' => $this->nullableValue($row, $columnMap, 'warehouse_id'),
                    'cross_area' => $this->nullableValue($row, $columnMap, 'cross_area'),
                    'transportation' => $this->nullableValue($row, $columnMap, 'transportation'),
                    'route' => $this->nullableValue($row, $columnMap, 'route'),
                    'udf01' => $this->nullableValue($row, $columnMap, 'udf01'),
                    'udf02' => $this->nullableValue($row, $columnMap, 'udf02'),
                    'udf03' => $this->nullableValue($row, $columnMap, 'udf03'),
                    'udf04' => $this->nullableValue($row, $columnMap, 'udf04'),
                    'udf05' => $this->nullableValue($row, $columnMap, 'udf05'),
                ];

                $wave = BacklogWave::query()->updateOrCreate(
                    ['wave_no' => $waveNo],
                    $attributes
                );

                if ($wave->wasRecentlyCreated) {
                    $result['created']++;
                } else {
                    $result['updated']++;
                }

                if (strcasecmp((string) $wave->wave_status, BacklogWave::STATUS_ALLOCATED) === 0) {
                    $result['allocated']++;
                }
            }
        });

        return $result;
    }

    /**
     * @return array<int, array<int, string|null>>
     */
    private function readRows(UploadedFile $file): array
    {
        $extension = strtolower((string) $file->getClientOriginalExtension());

        if ($extension === '') {
            $extension = strtolower((string) $file->extension());
        }

        if ($extension === 'xlsx') {
            return $this->reader->parse($file);
        }

        if (in_array($extension, ['csv', 'txt', 'tsv'], true)) {
            return $this->readDelimited($file->getRealPath());
        }

        throw ValidationException::withMessages([
            'file' => ['Unsupported import file type. Use an XLSX, CSV, or TXT file.'],
        ]);
    }

    /**
     * @return array<int, array<int, string|null>>
     */
    private function readDelimited(string $path): array
    {
        $contents = file_get_contents($path);

        if ($contents === false) {
            throw ValidationException::withMessages([
                'file' => ['Unable to read the uploaded file.'],
            ]);
        }

        $contents = preg_replace('/^\xEF\xBB\xBF/', '', $contents) ?? $contents;
        $lines = preg_split('/\r\n|\n|\r/', $contents) ?: [];
        $delimiter = $this->detectDelimiter($lines);
        $rows = [];

        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }

            $cells = str_getcsv($line, $delimiter);

            $rows[] = array_map(
                static fn ($value): ?string => $value === null ? null : (string) $value,
                $cells
            );
        }

        return $rows;
    }

    /**
     * @param  array<int, string>  $lines
     */
    private function detectDelimiter(array $lines): string
    {
        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }

            if (str_contains($line, "\t")) {
                return "\t";
            }

            if (substr_count($line, ';') > substr_count($line, ',')) {
                return ';';
            }

            return ',';
        }

        return ',';
    }

    /**
     * @param  array<int, string|null>  $headerRow
     * @return array<string, int>
     */
    private function columnMap(array $headerRow): array
    {
        $map = [];

        foreach ($headerRow as $index => $header) {
            $normalized = preg_replace('/[^a-z0-9]/', '', strtolower(trim((string) $header))) ?? '';

            if ($normalized !== '' && isset(self::HEADER_ALIASES[$normalized])) {
                $map[self::HEADER_ALIASES[$normalized]] = $index;
            }
        }

        return $map;
    }

    /**
     * @param  array<int, string|null>  $row
     * @param  array<string, int>  $columnMap
     */
    private function value(array $row, array $columnMap, string $field): string
    {
        $index = $columnMap[$field] ?? null;

        if ($index === null) {
            return '';
        }

        return trim((string) ($row[$index] ?? ''));
    }

    /**
     * @param  array<int, string|null>  $row
     * @param  array<string, int>  $columnMap
     */
    private function nullableValue(array $row, array $columnMap, string $field): ?string
    {
        $value = $this->value($row, $columnMap, $field);

        return $value === '' ? null : $value;
    }
}
