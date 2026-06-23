<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OffSoResult extends Model
{
    protected $fillable = [
        'assessment_id',
        'oms_so_id',
        'is_estimasi',
        'customer_id',
        'stock_ok',
        'capacity_ok',
        'manpower_ok',
        'fleet_ok',
        'feasibility_status',
        'final_status',
        'override_reason',
    ];

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(OffAssessment::class, 'assessment_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function workOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class, 'off_so_result_id');
    }
}
