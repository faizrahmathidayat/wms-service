<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductConversion extends Model
{
    protected $fillable = [
        'fg_product_id',
        'rm_product_id',
        'conversion_factor',
    ];

    protected $casts = [
        'conversion_factor' => 'float',
    ];

    public function fgProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'fg_product_id');
    }

    public function rmProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'rm_product_id');
    }
}
