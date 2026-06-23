<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SortRecord extends Model
{
    protected $fillable = [
        'warehouse_id',
        'product_id',
        'sort_date',
        'qty_retak_halus',
        'qty_retak_parah',
        'qty_bolong',
        'qty_abnormal',
        'qty_mutasi_fg',
        'qty_mutasi_toko',
        'qty_musnah',
        'sorted_by',
    ];

    protected $casts = [
        'sort_date' => 'date',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function sortedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sorted_by');
    }

    public function inventoryBs(): HasMany
    {
        return $this->hasMany(InventoryBs::class, 'sort_record_id');
    }

    public function wasteRecords(): HasMany
    {
        return $this->hasMany(WasteRecord::class, 'sort_record_id');
    }
}
