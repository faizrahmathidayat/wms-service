<?php

namespace App\Events;

use App\Models\Batch;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class BatchConversionReminderEvent
{
    use Dispatchable, SerializesModels;

    public $batch;

    public function __construct(Batch $batch)
    {
        $this->batch = $batch;
    }
}
