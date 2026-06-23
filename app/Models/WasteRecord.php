<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WasteRecord extends Model
{
    protected $fillable = [
        'batch_id',
        'sort_record_id',
        'zone_id',
        'qty_wasted',
        'reason',
        'adj_submitted_at',
        'accurate_adj_id',
        'accurate_adj_no',
        'adj_approved_at',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'adj_submitted_at' => 'datetime',
        'adj_approved_at'  => 'datetime',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function sortRecord(): BelongsTo
    {
        return $this->belongsTo(SortRecord::class);
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
