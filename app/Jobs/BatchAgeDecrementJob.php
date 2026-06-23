<?php

namespace App\Jobs;

use App\Events\BatchConversionReminderEvent;
use App\Events\BatchSteamReminderEvent;
use App\Models\Batch;
use App\Models\QueueJobLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class BatchAgeDecrementJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries   = 1;
    public $timeout = 300;

    public function __construct()
    {
        $this->onQueue('scheduler');
    }

    public function handle(): void
    {
        $today   = now()->timezone('Asia/Jakarta')->format('Y-m-d');
        $eventId = 'batch-age-decrement-' . $today;

        $log = QueueJobLog::where('event_id', $eventId)->first();

        if ($log && $log->isProcessed()) {
            Log::info('BatchAgeDecrementJob: sudah diproses hari ini, dilewati.', ['event_id' => $eventId]);
            return;
        }

        if (! $log) {
            $log = QueueJobLog::create([
                'event_id'   => $eventId,
                'event_type' => 'batch.age.decrement',
                'direction'  => 'outbound',
                'payload'    => ['date' => $today],
                'status'     => 'QUEUED',
            ]);
        }

        $log->markProcessing();

        $convReminders  = [];
        $steamReminders = [];
        $updated        = 0;

        Batch::whereIn('status', [Batch::STATUS_AVAILABLE, Batch::STATUS_IN_PROCESS])
            ->with('product')
            ->orderBy('id')
            ->chunk(200, function ($batches) use (&$convReminders, &$steamReminders, &$updated) {
                foreach ($batches as $batch) {
                    $product = $batch->product;

                    if (! $product) {
                        continue;
                    }

                    $mechanism  = $product->age_mechanism;
                    $currentAge = (int) $batch->current_age;

                    if ($mechanism === 'mundur') {
                        $newAge = $currentAge - 1;
                    } elseif ($mechanism === 'maju') {
                        $newAge = $currentAge + 1;
                    } else {
                        $newAge = $currentAge;
                    }

                    $zonaStatus = $this->calculateZona($newAge, $product);

                    $batch->update([
                        'current_age' => $newAge,
                        'zona_status' => $zonaStatus,
                    ]);

                    $updated++;

                    if ($mechanism === 'mundur' && $product->conversion_reminder_age !== null) {
                        if ($newAge === (int) $product->conversion_reminder_age) {
                            $convReminders[] = $batch;
                        }
                    }

                    if ($mechanism === 'maju' && $product->steam_reminder_age !== null) {
                        if ($newAge === (int) $product->steam_reminder_age) {
                            $steamReminders[] = $batch;
                        }
                    }
                }
            });

        foreach ($convReminders as $batch) {
            event(new BatchConversionReminderEvent($batch));
        }

        foreach ($steamReminders as $batch) {
            event(new BatchSteamReminderEvent($batch));
        }

        $log->markProcessed();

        Log::info('BatchAgeDecrementJob: selesai.', [
            'date'            => $today,
            'updated'         => $updated,
            'conv_reminders'  => count($convReminders),
            'steam_reminders' => count($steamReminders),
        ]);
    }

    private function calculateZona(int $age, $product): string
    {
        $mechanism = $product->age_mechanism;

        if ($mechanism === 'mundur') {
            $freshness  = $product->freshness_score;
            $notify     = $product->notify_threshold_age;
            $convRemind = $product->conversion_reminder_age;

            if ($freshness !== null && $notify !== null) {
                if ($age <= (int) $freshness) {
                    return Batch::ZONA_MERAH;
                }
                if ($age <= (int) $notify) {
                    return Batch::ZONA_KUNING;
                }
                return Batch::ZONA_HIJAU;
            }

            if ($convRemind !== null) {
                if ($age < (int) $convRemind) {
                    return Batch::ZONA_MERAH;
                }
                if ($age === (int) $convRemind) {
                    return Batch::ZONA_KUNING;
                }
                return Batch::ZONA_HIJAU;
            }
        }

        if ($mechanism === 'maju') {
            $steamRemind = $product->steam_reminder_age;

            if ($steamRemind !== null) {
                if ($age >= (int) $steamRemind) {
                    return Batch::ZONA_MERAH;
                }
                if ($age === (int) $steamRemind - 1) {
                    return Batch::ZONA_KUNING;
                }
                return Batch::ZONA_HIJAU;
            }
        }

        return Batch::ZONA_HIJAU;
    }

    public function failed(Throwable $e): void
    {
        $eventId = 'batch-age-decrement-' . now()->timezone('Asia/Jakarta')->format('Y-m-d');
        $log     = QueueJobLog::where('event_id', $eventId)->first();

        if ($log) {
            $log->markFailed($e->getMessage());
        }

        Log::error('BatchAgeDecrementJob: gagal.', ['error' => $e->getMessage()]);
    }
}
