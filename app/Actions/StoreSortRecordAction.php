<?php

namespace App\Actions;

use App\Jobs\SendBsWasteToAccurateJob;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class StoreSortRecordAction
{
    /**
     * Eksekusi 6-step transaction untuk menyimpan hasil sort BS H+1.
     *
     * @param  array   $data         validated data: warehouse_id, sort_date, items[]
     * @param  object  $user         JWT user
     * @param  string  $accurateWarehouseId  ID gudang di Accurate (untuk job)
     * @return array   ['sort_record_ids' => [], 'waste_records_created' => int, 'batches_deducted' => int]
     */
    public function execute(array $data, object $user, string $accurateWarehouseId): array
    {
        $warehouseId = $data['warehouse_id'];
        $sortDate    = $data['sort_date'];

        $sortRecordIds      = [];
        $totalWasteCreated  = 0;
        $totalBatchDeducted = 0;

        DB::transaction(function () use (
            $data, $user, $warehouseId, $sortDate,
            &$sortRecordIds, &$totalWasteCreated, &$totalBatchDeducted
        ) {
            foreach ($data['items'] as $item) {
                $productId = $item['product_id'];

                // Step 1 — INSERT sort_records
                // UNIQUE(warehouse_id, sort_date, product_id) otomatis throw jika double-sort
                $sortRecordId = DB::table('sort_records')->insertGetId([
                    'warehouse_id'    => $warehouseId,
                    'product_id'      => $productId,
                    'sort_date'       => $sortDate,
                    'qty_retak_halus' => $item['qty_retak_halus'],
                    'qty_retak_parah' => $item['qty_retak_parah'],
                    'qty_bolong'      => $item['qty_bolong'],
                    'qty_abnormal'    => $item['qty_abnormal'],
                    'qty_mutasi_fg'   => $item['qty_mutasi_fg'],
                    'qty_mutasi_toko' => $item['qty_mutasi_toko'],
                    'qty_musnah'      => $item['qty_musnah'],
                    'sorted_by'       => $user->id,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ]);

                $sortRecordIds[] = $sortRecordId;

                // Step 2 — Tandai inventory_bs yang di-sort + SELECT untuk step 3 & 5
                DB::statement('
                    UPDATE inventory_bs ib
                    JOIN batches b ON b.id = ib.batch_id
                    SET ib.sort_record_id = ?,
                        ib.updated_at     = ?
                    WHERE ib.warehouse_id    = ?
                      AND b.product_id       = ?
                      AND ib.sort_record_id IS NULL
                      AND ib.date_collected <= ?
                ', [$sortRecordId, now(), $warehouseId, $productId, $sortDate]);

                $taggedRows = DB::table('inventory_bs')
                    ->select(['zone_id', 'batch_id', 'qty_bolong', 'qty_retak_halus', 'qty_retak_parah', 'qty_abnormal'])
                    ->where('sort_record_id', $sortRecordId)
                    ->get();

                if ($taggedRows->isEmpty()) {
                    throw new \Exception("Tidak ada BS untuk produk ID {$productId} pada tanggal {$sortDate}");
                }

                $bsTotal = $taggedRows->sum(function ($r) {
                    return $r->qty_bolong + $r->qty_retak_halus
                         + $r->qty_retak_parah + $r->qty_abnormal;
                });

                // Step 3 — Hitung proporsi waste per zona (PHP, tanpa query baru)
                $totalWaste = $item['qty_mutasi_toko'] + $item['qty_musnah'];

                $grouped = [];
                foreach ($taggedRows as $r) {
                    $zid = $r->zone_id;
                    if (!isset($grouped[$zid])) {
                        $grouped[$zid] = 0;
                    }
                    $grouped[$zid] += $r->qty_bolong + $r->qty_retak_halus
                                    + $r->qty_retak_parah + $r->qty_abnormal;
                }

                $zoneWastes = [];
                foreach ($grouped as $zoneId => $bsZone) {
                    $qty = ($bsTotal > 0)
                        ? (int) round($bsZone / $bsTotal * $totalWaste)
                        : 0;

                    $zoneWastes[] = [
                        'zone_id'    => $zoneId,
                        'qty_wasted' => $qty,
                    ];
                }

                // Step 4 — INSERT waste_records per zona (bulk, 1 query)
                $wasteRows = [];
                foreach ($zoneWastes as $zw) {
                    if ($zw['qty_wasted'] <= 0) {
                        continue;
                    }
                    $wasteRows[] = [
                        'batch_id'       => null,
                        'sort_record_id' => $sortRecordId,
                        'zone_id'        => $zw['zone_id'],
                        'qty_wasted'     => $zw['qty_wasted'],
                        'reason'         => 'BS Sort H+1',
                        'created_by'     => $user->id,
                        'created_at'     => now(),
                        'updated_at'     => now(),
                    ];
                }

                if (!empty($wasteRows)) {
                    DB::table('waste_records')->insert($wasteRows);
                    $totalWasteCreated += count($wasteRows);
                }

                // Step 5 — Deduct batches.qty_available proporsional per batch (1 query CASE WHEN)
                $batchGrouped = [];
                foreach ($taggedRows as $r) {
                    $bid = $r->batch_id;
                    if (!isset($batchGrouped[$bid])) {
                        $batchGrouped[$bid] = 0;
                    }
                    $batchGrouped[$bid] += $r->qty_bolong + $r->qty_retak_halus
                                        + $r->qty_retak_parah + $r->qty_abnormal;
                }

                $deductions = [];
                foreach ($batchGrouped as $batchId => $contributed) {
                    $deduct = ($bsTotal > 0)
                        ? (int) round($contributed / $bsTotal * $totalWaste)
                        : 0;

                    if ($deduct > 0) {
                        $deductions[] = ['batch_id' => $batchId, 'deduct' => $deduct];
                    }
                }

                if (!empty($deductions)) {
                    $whenClauses  = implode(' ', array_fill(0, count($deductions), 'WHEN ? THEN qty_available - ?'));
                    $caseBindings = [];
                    $batchIds     = [];

                    foreach ($deductions as $d) {
                        $caseBindings[] = $d['batch_id'];
                        $caseBindings[] = $d['deduct'];
                        $batchIds[]     = $d['batch_id'];
                    }

                    $placeholders = implode(',', array_fill(0, count($batchIds), '?'));

                    DB::statement(
                        "UPDATE batches SET qty_available = CASE id {$whenClauses} END, updated_at = ? WHERE id IN ({$placeholders})",
                        array_merge($caseBindings, [now()], $batchIds)
                    );

                    $totalBatchDeducted += count($deductions);
                }

                // Step 6 — qty_mutasi_fg: flow terpisah (Handover ke zone FG)
                if ($item['qty_mutasi_fg'] > 0) {
                    Log::info('StoreSortRecordAction: qty_mutasi_fg pending FG transfer', [
                        'sort_record_id' => $sortRecordId,
                        'product_id'     => $productId,
                        'qty'            => $item['qty_mutasi_fg'],
                    ]);
                }
            }
        });

        // Dispatch job ke Accurate setelah transaction sukses (Opsi B: auto after sort)
        SendBsWasteToAccurateJob::dispatch($warehouseId, $sortDate, $accurateWarehouseId);

        return [
            'sort_record_ids'      => $sortRecordIds,
            'waste_records_created' => $totalWasteCreated,
            'batches_deducted'     => $totalBatchDeducted,
        ];
    }
}
