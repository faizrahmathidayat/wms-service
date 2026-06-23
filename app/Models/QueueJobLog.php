<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QueueJobLog extends Model
{
    protected $fillable = [
        'event_id',
        'event_type',
        'direction',
        'payload',
        'status',
        'retry_count',
        'error_message',
    ];

    protected $casts = [
        'payload' => 'array',
    ];

    public function isProcessed(): bool
    {
        return $this->status === 'PROCESSED';
    }

    public function markProcessing(): void
    {
        $this->update([
            'status'      => 'PROCESSING',
            'retry_count' => $this->retry_count + 1,
        ]);
    }

    public function markProcessed(): void
    {
        $this->update(['status' => 'PROCESSED']);
    }

    public function markFailed(string $error): void
    {
        $this->update([
            'status'        => 'FAILED',
            'error_message' => $error,
        ]);
    }
}
