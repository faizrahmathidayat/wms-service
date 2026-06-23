<?php

namespace App\Listeners;

use App\Events\BatchConversionReminderEvent;
use App\Models\QueueJobLog;
use Illuminate\Support\Facades\Log;

class LogBatchConversionReminderListener
{
    public function handle(BatchConversionReminderEvent $event): void
    {
        $today   = now()->timezone('Asia/Jakarta')->format('Y-m-d');
        $eventId = 'batch-conv-reminder-' . $event->batch->id . '-' . $today;

        QueueJobLog::insertOrIgnore([
            'event_id'    => $eventId,
            'event_type'  => 'batch.conversion.reminder',
            'direction'   => 'outbound',
            'payload'     => json_encode([
                'batch_id'    => $event->batch->id,
                'product_id'  => $event->batch->product_id,
                'current_age' => $event->batch->current_age,
            ]),
            'status'      => 'PROCESSED',
            'retry_count' => 0,
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);

        Log::info('Batch conversion reminder', [
            'batch_id'    => $event->batch->id,
            'product_id'  => $event->batch->product_id,
            'current_age' => $event->batch->current_age,
        ]);
    }
}
