<?php

namespace App\Actions\Off;

use App\Models\OffAssessment;
use App\Models\WorkOrder;
use App\Services\Oms\OmsApiServiceInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class ApproveOffAssessmentAction
{
    /** @var OmsApiServiceInterface */
    private $omsApi;

    public function __construct(OmsApiServiceInterface $omsApi)
    {
        $this->omsApi = $omsApi;
    }

    public function execute(OffAssessment $assessment): OffAssessment
    {
        if ($assessment->status !== OffAssessment::STATUS_CALCULATED) {
            throw ValidationException::withMessages([
                'status' => 'Assessment harus berstatus CALCULATED sebelum dapat di-approve.',
            ]);
        }

        $result = DB::transaction(function () use ($assessment) {
            // Activate only LAYAK work orders
            WorkOrder::where('assessment_id', $assessment->id)
                ->whereHas('offSoResult', function ($q) {
                    $q->where('feasibility_status', 'LAYAK');
                })
                ->where('status', WorkOrder::STATUS_DRAFT)
                ->update(['status' => WorkOrder::STATUS_ACTIVE]);

            $assessment->update([
                'status'      => OffAssessment::STATUS_APPROVED,
                'approved_by' => auth()->id(),
            ]);

            return $assessment->fresh();
        });

        // Notify OMS for each activated WO (outside transaction, errors non-fatal)
        WorkOrder::where('assessment_id', $result->id)
            ->where('status', WorkOrder::STATUS_ACTIVE)
            ->whereNotNull('oms_so_id')
            ->pluck('oms_so_id')
            ->each(function ($omsSOId) {
                try {
                    $this->omsApi->updateStatusOff($omsSOId, ['status_off' => 'processed']);
                } catch (\Throwable $e) {
                    Log::error('OMS updateStatusOff [processed] gagal', [
                        'oms_so_id' => $omsSOId,
                        'error'     => $e->getMessage(),
                    ]);
                }
            });

        return $result;
    }
}
