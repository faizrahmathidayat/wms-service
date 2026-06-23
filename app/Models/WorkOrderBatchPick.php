<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkOrderBatchPick extends Model
{
    protected $fillable = [
        'work_order_detail_id',
        'batch_id',
        'zone_id',
        'qty_allocated',
        'is_active',
        'is_reserved',
    ];

    public function workOrderDetail(): BelongsTo
    {
        return $this->belongsTo(WorkOrderDetail::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }
}
