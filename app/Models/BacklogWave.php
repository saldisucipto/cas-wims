<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BacklogWave extends Model
{
    public const STATUS_ALLOCATED = 'Allocated';

    protected $fillable = [
        'wave_no',
        'goods_owner',
        'add_time',
        'wave_status',
        'description',
        'picker_name',
        'release_status',
        'priority',
        'wave_rule',
        'wave_group_no',
        'order_type',
        'add_who',
        'carrier_id',
        'task_dispatch_flag',
        'warehouse_id',
        'cross_area',
        'transportation',
        'route',
        'udf01',
        'udf02',
        'udf03',
        'udf04',
        'udf05',
    ];

    protected function casts(): array
    {
        return [
            'add_time' => 'datetime',
        ];
    }

    public function scopeAllocated($query)
    {
        return $query->whereRaw('LOWER(wave_status) = ?', [strtolower(self::STATUS_ALLOCATED)]);
    }
}
