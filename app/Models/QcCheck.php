<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class QcCheck extends Model
{
    use Auditable;
    protected $fillable = [
        'po_number_accurate',
        'product_id',
        'batch_id',
        'is_passed',
        'parameters',
        'notes',
        'checked_by',
    ];

    protected $casts = [
        'is_passed'  => 'boolean',
        'parameters' => 'array',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function checkedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_by');
    }

    public function photos(): MorphMany
    {
        return $this->morphMany(Photo::class, 'model');
    }
}
