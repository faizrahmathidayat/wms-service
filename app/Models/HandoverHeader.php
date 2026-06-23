<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class HandoverHeader extends Model
{
    protected $fillable = [
        'warehouse_id',
        'from_zone_id',
        'to_zone_id',
        'status',
        'sent_by',
        'confirmed_by',
        'sent_at',
        'confirmed_at',
        'notes',
        'receiver_notes',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'sent_at'      => 'datetime',
        'confirmed_at' => 'datetime',
    ];

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function fromZone()
    {
        return $this->belongsTo(Zone::class, 'from_zone_id');
    }

    public function toZone()
    {
        return $this->belongsTo(Zone::class, 'to_zone_id');
    }

    public function details()
    {
        return $this->hasMany(HandoverDetail::class, 'handover_header_id');
    }

    public function sender()
    {
        return $this->belongsTo(User::class, 'sent_by');
    }

    public function confirmer()
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function photos(): MorphMany
    {
        return $this->morphMany(Photo::class, 'model');
    }

    public function senderPhotos(): MorphMany
    {
        return $this->morphMany(Photo::class, 'model')->where('label', 'sender');
    }

    public function receiverPhotos(): MorphMany
    {
        return $this->morphMany(Photo::class, 'model')->where('label', 'receiver');
    }
}
