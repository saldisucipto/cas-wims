<?php

namespace App\Services\OrderMovement;

use App\Models\OrderMovement;
use App\Services\Import\SpreadsheetReader;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderMovementImportService
{
    private const HEADER_ALIASES = [
        'orderno' => 'order_no',
        'ordertype' => 'order_type',
        'sostatus' => 'so_status',
        'goodsowner' => 'goods_owner',
        'warehouseid' => 'warehouse_id',
        'consigneeid' => 'consignee_id',
        'consigneename' => 'consignee_name',
        'releasestatus' => 'release_status',
        'erpcancelflag' => 'erp_cancel_flag',
        'addtime' => 'add_time',
        'ordertime' => 'order_time',
        'waveno' => 'wave_no',
        'soreference1' => 'so_reference1',
        'soreference2' => 'so_reference2',
        'soreference3' => 'so_reference3',
        'awb' => 'awb_no',
        'awbno' => 'awb_no',
        'soreference5' => 'so_reference5',
        'consigneeaddress1' => 'consignee_address1',
        'consigneecity' => 'consignee_city',
        'door' => 'door',
        'billingname' => 'billing_name',
        'carriername' => 'carrier_name',
        'issuepartyname' => 'issue_party_name',
        'pickingprintflag' => 'picking_print_flag',
        'edisendflag' => 'edi_send_flag',
        'followup' => 'follow_up',
        'udf01' => 'udf01',
        'udf02' => 'udf02',
        'udf03' => 'udf03',
        'udf04' => 'udf04',
        'udf05' => 'udf05',
        'udf06' => 'udf06',
    ];

    private const TEXT_FIELDS = [
        'order_type',
        'so_status',
        'goods_owner',
        'warehouse_id',
        'consignee_id',
        'consignee_name',
        'release_status',
        'erp_cancel_flag',
        'wave_no',
        'so_reference1',
        'so_reference2',
        'so_reference3',
        'awb_no',
        'so_reference5',
        'consignee_address1',
        'consignee_city',
        'door',
        'billing_name',
        'carrier_name',
        'issue_party_name',
        'picking_print_flag',
        'edi_send_flag',
        'follow_up',
        'udf01',
        'udf02',
        'udf03',
        'udf04',
        'udf05',
        'udf06',
    ];

    public function __construct(private SpreadsheetReader $reader) {}

    /**
     * @return array{total_rows:int,created:int,updated:int,skipped:int,invalid_time:int,excluded:int}
     */
    public function import(UploadedFile $file): array
    {
        $rows = $this->reader->parse($file);

        if ($rows === []) {
            throw ValidationException::withMessages([
                'file' => ['The uploaded order movement file is empty.'],
            ]);
        }

        $headerRow = array_shift($rows) ?? [];
        $columnMap = $this->columnMap($headerRow);

        if (! isset($columnMap['order_no'])) {
            throw ValidationException::withMessages([
                'file' => ['The OrderNO column could not be found in the uploaded file.'],
            ]);
        }

        if (! isset($columnMap['add_time'])) {
            throw ValidationException::withMessages([
                'file' => ['The addTime column could not be found in the uploaded file.'],
            ]);
        }

        $result = [
            'total_rows' => 0,
            'created' => 0,
            'updated' => 0,
            'skipped' => 0,
            'invalid_time' => 0,
            'excluded' => 0,
        ];

        DB::transaction(function () use ($rows, $columnMap, &$result): void {
            foreach ($rows as $row) {
                $result['total_rows']++;

                $orderNo = $this->value($row, $columnMap, 'order_no');

                if ($orderNo === '') {
                    $result['skipped']++;

                    continue;
                }

                $addTimeRaw = $this->value($row, $columnMap, 'add_time');

                try {
                    $addTime = $addTimeRaw === '' ? null : Carbon::parse($addTimeRaw);
                } catch (\Throwable) {
                    $addTime = null;
                }

                if ($addTime === null) {
                    $result['invalid_time']++;
                    $result['skipped']++;

                    continue;
                }

                $attributes = [
                    'order_no' => $orderNo,
                    'add_time' => $addTime,
                ];

                foreach (self::TEXT_FIELDS as $field) {
                    if (! array_key_exists($field, $columnMap)) {
                        continue;
                    }

                    $attributes[$field] = $this->nullableValue($row, $columnMap, $field);
                }

                if (array_key_exists('order_time', $columnMap)) {
                    $orderTimeRaw = $this->value($row, $columnMap, 'order_time');
                    $orderTime = null;

                    if ($orderTimeRaw !== '') {
                        try {
                            $orderTime = Carbon::parse($orderTimeRaw);
                        } catch (\Throwable) {
                            $orderTime = null;
                        }
                    }

                    $attributes['order_time'] = $orderTime;
                }

                $order = OrderMovement::query()->updateOrCreate(
                    ['order_no' => $orderNo],
                    $attributes
                );

                if ($order->wasRecentlyCreated) {
                    $result['created']++;
                } else {
                    $result['updated']++;
                }

                if ($this->isExcluded($order)) {
                    $result['excluded']++;
                }
            }
        });

        return $result;
    }

    private function isExcluded(OrderMovement $order): bool
    {
        return $order->statusKey() === OrderMovement::STATUS_CANCELLED
            || strtolower(trim((string) $order->erp_cancel_flag)) === 'yes';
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
