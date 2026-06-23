<?php

namespace App\Actions\Off;

use App\Jobs\OFFFeasibilityCalcJob;
use App\Models\OffAssessment;
use App\Models\WorkOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeleteEstimasiAction
{
    public function execute(OffAssessment $assessment, WorkOrder $workOrder): void
    {
        if ($assessment->status === OffAssessment::STATUS_CALCULATING) {
            throw ValidationException::withMessages([
                'status' => 'Tidak dapat menghapus estimasi saat assessment sedang dalam proses kalkulasi.',
            ]);
        }

        if (!$workOrder->offSoResult || !$workOrder->offSoResult->is_estimasi) {
            throw ValidationException::withMessages([
                'work_order' => 'Work order ini bukan estimasi.',
            ]);
        }

        if ($workOrder->assessment_id !== $assessment->id) {
            throw ValidationException::withMessages([
                'work_order' => 'Work order tidak ditemukan di assessment ini.',
            ]);
        }

        DB::transaction(function () use ($assessment, $workOrder) {
            // Cascade: detail picks, details, WO, SO result
            foreach ($workOrder->workOrderDetails as $detail) {
                $detail->workOrderBatchPicks()->delete();
            }
            $workOrder->workOrderDetails()->delete();
            $workOrder->offSoResult()->delete();
            $workOrder->delete();

            // Re-trigger calculation if assessment was already calculated
            if ($assessment->status === OffAssessment::STATUS_CALCULATED) {
                $assessment->update(['status' => OffAssessment::STATUS_CALCULATING]);
                OFFFeasibilityCalcJob::dispatch($assessment->id);
            }
        });
    }
}
