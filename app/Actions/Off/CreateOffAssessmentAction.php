<?php

namespace App\Actions\Off;

use App\Data\Off\CreateOffAssessmentData;
use App\Jobs\OFFFeasibilityCalcJob;
use App\Models\OffAssessment;
use App\Models\OffSoResult;
use App\Models\WorkOrder;
use App\Models\WorkOrderDetail;
use App\Services\Oms\OmsApiServiceInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CreateOffAssessmentAction
{
    /** @var OmsApiServiceInterface */
    private $omsApi;

    public function __construct(OmsApiServiceInterface $omsApi)
    {
        $this->omsApi = $omsApi;
    }

    public function execute(CreateOffAssessmentData $data): OffAssessment
    {
        // Fetch SO details from OMS BEFORE opening DB transaction.
        // HTTP calls must not hold DB locks.
        $soDetails = [];
        foreach ($data->soIds as $omsSOId) {
            $soDetails[$omsSOId] = $this->omsApi->getSoDetail($omsSOId);
        }

        $isToday = ($data->assessmentDate === now()->toDateString());
        $status  = $isToday ? OffAssessment::STATUS_CALCULATING : OffAssessment::STATUS_DRAFT;

        $assessment = DB::transaction(function () use ($data, $soDetails, $isToday, $status) {
            $assessment = OffAssessment::create([
                'warehouse_id'    => $data->warehouseId,
                'assessment_date' => $data->assessmentDate,
                'staff_present'   => $data->staffPresent,
                'drivers_present' => $data->driversPresent,
                'status'          => $status,
                'created_by'      => auth()->id(),
            ]);

            // Real SOs from OMS
            foreach ($soDetails as $omsSOId => $soDetail) {
                $soResult = OffSoResult::create([
                    'assessment_id' => $assessment->id,
                    'oms_so_id'     => $omsSOId,
                    'is_estimasi'   => false,
                    'customer_id'   => $soDetail->customerId,
                ]);

                $wo = WorkOrder::create([
                    'assessment_id'    => $assessment->id,
                    'off_so_result_id' => $soResult->id,
                    'oms_so_id'        => $omsSOId,
                    'customer_id'      => $soDetail->customerId,
                    'status'           => WorkOrder::STATUS_DRAFT,
                    'amount'           => $soDetail->amount,
                    'voucher_type'     => $soDetail->voucherType,
                    'voucher_code'     => $soDetail->voucherCode,
                    'voucher_value'    => $soDetail->voucherValue,
                    'voucher_amount'   => $soDetail->voucherAmount,
                    'shipping_cost'    => $soDetail->shippingCost,
                    'total'            => $soDetail->total,
                    'created_by'       => auth()->id(),
                ]);

                foreach ($soDetail->items as $sequence => $item) {
                    WorkOrderDetail::create([
                        'work_order_id'   => $wo->id,
                        'product_id'      => $item->productId,
                        'qty_target'      => $item->qtyOrdered,
                        'qty_completion'  => 0,
                        'price'           => $item->price,
                        'amount'          => $item->amount,
                        'tax_value'       => $item->taxValue,
                        'tax_amount'      => $item->taxAmount,
                        'discount_value'  => $item->discountValue,
                        'discount_amount' => $item->discountAmount,
                        'total'           => $item->total,
                        'status'          => 'DRAFT',
                        'sequence'        => $sequence + 1,
                    ]);
                }
            }

            // Estimasi rows (no OMS SO)
            foreach ($data->estimasi as $estimasiRow) {
                $soResult = OffSoResult::create([
                    'assessment_id' => $assessment->id,
                    'oms_so_id'     => null,
                    'is_estimasi'   => true,
                    'customer_id'   => null,
                ]);

                $wo = WorkOrder::create([
                    'assessment_id'    => $assessment->id,
                    'off_so_result_id' => $soResult->id,
                    'oms_so_id'        => null,
                    'customer_id'      => null,
                    'status'           => WorkOrder::STATUS_DRAFT,
                    'amount'           => 0,
                    'total'            => 0,
                    'created_by'       => auth()->id(),
                ]);

                foreach ($estimasiRow['items'] as $sequence => $item) {
                    WorkOrderDetail::create([
                        'work_order_id'  => $wo->id,
                        'product_id'     => (int) $item['product_id'],
                        'qty_target'     => (int) $item['qty'],
                        'qty_completion' => 0,
                        'price'          => 0,
                        'amount'         => 0,
                        'tax_value'      => 0,
                        'tax_amount'     => 0,
                        'discount_value' => 0,
                        'discount_amount'=> 0,
                        'total'          => 0,
                        'status'         => 'DRAFT',
                        'sequence'       => $sequence + 1,
                    ]);
                }
            }

            if ($isToday) {
                OFFFeasibilityCalcJob::dispatch($assessment->id);
            }

            return $assessment;
        });

        // Notify OMS for each real SO (outside transaction, errors non-fatal)
        foreach ($data->soIds as $omsSOId) {
            try {
                $this->omsApi->updateStatusOff($omsSOId, ['status_off' => 'process']);
            } catch (\Throwable $e) {
                Log::error('OMS updateStatusOff [process] gagal', [
                    'oms_so_id' => $omsSOId,
                    'error'     => $e->getMessage(),
                ]);
            }
        }

        return $assessment;
    }
}
