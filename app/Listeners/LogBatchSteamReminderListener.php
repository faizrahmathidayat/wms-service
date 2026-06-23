<?php

namespace App\Listeners;

use App\Events\BatchSteamReminderEvent;
use App\Models\QueueJobLog;
use Illuminate\Support\Facades\Log;

class LogBatchSteamReminderListener
{
    public function handle(BatchSteamReminderEvent $event): void
    {
        $today   = now()->timezone('Asia/Jakarta')->format('Y-m-d');
        $eventId = 'batch-steam-reminder-' . $event->batch->id . '-' . $today;

        QueueJobLog::insertOrIgnore([
            'event_id'    => $eventId,
            'event_type'  => 'batch.steam.reminder',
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

        Log::info('Batch steam reminder', [
            'batch_id'    => $event->batch->id,
            'product_id'  => $event->batch->product_id,
            'current_age' => $event->batch->current_age,
        ]);
    }
}
