<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'action',
        'model_type',
        'model_id',
        'old_values',
        'new_values',
        'ip_address',
        'created_at',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'created_at' => 'datetime',
    ];

    public static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->created_at)) {
                $model->created_at = now();
            }
        });
    }

    // Append-only — tolak update & delete di level aplikasi
    public function save(array $options = [])
    {
        if ($this->exists) {
            throw new LogicException('AuditLog is append-only and cannot be updated.');
        }

        return parent::save($options);
    }

    public function delete()
    {
        throw new LogicException('AuditLog is append-only and cannot be deleted.');
    }
}
