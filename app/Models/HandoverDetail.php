<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HandoverDetail extends Model
{
    protected $fillable = [
        'handover_header_id',
        'batch_id',
        'qty_sent',
        'qty_received',
        'qty_variance',
        'qty_bolong',
        'qty_retak_halus',
        'qty_retak_parah',
        'qty_abnormal',
    ];

    public function header()
    {
        return $this->belongsTo(HandoverHeader::class, 'handover_header_id');
    }

    public function batch()
    {
        return $this->belongsTo(Batch::class);
    }
}
