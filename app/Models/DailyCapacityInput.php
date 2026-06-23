<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyCapacityInput extends Model
{
    protected $fillable = [
        'warehouse_id',
        'date',
        'staff_present',
        'drivers_present',
        'input_by',
        'input_at',
    ];

    protected $casts = [
        'date'     => 'date',
        'input_at' => 'datetime',
    ];

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function inputBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'input_by');
    }
}
