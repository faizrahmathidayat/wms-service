<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Batch extends Model
{
    protected $fillable = [
        'code',
        'product_id',
        'location_id',
        'receiving_session_id',
        'qty_ordered',
        'qty_received',
        'qty_rejected',
        'qty_available',
        'status',
        'current_age',
        'age_mechanism',
        'zona_status',
        'arrived_at',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'arrived_at' => 'date',
    ];

    const STATUS_PENDING    = 'PENDING';
    const STATUS_AVAILABLE  = 'AVAILABLE';
    const STATUS_IN_PROCESS = 'IN_PROCESS';
    const STATUS_CONSUMED   = 'CONSUMED';
    const STATUS_WASTED     = 'WASTED';
    const STATUS_REJECTED   = 'REJECTED';

    const ZONA_HIJAU  = 'HIJAU';
    const ZONA_KUNING = 'KUNING';
    const ZONA_MERAH  = 'MERAH';

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function receivingSession(): BelongsTo
    {
        return $this->belongsTo(ReceivingSession::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function qcCheck(): HasOne
    {
        // FK ada di qc_checks.batch_id → hasOne (bukan belongsTo)
        return $this->hasOne(QcCheck::class);
    }
}
