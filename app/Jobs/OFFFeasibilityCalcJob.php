<?php

namespace App\Jobs;

use App\Models\Batch;
use App\Models\OffAssessment;
use App\Models\OffSoResult;
use App\Models\WorkOrder;
use App\Models\WorkOrderBatchPick;
use App\Models\WorkOrderDetail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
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

        DB::transaction(function () use ($assessment, $workOrders, $capacityLimit, $manpowerLimit) {
            // Restore qty_available dari picks lama, lalu hapus semua (untuk re-kalkulasi).
            // Jika ini kalkulasi pertama: tidak ada picks lama, tidak ada yang di-restore.
            $this->restoreAndClearPicks($assessment->id);

            $cumulativeCapacity = 0;
            $cumulativeManpower = 0;

            foreach ($workOrders as $wo) {
                $soResult = $wo->offSoResult;

                $stockOk    = true;
                $capacityOk = true;
                $manpowerOk = true;
                $fleetOk    = true; // PENDING: business rule not finalized

                $woTotalQty = 0;

                foreach ($wo->workOrderDetails->sortBy('sequence') as $detail) {
                    $qtyNeeded    = $detail->qty_target;
                    $qtyAllocated = $this->runFifo($detail);

                    if ($qtyAllocated < $qtyNeeded) {
                        $stockOk = false;
                    }

                    $woTotalQty += $qtyAllocated;
                }

                if (($cumulativeCapacity + $woTotalQty) > $capacityLimit) {
                    $capacityOk = false;
                } else {
                    $cumulativeCapacity += $woTotalQty;
                }

                if (($cumulativeManpower + $woTotalQty) > $manpowerLimit) {
                    $manpowerOk = false;
                } else {
                    $cumulativeManpower += $woTotalQty;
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
     * Sebelum re-kalkulasi: kembalikan qty_available ke batch masing-masing,
     * lalu hapus semua picks milik assessment ini.
     * Jika kalkulasi pertama (tidak ada picks lama), method ini no-op.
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
     * Setiap batch yang dipakai langsung decrement qty_available,
     * sehingga assessment lain yang run concurrent melihat stok terupdate.
     * Returns total qty actually allocated.
     */
    private function runFifo(WorkOrderDetail $detail): int
    {
        $qtyNeeded = $detail->qty_target;
        $qtyLeft   = $qtyNeeded;

        // PRD/TDD: only HIJAU batches, FIFO by expiry_date.
        // lockForUpdate() mencegah race condition concurrent OFF jobs.
        $batches = Batch::where('product_id', $detail->product_id)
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

            WorkOrderBatchPick::create([
                'work_order_detail_id' => $detail->id,
                'batch_id'             => $batch->id,
                'zone_id'              => $batch->location ? $batch->location->zone_id : null,
                'qty_allocated'        => $take,
                'is_active'            => true,
                'is_reserved'          => true,
            ]);

            // Kurangi qty_available segera — assessment lain akan membaca sisa yang akurat
            $batch->decrement('qty_available', $take);
        }

        return $qtyNeeded - $qtyLeft;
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

        // Reset ke DRAFT. qty_available tidak perlu di-restore di sini karena
        // seluruh handle() berjalan dalam satu DB::transaction — jika job gagal
        // di tengah jalan, transaction rollback otomatis mengembalikan semua perubahan.
        OffAssessment::where('id', $this->assessmentId)
            ->where('status', OffAssessment::STATUS_CALCULATING)
            ->update(['status' => OffAssessment::STATUS_DRAFT]);
    }
}
