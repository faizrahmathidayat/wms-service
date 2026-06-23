<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkOrderDetail extends Model
{
    protected $fillable = [
        'work_order_id',
        'product_id',
        'qty_target',
        'qty_completion',
        'price',
        'amount',
        'tax_value',
        'tax_amount',
        'discount_value',
        'discount_amount',
        'total',
        'status',
        'sequence',
    ];

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function workOrderBatchPicks(): HasMany
    {
        return $this->hasMany(WorkOrderBatchPick::class);
    }
}
