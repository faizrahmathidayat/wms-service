<?php

namespace App\Console;

use App\Jobs\BatchAgeDecrementJob;
use App\Jobs\OFFFeasibilityCalcJob;
use App\Models\OffAssessment;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        $schedule->job(new BatchAgeDecrementJob)
            ->dailyAt('00:01')
            ->timezone('Asia/Jakarta');

        // Trigger feasibility calculation for DRAFT assessments scheduled for today
        $schedule->call(function () {
            OffAssessment::where('status', OffAssessment::STATUS_DRAFT)
                ->whereDate('assessment_date', now()->toDateString())
                ->each(function ($assessment) {
                    $assessment->update(['status' => OffAssessment::STATUS_CALCULATING]);
                    OFFFeasibilityCalcJob::dispatch($assessment->id);
                });
        })
        ->dailyAt('07:00')
        ->timezone('Asia/Jakarta')
        ->name('off-feasibility-auto-trigger')
        ->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
