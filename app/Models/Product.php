<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'accurate_product_id', 'sku', 'code', 'color', 'name', 'category', 'unit',
        'barcode', 'age_mechanism', 'age_start', 'freshness_score',
        'notify_threshold_age', 'conversion_reminder_age', 'steam_reminder_age',
        'is_active', 'max_parameter_fail_pct',
    ];

    protected $casts = [
        'max_parameter_fail_pct' => 'float',
        'is_active'              => 'boolean',
    ];

    public function qcParameters(): HasMany
    {
        return $this->hasMany(QcParameter::class)->orderBy('sequence');
    }

    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class);
    }

    public function qcChecks(): HasMany
    {
        return $this->hasMany(QcCheck::class);
    }
}
