<?php

namespace App\Actions\Off;

use App\Models\OffAssessment;
use App\Models\OffSoResult;
use App\Models\WorkOrder;
use App\Services\Oms\OmsApiServiceInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class OverrideOffAssessmentAction
{
    /** @var OmsApiServiceInterface */
    private $omsApi;

    public function __construct(OmsApiServiceInterface $omsApi)
    {
        $this->omsApi = $omsApi;
    }

    /**
     * @param  OffAssessment $assessment
     * @param  int[]         $soResultIds   ID off_so_results yang di-override
     * @param  string        $reason
     */
    public function execute(OffAssessment $assessment, array $soResultIds, string $reason): OffAssessment
    {
        if ($assessment->status !== OffAssessment::STATUS_CALCULATED) {
            throw ValidationException::withMessages([
                'status' => 'Override hanya bisa dilakukan saat assessment berstatus CALCULATED.',
            ]);
        }

        // Pastikan semua SO result yang diminta milik assessment ini
        $soResults = OffSoResult::whereIn('id', $soResultIds)
            ->where('assessment_id', $assessment->id)
            ->get();

        if ($soResults->count() !== count($soResultIds)) {
            throw ValidationException::withMessages([
                'off_so_result_ids' => 'Satu atau lebih SO result tidak ditemukan di assessment ini.',
            ]);
        }

        // Hanya boleh override yang TIDAK_LAYAK atau PARTIAL
        $notEligible = $soResults->filter(function ($r) {
            return $r->feasibility_status === 'LAYAK';
        });

        if ($notEligible->isNotEmpty()) {
            throw ValidationException::withMessages([
                'off_so_result_ids' => 'SO result dengan status LAYAK tidak perlu di-override.',
            ]);
        }

        $result = DB::transaction(function () use ($assessment, $soResults, $reason) {
            foreach ($soResults as $soResult) {
                $soResult->update([
                    'final_status'    => 'OVERRIDDEN',
                    'override_reason' => $reason,
                ]);

                // Aktifkan WO milik SO result yang di-override
                WorkOrder::where('off_so_result_id', $soResult->id)
                    ->where('status', WorkOrder::STATUS_DRAFT)
                    ->update(['status' => WorkOrder::STATUS_ACTIVE]);
            }

            // Aktifkan juga WO yang memang LAYAK (sama seperti approve normal)
            $assessment->load('workOrders.offSoResult');
            WorkOrder::where('assessment_id', $assessment->id)
                ->whereHas('offSoResult', function ($q) {
                    $q->where('feasibility_status', 'LAYAK');
                })
                ->where('status', WorkOrder::STATUS_DRAFT)
                ->update(['status' => WorkOrder::STATUS_ACTIVE]);

            $assessment->update([
                'status'      => OffAssessment::STATUS_OVERRIDDEN,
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
