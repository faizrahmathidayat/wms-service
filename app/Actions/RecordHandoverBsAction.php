<?php

namespace App\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RecordHandoverBsAction
{
    /**
     * Insert ke inventory_bs untuk semua handover_details yang memiliki BS > 0.
     * Dipanggil setelah handover_header status → CONFIRMED.
     *
     * @param  int  $headerId
     * @return int  Jumlah baris yang di-insert
     */
    public function execute(int $headerId): int
    {
        $header = DB::table('handover_headers')
            ->where('id', $headerId)
            ->first(['id', 'warehouse_id', 'from_zone_id']);

        if (!$header) {
            return 0;
        }

        $details = DB::table('handover_details')
            ->where('handover_header_id', $headerId)
            ->get();

        $today = now()->toDateString();
        $now   = now();

        $rows = [];
        foreach ($details as $d) {
            $totalBs = $d->qty_bolong + $d->qty_retak_halus
                     + $d->qty_retak_parah + $d->qty_abnormal;

            if ($totalBs <= 0) {
                continue;
            }

            $rows[] = [
                'warehouse_id'       => $header->warehouse_id,
                'zone_id'            => $header->from_zone_id,
                'handover_detail_id' => $d->id,
                'batch_id'           => $d->batch_id,
                'date_collected'     => $today,
                'qty_bolong'         => $d->qty_bolong,
                'qty_retak_halus'    => $d->qty_retak_halus,
                'qty_retak_parah'    => $d->qty_retak_parah,
                'qty_abnormal'       => $d->qty_abnormal,
                'sort_record_id'     => null,
                'created_at'         => $now,
                'updated_at'         => $now,
            ];
        }

        if (!empty($rows)) {
            // insertOrIgnore: UNIQUE(handover_detail_id) mencegah duplikasi jika confirm dipanggil 2x
            DB::table('inventory_bs')->insertOrIgnore($rows);
        }

        Log::info('RecordHandoverBsAction: inserted', [
            'header_id' => $headerId,
            'rows'      => count($rows),
        ]);

        return count($rows);
    }
}
