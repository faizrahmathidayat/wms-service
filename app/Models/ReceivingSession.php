<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReceivingSession extends Model
{
    protected $fillable = [
        'warehouse_id',
        'supplier_id',
        'po_number_accurate',
        'status',
        'is_outside_schedule',
        'override_reason',
        'qc_check_notes',
        'rejection_pct',
        'receipt_submitted_at',
        'accurate_receipt_id',
        'accurate_receipt_no',
        'approved_at',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_outside_schedule'  => 'boolean',
        'rejection_pct'        => 'decimal:2',
        'receipt_submitted_at' => 'datetime',
        'approved_at'          => 'datetime',
    ];

    const STATUS_QC_ON_PROCESS        = 'QC_ON_PROCESS';
    const STATUS_QC_BLOCKED           = 'QC_BLOCKED';
    const STATUS_APPROVED_QC          = 'APPROVED_QC';
    const STATUS_APPROVED_OVERRIDE_QC = 'APPROVED_OVERRIDE_QC';
    const STATUS_PENDING_APPROVAL     = 'PENDING_APPROVAL';
    const STATUS_APPROVED             = 'APPROVED';
    const STATUS_REJECTED             = 'REJECTED';
    const STATUS_PUTAWAY_DONE         = 'PUTAWAY_DONE';

    const CONFIRMABLE_STATUSES = [
        self::STATUS_APPROVED_QC,
        self::STATUS_APPROVED_OVERRIDE_QC,
    ];

    public function isConfirmable(): bool
    {
        return in_array($this->status, self::CONFIRMABLE_STATUSES);
    }

    public function isApprovable(): bool
    {
        return $this->status === self::STATUS_PENDING_APPROVAL;
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class);
    }
}
