<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryBs extends Model
{
    protected $table = 'inventory_bs';

    protected $fillable = [
        'warehouse_id',
        'zone_id',
        'handover_detail_id',
        'batch_id',
        'date_collected',
        'qty_bolong',
        'qty_retak_halus',
        'qty_retak_parah',
        'qty_abnormal',
        'sort_record_id',
    ];

    protected $casts = [
        'date_collected' => 'date',
    ];

    public function getTotalBsAttribute(): int
    {
        return $this->qty_bolong + $this->qty_retak_halus
             + $this->qty_retak_parah + $this->qty_abnormal;
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function sortRecord(): BelongsTo
    {
        return $this->belongsTo(SortRecord::class);
    }
}
