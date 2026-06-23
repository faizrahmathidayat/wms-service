<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OffAssessment extends Model
{
    protected $fillable = [
        'warehouse_id',
        'assessment_date',
        'staff_present',
        'drivers_present',
        'status',
        'approved_by',
        'created_by',
        'updated_by',
    ];

    const STATUS_DRAFT       = 'DRAFT';
    const STATUS_CALCULATING = 'CALCULATING';
    const STATUS_CALCULATED  = 'CALCULATED';
    const STATUS_APPROVED    = 'APPROVED';
    const STATUS_OVERRIDDEN  = 'OVERRIDDEN';

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function offSoResults(): HasMany
    {
        return $this->hasMany(OffSoResult::class, 'assessment_id');
    }

    public function workOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class, 'assessment_id');
    }
}
