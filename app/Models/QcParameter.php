<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QcParameter extends Model
{
    protected $fillable = ['product_id', 'parameter_key', 'label', 'standard', 'sequence'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
