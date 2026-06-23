<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FifoValidationService
{
    /**
     * Validasi FIFO untuk satu batch di zona sumber tertentu.
     *
     * Cek apakah ada batch yang lebih tua (arrived_at lebih kecil)
     * dengan product yang sama di zona yang sama, yang masih memiliki
     * effective_remaining > 0.
     *
     * effective_remaining = (qty_received - qty_rejected) - SUM(qty_sent WHERE status IN ('SENT','CONFIRMED'))
     *
     * Menggunakan stok fisik (qty_received - qty_rejected) bukan qty_available,
     * karena qty_available berkurang saat WO dibuat (reservasi) — bukan saat handover.
     * Handover memindahkan stok WO-reserved, sehingga validasi harus terhadap stok fisik.
     *
     * @throws ValidationException jika FIFO dilanggar
     */
    public function validate(int $batchId, int $fromZoneId): void
    {
        $older = $this->findOlderBatchWithStock($batchId, $fromZoneId);

        if ($older !== null) {
            throw ValidationException::withMessages([
                'items' => [
                    "FIFO violation: batch \"{$older->older_code}\" untuk produk \"{$older->product_name}\""
                    . " masih tersedia ({$older->qty_remaining} unit) di zona ini."
                    . " Gunakan batch tersebut terlebih dahulu.",
                ],
            ]);
        }
    }

    /**
     * Ambil batch tertua yang masih tersedia (effective_remaining > 0)
     * untuk produk tertentu di zona tertentu.
     *
     * Berguna untuk saran UI: "Gunakan batch ini."
     *
     * @return object|null  stdClass { id, code, arrived_at, qty_remaining }
     */
    public function getOldestAvailable(int $productId, int $fromZoneId): ?object
    {
        return DB::table('batches AS b')
            ->join('locations AS l', 'l.id', '=', 'b.location_id')
            ->where('b.product_id', $productId)
            ->where('l.zone_id', $fromZoneId)
            ->whereNotIn('b.status', ['CONSUMED', 'WASTED', 'REJECTED'])
            ->selectRaw(
                'b.id, b.code, b.arrived_at,'
                . ' ((b.qty_received - b.qty_rejected) - COALESCE(('
                . '     SELECT SUM(hd2.qty_sent)'
                . '     FROM handover_details hd2'
                . '     JOIN handover_headers hh2 ON hh2.id = hd2.handover_header_id'
                . '     WHERE hd2.batch_id = b.id'
                . "       AND hh2.status IN ('SENT', 'CONFIRMED')"
                . ' ), 0)) AS qty_remaining'
            )
            ->havingRaw('qty_remaining > 0')
            ->orderBy('b.arrived_at', 'asc')
            ->first();
    }

    /**
     * Cari batch lebih tua dari batch_id di zona from_zone_id
     * yang masih punya effective_remaining > 0.
     *
     * Return null jika tidak ada (FIFO aman).
     *
     * @return object|null  stdClass { older_id, older_code, older_arrived_at, product_name, qty_remaining }
     */
    private function findOlderBatchWithStock(int $batchId, int $fromZoneId): ?object
    {
        return DB::table('batches AS b_target')
            ->join('batches AS b_older', function ($join) {
                $join->on('b_older.product_id', '=', 'b_target.product_id')
                     ->whereColumn('b_older.arrived_at', '<', 'b_target.arrived_at')
                     ->whereRaw('b_older.id != b_target.id')
                     ->whereNotIn('b_older.status', ['CONSUMED', 'WASTED', 'REJECTED']);
            })
            ->join('locations AS l_older', function ($join) use ($fromZoneId) {
                $join->on('l_older.id', '=', 'b_older.location_id')
                     ->where('l_older.zone_id', '=', $fromZoneId);
            })
            ->join('products AS p', 'p.id', '=', 'b_older.product_id')
            ->where('b_target.id', $batchId)
            ->selectRaw(
                'b_older.id AS older_id,'
                . ' b_older.code AS older_code,'
                . ' b_older.arrived_at AS older_arrived_at,'
                . ' p.name AS product_name,'
                . ' ((b_older.qty_received - b_older.qty_rejected) - COALESCE(('
                . '     SELECT SUM(hd2.qty_sent)'
                . '     FROM handover_details hd2'
                . '     JOIN handover_headers hh2 ON hh2.id = hd2.handover_header_id'
                . '     WHERE hd2.batch_id = b_older.id'
                . "       AND hh2.status IN ('SENT', 'CONFIRMED')"
                . ' ), 0)) AS qty_remaining'
            )
            ->havingRaw('qty_remaining > 0')
            ->orderBy('b_older.arrived_at', 'asc')
            ->first();
    }
}
