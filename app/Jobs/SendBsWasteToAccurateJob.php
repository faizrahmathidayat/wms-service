<?php

namespace App\Jobs;

use App\Services\AccurateApiService;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendBsWasteToAccurateJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries  = 3;
    public $backoff = [30, 120, 600];

    public $warehouseId;
    public $sortDate;
    public $accurateWarehouseId;

    public function __construct(int $warehouseId, string $sortDate, string $accurateWarehouseId)
    {
        $this->warehouseId          = $warehouseId;
        $this->sortDate             = $sortDate;
        $this->accurateWarehouseId  = $accurateWarehouseId;
    }

    public function handle(AccurateApiService $accurate): void
    {
        // 1. Ambil semua waste_records yang belum dikirim untuk warehouse + sort_date ini
        $rows = DB::table('waste_records AS wr')
            ->join('sort_records AS sr', 'sr.id', '=', 'wr.sort_record_id')
            ->join('products AS p',      'p.id',  '=', 'sr.product_id')
            ->join('zones AS z',         'z.id',  '=', 'wr.zone_id')
            ->select([
                'wr.id AS waste_record_id',
                'wr.zone_id',
                'z.name AS zone_name',
                'p.accurate_product_id',
                'wr.qty_wasted',
            ])
            ->where('sr.warehouse_id', $this->warehouseId)
            ->where('sr.sort_date',    $this->sortDate)
            ->whereNull('wr.adj_submitted_at')
            ->whereNotNull('wr.sort_record_id')
            ->get();

        if ($rows->isEmpty()) {
            Log::info('SendBsWasteToAccurateJob: tidak ada waste yang perlu dikirim', [
                'warehouse_id' => $this->warehouseId,
                'sort_date'    => $this->sortDate,
            ]);
            return;
        }

        // 2. Group per zona
        $byZone = $rows->groupBy('zone_id');
        $dateFormatted = Carbon::parse($this->sortDate)->format('d/m/Y');

        foreach ($byZone as $zoneId => $zoneRows) {
            $zoneName = $zoneRows->first()->zone_name;

            // 3. Build line items untuk zona ini
            $lines = [];
            foreach ($zoneRows as $r) {
                $lines[] = [
                    'accurate_product_id' => $r->accurate_product_id,
                    'qty_wasted'          => $r->qty_wasted,
                ];
            }

            $desc = "BS Sort H+1 — {$zoneName} — {$this->sortDate}";

            // 4. Submit ke Accurate
            $result = $accurate->submitItemAdjustment(
                $lines,
                $dateFormatted,
                $desc,
                $this->accurateWarehouseId
            );

            if (!$result) {
                throw new \Exception("Accurate API gagal untuk zona {$zoneName}");
            }

            // 5. Update waste_records dengan accurate_adj_id
            $wasteIds = $zoneRows->pluck('waste_record_id')->toArray();

            DB::table('waste_records')
                ->whereIn('id', $wasteIds)
                ->update([
                    'accurate_adj_id'  => (string) $result['id'],
                    'accurate_adj_no'  => $result['number'],
                    'adj_submitted_at' => now(),
                    'updated_at'       => now(),
                ]);

            Log::info('SendBsWasteToAccurateJob: zona berhasil dikirim', [
                'zone'     => $zoneName,
                'adj_no'   => $result['number'],
                'products' => count($lines),
            ]);
        }
    }

    public function failed(Throwable $e): void
    {
        Log::error('SendBsWasteToAccurateJob failed', [
            'warehouse_id' => $this->warehouseId,
            'sort_date'    => $this->sortDate,
            'error'        => $e->getMessage(),
        ]);
    }
}
