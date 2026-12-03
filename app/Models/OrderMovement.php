<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderMovement extends Model
{
    public const STATUS_CREATE_SO = 'create so';

    public const STATUS_ALLOCATED = 'allocated';

    public const STATUS_PICKED = 'picked';

    public const STATUS_CARTONIZED = 'cartonized';

    public const STATUS_CLOSED = 'shipment order closed';

    public const STATUS_CANCELLED = 'shipment order cancelled';

    public const STATUS_LABELS = [
        self::STATUS_CREATE_SO => 'Order Baru',
        self::STATUS_ALLOCATED => 'Task Picking',
        self::STATUS_PICKED => 'Task Packing',
        self::STATUS_CARTONIZED => 'Task yang sudah di packing',
        self::STATUS_CLOSED => 'Selesai',
        self::STATUS_CANCELLED => 'Cancelled',
    ];

    public const STAGE_ORDER = [
        self::STATUS_CREATE_SO,
        self::STATUS_ALLOCATED,
        self::STATUS_PICKED,
        self::STATUS_CARTONIZED,
        self::STATUS_CLOSED,
    ];

    public const PENDING_STAGE_ORDER = [
        self::STATUS_CREATE_SO,
        self::STATUS_ALLOCATED,
        self::STATUS_PICKED,
        self::STATUS_CARTONIZED,
    ];

    protected $fillable = [
        'order_no',
        'order_type',
        'so_status',
        'goods_owner',
        'warehouse_id',
        'consignee_id',
        'consignee_name',
        'release_status',
        'erp_cancel_flag',
        'add_time',
        'order_time',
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

    protected function casts(): array
    {
        return [
            'add_time' => 'datetime',
            'order_time' => 'datetime',
        ];
    }

    public function scopeAnalyticsEligible($query)
    {
        return $query
            ->where(function ($builder): void {
                $builder->whereNull('so_status')
                    ->orWhereRaw('LOWER(TRIM(so_status)) != ?', [self::STATUS_CANCELLED]);
            })
            ->where(function ($builder): void {
                $builder->whereNull('erp_cancel_flag')
                    ->orWhereRaw('LOWER(TRIM(erp_cancel_flag)) != ?', ['yes']);
            });
    }

    public function statusKey(): string
    {
        return strtolower(trim((string) $this->so_status));
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->statusKey()] ?? ((string) $this->so_status ?: 'Unknown');
    }

    public function isCompleted(): bool
    {
        return $this->statusKey() === self::STATUS_CLOSED;
    }

    public function isPending(): bool
    {
        return in_array($this->statusKey(), self::PENDING_STAGE_ORDER, true);
    }
}
