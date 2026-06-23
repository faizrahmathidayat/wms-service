<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;

class Photo extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'model_type', 'model_id', 'label',
        'file_name', 'file_path', 'mime_type', 'file_size',
        'uploaded_by',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function getUrlAttribute(): string
    {
        return Storage::disk('public')->url($this->file_path);
    }

    public function model(): MorphTo
    {
        return $this->morphTo();
    }
}
