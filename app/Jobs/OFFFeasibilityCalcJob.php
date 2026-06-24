<?php

namespace App\Jobs;

use App\Models\Batch;
use App\Models\OffAssessment;
use App\Models\ProductConversion;
use App\Models\WorkOrder;
use App\Models\WorkOrderBatchPick;
use App\Models\WorkOrderDetail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class OFFFeasibilityCalcJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries   = 3;
    public $timeout = 120;

    /** @var int */
    public $assessmentId;

    public function __construct(int $assessmentId)
    {
        $this->assessmentId = $assessmentId;
        $this->onQueue('scheduler');
    }

    public function handle(): void
    {
        $assessment = OffAssessment::with([
            'workOrders.workOrderDetails',
            'workOrders.offSoResult',
        ])->findOrFail($this->assessmentId);

        Log::info('OFFFeasibilityCalcJob started', ['assessment_id' => $this->assessmentId]);

        $workOrders    = $assessment->workOrders->sortBy('id');
        $capacityLimit = $assessment->staff_present * 10000;
        $manpowerLimit = $assessment->staff_present * 10000;

        // Pre-load semua konversi FG→RM untuk produk yang ada di WO ini.
        // Key: fg_product_id (int). Value: ProductConversion (dengan rmProduct eager-loaded).
        $conversions = $this->loadConversions($workOrders);

        DB::transaction(function () use ($assessment, $workOrders, $capacityLimit, $manpowerLimit, $conversions) {
            $this->restoreAndClearPicks($assessment->id);

            $cumulativeCapacity = 0;
            $cumulativeManpower = 0;

            foreach ($workOrders as $wo) {
                $soResult = $wo->offSoResult;

                $stockOk    = true;
                $capacityOk = true;
                $manpowerOk = true;
                $fleetOk    = true; // PENDING: business rule not finalized

                // Akumulasi kebutuhan RM dalam satuan butir untuk capacity_ok.
                // Hanya produk RM unit 'butir' yang dihitung (produk curah/KG tidak melalui packing line).
                $woTotalQtyRm = 0;

                foreach ($wo->workOrderDetails->sortBy('sequence') as $detail) {
                    $conversion = $conversions[$detail->product_id] ?? null;

                    if (!$conversion) {
                        Log::warning('OFFFeasibilityCalcJob: no product_conversion found', [
                            'product_id'    => $detail->product_id,
                            'wo_detail_id'  => $detail->id,
                            'assessment_id' => $this->assessmentId,
                        ]);
                        $stockOk = false;
                        continue;
                    }

                    // qty_target = FG units (PACK, KG, dll)
                    // qty_needed_rm = satuan RM (butir, kg, dll sesuai RM unit)
                    $qtyNeededRm    = (int) ceil($detail->qty_target * $conversion->conversion_factor);
                    $qtyAllocatedRm = $this->runFifo($detail, $conversion->rm_product_id, $qtyNeededRm);

                    if ($qtyAllocatedRm < $qtyNeededRm) {
                        $stockOk = false;
                    }

                    // Kapasitas SDM dihitung hanya untuk RM unit 'butir' — packing line per butir telur.
                    if ($conversion->rmProduct && $conversion->rmProduct->unit === 'butir') {
                        $woTotalQtyRm += $qtyNeededRm;
                    }
                }

                if (($cumulativeCapacity + $woTotalQtyRm) > $capacityLimit) {
                    $capacityOk = false;
                } else {
                    $cumulativeCapacity += $woTotalQtyRm;
                }

                if (($cumulativeManpower + $woTotalQtyRm) > $manpowerLimit) {
                    $manpowerOk = false;
                } else {
                    $cumulativeManpower += $woTotalQtyRm;
                }

                $feasibilityStatus = $this->computeFeasibility($stockOk, $capacityOk, $manpowerOk, $fleetOk);

                if ($soResult) {
                    $soResult->update([
                        'stock_ok'           => $stockOk,
                        'capacity_ok'        => $capacityOk,
                        'manpower_ok'        => $manpowerOk,
                        'fleet_ok'           => $fleetOk,
                        'feasibility_status' => $feasibilityStatus,
                    ]);
                }
            }

            $assessment->update(['status' => OffAssessment::STATUS_CALCULATED]);
        });

        Log::info('OFFFeasibilityCalcJob completed', ['assessment_id' => $this->assessmentId]);
    }

    /**
     * Pre-load semua ProductConversion untuk product_id yang muncul di WO details.
     * Dikerjakan di luar transaction agar tidak menahan koneksi saat query lookup.
     *
     * @return array<int, ProductConversion>  key = fg_product_id
     */
    private function loadConversions(Collection $workOrders): array
    {
        $productIds = $workOrders->flatMap(function ($wo) {
            return $wo->workOrderDetails->pluck('product_id');
        })->unique()->values()->all();

        return ProductConversion::with('rmProduct')
            ->whereIn('fg_product_id', $productIds)
            ->get()
            ->keyBy('fg_product_id')
            ->all();
    }

    /**
     * Sebelum re-kalkulasi: kembalikan qty_available ke batch masing-masing,
     * lalu hapus semua picks milik assessment ini.
     */
    private function restoreAndClearPicks(int $assessmentId): void
    {
        $picks = DB::table('work_order_batch_picks as wbp')
            ->join('work_order_details as wod', 'wod.id', '=', 'wbp.work_order_detail_id')
            ->join('work_orders as wo', 'wo.id', '=', 'wod.work_order_id')
            ->where('wo.assessment_id', $assessmentId)
            ->select('wbp.batch_id', DB::raw('SUM(wbp.qty_allocated) as total_allocated'))
            ->groupBy('wbp.batch_id')
            ->get();

        foreach ($picks as $pick) {
            Batch::where('id', $pick->batch_id)
                ->increment('qty_available', (int) $pick->total_allocated);
        }

        WorkOrderBatchPick::whereHas('workOrderDetail.workOrder', function ($q) use ($assessmentId) {
            $q->where('assessment_id', $assessmentId);
        })->delete();
    }

    /**
     * FIFO batch allocation untuk satu work_order_detail.
     *
     * @param  WorkOrderDetail $detail
     * @param  int             $rmProductId  products.id dari RM (hasil lookup product_conversions)
     * @param  int             $qtyNeededRm  kebutuhan dalam satuan RM (butir/kg/dll)
     * @return int             qty_allocated dalam satuan RM
     */
    private function runFifo(WorkOrderDetail $detail, int $rmProductId, int $qtyNeededRm): int
    {
        $qtyLeft = $qtyNeededRm;

        // Hanya batch HIJAU, FIFO by expiry_date.
        // lockForUpdate() mencegah race condition concurrent OFF jobs.
        $batches = Batch::where('product_id', $rmProductId)
            ->where('zona_status', Batch::ZONA_HIJAU)
            ->where('qty_available', '>', 0)
            ->orderBy('expiry_date')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        foreach ($batches as $batch) {
            if ($qtyLeft <= 0) {
                break;
            }

            $take    = min($qtyLeft, $batch->qty_available);
            $qtyLeft -= $take;

            // qty_allocated disimpan dalam satuan RM (butir/kg).
            WorkOrderBatchPick::create([
                'work_order_detail_id' => $detail->id,
                'batch_id'             => $batch->id,
                'zone_id'              => $batch->location ? $batch->location->zone_id : null,
                'qty_allocated'        => $take,
                'is_active'            => true,
                'is_reserved'          => true,
            ]);

            $batch->decrement('qty_available', $take);
        }

        return $qtyNeededRm - $qtyLeft;
    }

    /**
     * LAYAK: all 4 ok. PARTIAL: at least 1 ok. TIDAK_LAYAK: none ok.
     */
    private function computeFeasibility(bool $stockOk, bool $capacityOk, bool $manpowerOk, bool $fleetOk): string
    {
        $allOk = $stockOk && $capacityOk && $manpowerOk && $fleetOk;
        $anyOk = $stockOk || $capacityOk || $manpowerOk || $fleetOk;

        if ($allOk) {
            return 'LAYAK';
        }
        if ($anyOk) {
            return 'PARTIAL';
        }
        return 'TIDAK_LAYAK';
    }

    public function failed(Throwable $exception): void
    {
        Log::error('OFFFeasibilityCalcJob failed', [
            'assessment_id' => $this->assessmentId,
            'error'         => $exception->getMessage(),
        ]);

        OffAssessment::where('id', $this->assessmentId)
            ->where('status', OffAssessment::STATUS_CALCULATING)
            ->update(['status' => OffAssessment::STATUS_DRAFT]);
    }
}
