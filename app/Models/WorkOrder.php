<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkOrder extends Model
{
    protected $fillable = [
        'assessment_id',
        'off_so_result_id',
        'oms_so_id',
        'customer_id',
        'status',
        'is_addendum',
        'parent_wo_id',
        'triggered_by',
        'amount',
        'voucher_type',
        'voucher_code',
        'voucher_value',
        'voucher_amount',
        'shipping_cost',
        'total',
        'created_by',
        'updated_by',
    ];

    const STATUS_DRAFT     = 'DRAFT';
    const STATUS_ACTIVE    = 'ACTIVE';
    const STATUS_PARTIAL   = 'PARTIAL';
    const STATUS_COMPLETED = 'COMPLETED';
    const STATUS_CANCELLED = 'CANCELLED';

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(OffAssessment::class, 'assessment_id');
    }

    public function offSoResult(): BelongsTo
    {
        return $this->belongsTo(OffSoResult::class, 'off_so_result_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function workOrderDetails(): HasMany
    {
        return $this->hasMany(WorkOrderDetail::class);
    }
}
