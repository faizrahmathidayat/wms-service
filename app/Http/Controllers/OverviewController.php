<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Models\Product;
use App\Models\Warehouse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OverviewController extends Controller
{
    /**
     * @OA\Get(
     *     path="/overview/supplier-scorecard",
     *     tags={"Overview"},
     *     summary="Supplier QC Scorecard — score, trend, dan status per supplier per produk",
     *     description="Score, trend, dan status dihitung dari seluruh data qc_checks yang ada (tanpa filter tanggal).",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="per_page", in="query", required=false, description="Default 15, max 50", @OA\Schema(type="integer")),
     *     @OA\Parameter(name="page",     in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Response(
     *         response=200,
     *         description="OK",
     *         @OA\JsonContent(
     *             allOf={@OA\Schema(ref="#/components/schemas/SuccessResponse")},
     *             @OA\Property(property="data", type="array", @OA\Items(
     *                 type="object",
     *                 @OA\Property(property="supplier_id",   type="integer", example=1),
     *                 @OA\Property(property="supplier_name", type="string",  example="PT Telur Mandiri"),
     *                 @OA\Property(property="product_id",   type="integer", example=3),
     *                 @OA\Property(property="product_name", type="string",  example="Telur Negeri"),
     *                 @OA\Property(property="score",        type="number",  example=96.4,    nullable=true, description="% qc_checks is_passed=true dari semua data"),
     *                 @OA\Property(property="session_count",type="integer", example=48,      description="Jumlah session unik"),
     *                 @OA\Property(property="trend",        type="string",  example="up",    nullable=true, description="up/flat/down — null jika data < 6 checks"),
     *                 @OA\Property(property="status",       type="string",  example="trusted",nullable=true,description="trusted (>=90%) / watch (<90%)")
     *             ))
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function supplierScorecard(Request $request): JsonResponse
    {
        $perPage = min((int) $request->input('per_page', 15), 50);

        // Aggregasi score & session_count di SQL, paginate per supplier+product
        $paginated = DB::table('qc_checks')
            ->join('batches',            'batches.id',            '=', 'qc_checks.batch_id')
            ->join('receiving_sessions', 'receiving_sessions.id', '=', 'batches.receiving_session_id')
            ->whereNotNull('receiving_sessions.supplier_id')
            ->select([
                'receiving_sessions.supplier_id',
                'batches.product_id',
                DB::raw('COUNT(*) as total'),
                DB::raw('SUM(qc_checks.is_passed) as passed'),
                DB::raw('COUNT(DISTINCT batches.receiving_session_id) as session_count'),
            ])
            ->groupBy('receiving_sessions.supplier_id', 'batches.product_id')
            ->orderByRaw('(SUM(qc_checks.is_passed) / COUNT(*)) DESC')
            ->simplePaginate($perPage);

        if (collect($paginated->items())->isEmpty()) {
            return $this->successResponse('OK', $paginated);
        }

        // Lookup nama hanya untuk supplier+product di halaman ini
        $supplierIds = collect($paginated->items())->pluck('supplier_id')->unique()->values();
        $productIds  = collect($paginated->items())->pluck('product_id')->unique()->values();

        $suppliers = Supplier::whereIn('id', $supplierIds)->pluck('name', 'id');
        $products  = Product::whereIn('id', $productIds)->pluck('name', 'id');

        // Fetch qc_checks untuk trend — hanya supplier+product di halaman ini
        $recentChecks = DB::table('qc_checks')
            ->join('batches',            'batches.id',            '=', 'qc_checks.batch_id')
            ->join('receiving_sessions', 'receiving_sessions.id', '=', 'batches.receiving_session_id')
            ->whereIn('receiving_sessions.supplier_id', $supplierIds)
            ->whereIn('batches.product_id', $productIds)
            ->select([
                'receiving_sessions.supplier_id',
                'batches.product_id',
                'qc_checks.is_passed',
                'qc_checks.created_at',
            ])
            ->orderByDesc('qc_checks.created_at')
            ->get()
            ->groupBy(function ($row) {
                return $row->supplier_id . '_' . $row->product_id;
            })
            ->map(function ($checks) {
                return $checks->take(10);
            });

        $no = ($paginated->currentPage() - 1) * $perPage + 1;

        $paginated->through(function ($row) use ($suppliers, $products, $recentChecks, &$no) {
            $score = $row->total > 0 ? round($row->passed / $row->total * 100, 1) : null;
            $key   = $row->supplier_id . '_' . $row->product_id;

            return [
                'no'            => $no++,
                'supplier_id'   => $row->supplier_id,
                'supplier_name' => $suppliers->get($row->supplier_id),
                'product_id'    => $row->product_id,
                'product_name'  => $products->get($row->product_id),
                'score'         => $score,
                'session_count' => (int) $row->session_count,
                'trend'         => $this->calcTrend($recentChecks->get($key) ?? collect()),
                'status'        => $score !== null ? ($score >= 90 ? 'trusted' : 'watch') : null,
            ];
        });

        return $this->successResponse('OK', $paginated);
    }

    /**
     * @OA\Get(
     *     path="/overview/production-flow",
     *     tags={"Overview"},
     *     summary="Production flow — live state serah terima antar zona per gudang",
     *     description="Setiap node adalah satu zona, diurutkan by sequence. IN/OUT = qty_received dari CONFIRMED handovers. PROSES = qty_sent dari SENT (belum dikonfirmasi). STOCK = current_stock lokasi di zona. Progress = out/in * 100.",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="warehouse_id", in="query", required=true,
     *         description="ID gudang yang ingin dilihat production flow-nya",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="OK",
     *         @OA\JsonContent(
     *             allOf={@OA\Schema(ref="#/components/schemas/SuccessResponse")},
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="warehouse_id",   type="integer", example=1),
     *                 @OA\Property(property="warehouse_name", type="string",  example="Cikokol HQ"),
     *                 @OA\Property(property="nodes", type="array", @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="sequence",  type="integer", example=1),
     *                     @OA\Property(property="zone_id",   type="integer", example=1),
     *                     @OA\Property(property="zone_code", type="string",  example="RM"),
     *                     @OA\Property(property="zone_name", type="string",  example="Gudang RM"),
     *                     @OA\Property(property="in",        type="integer", example=84200),
     *                     @OA\Property(property="out",       type="integer", example=71800),
     *                     @OA\Property(property="proses",    type="integer", example=5600,  description="qty_sent dari SENT handovers (in transit)"),
     *                     @OA\Property(property="stock",     type="integer", example=142400,description="SUM current_stock lokasi di zona ini"),
     *                     @OA\Property(property="progress",  type="number",  example=86.0,  nullable=true, description="out/in*100, null jika in=0")
     *                 ))
     *             )
     *         )
     *     ),
     *     @OA\Response(response=404, description="Gudang tidak ditemukan", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=401, description="Unauthenticated",        @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function productionFlow(Request $request): JsonResponse
    {
        $warehouseId = (int) $request->input('warehouse_id');
        $warehouse   = Warehouse::findOrFail($warehouseId);

        // Semua zona warehouse, urut by sequence (tanpa filter is_active — flow tampilkan semua zona)
        $zones = DB::table('zones')
            ->where('warehouse_id', $warehouseId)
            ->orderBy('sequence')
            ->get(['id', 'code', 'name', 'sequence']);

        if ($zones->isEmpty()) {
            return $this->successResponse('OK', [
                'warehouse_id'   => $warehouseId,
                'warehouse_name' => $warehouse->name,
                'nodes'          => [],
            ]);
        }

        $zoneIds = $zones->pluck('id')->all();

        // IN zona RM: dari batches (receiving sessions APPROVED/PUTAWAY_DONE)
        $rmZone  = $zones->firstWhere('code', 'RM');
        $rmZoneId = $rmZone ? $rmZone->id : null;

        $rmIn = $rmZoneId
            ? (int) DB::table('batches')
                ->join('receiving_sessions', 'receiving_sessions.id', '=', 'batches.receiving_session_id')
                ->where('receiving_sessions.warehouse_id', $warehouseId)
                ->whereIn('receiving_sessions.status', ['APPROVED', 'PUTAWAY_DONE'])
                ->whereNotNull('batches.qty_received')
                ->sum('batches.qty_received')
            : 0;

        // IN zona non-RM: qty_received dari CONFIRMED handovers dimana to_zone_id = zona ini
        $inPerZone = DB::table('handover_headers as hh')
            ->join('handover_details as hd', 'hd.handover_header_id', '=', 'hh.id')
            ->where('hh.warehouse_id', $warehouseId)
            ->where('hh.status', 'CONFIRMED')
            ->whereIn('hh.to_zone_id', $zoneIds)
            ->select('hh.to_zone_id as zone_id', DB::raw('SUM(hd.qty_received) as total'))
            ->groupBy('hh.to_zone_id')
            ->pluck('total', 'zone_id');

        // OUT per zona: qty_received dari CONFIRMED handovers dimana from_zone_id = zona ini
        $outPerZone = DB::table('handover_headers as hh')
            ->join('handover_details as hd', 'hd.handover_header_id', '=', 'hh.id')
            ->where('hh.warehouse_id', $warehouseId)
            ->where('hh.status', 'CONFIRMED')
            ->whereIn('hh.from_zone_id', $zoneIds)
            ->select('hh.from_zone_id as zone_id', DB::raw('SUM(hd.qty_received) as total'))
            ->groupBy('hh.from_zone_id')
            ->pluck('total', 'zone_id');

        // PROSES per zona: qty_sent dari SENT handovers dimana from_zone_id = zona ini (in transit)
        $prosesPerZone = DB::table('handover_headers as hh')
            ->join('handover_details as hd', 'hd.handover_header_id', '=', 'hh.id')
            ->where('hh.warehouse_id', $warehouseId)
            ->where('hh.status', 'SENT')
            ->whereIn('hh.from_zone_id', $zoneIds)
            ->select('hh.from_zone_id as zone_id', DB::raw('SUM(hd.qty_sent) as total'))
            ->groupBy('hh.from_zone_id')
            ->pluck('total', 'zone_id');

        // STOCK per zona: SUM current_stock dari locations
        $stockPerZone = DB::table('locations')
            ->whereIn('zone_id', $zoneIds)
            ->select('zone_id', DB::raw('SUM(current_stock) as total'))
            ->groupBy('zone_id')
            ->pluck('total', 'zone_id');

        $nodes = $zones->map(function ($zone) use ($rmZoneId, $rmIn, $inPerZone, $outPerZone, $prosesPerZone, $stockPerZone) {
            $in  = $zone->id === $rmZoneId
                ? $rmIn
                : (int) ($inPerZone->get($zone->id, 0));
            $out = (int) ($outPerZone->get($zone->id, 0));

            return [
                'sequence'  => $zone->sequence,
                'zone_id'   => $zone->id,
                'zone_code' => $zone->code,
                'zone_name' => $zone->name,
                'in'        => $in,
                'out'       => $out,
                'proses'    => (int) ($prosesPerZone->get($zone->id, 0)),
                'stock'     => (int) ($stockPerZone->get($zone->id, 0)),
                'progress'  => $in > 0 ? round($out / $in * 100, 1) : null,
            ];
        })->values();

        return $this->successResponse('OK', [
            'warehouse_id'   => $warehouseId,
            'warehouse_name' => $warehouse->name,
            'nodes'          => $nodes,
        ]);
    }

    /**
     * Hitung trend dari last 10 qc_checks (sudah diurutkan desc created_at).
     * Recent = 5 terbaru, Previous = 5 sebelumnya.
     * Bandingkan pass rate keduanya, threshold ±2%.
     *
     * @param  \Illuminate\Support\Collection $checks
     * @return string|null  'up' | 'flat' | 'down' | null
     */
    private function calcTrend($checks): ?string
    {
        $total = $checks->count();

        if ($total < 2) {
            return null;
        }

        // n = jumlah item per sisi, max 5. Misal: 3 checks → 1 vs 1, 6-9 → 3 vs 3, 10+ → 5 vs 5
        $n = min(5, (int) floor($total / 2));

        $ordered      = $checks->values();
        $recentRate   = $ordered->take($n)->avg('is_passed');
        $previousRate = $ordered->skip($n)->take($n)->avg('is_passed');

        if ($previousRate === null) {
            return null;
        }

        $diff = (float) $recentRate - (float) $previousRate;

        if ($diff > 0.02) {
            return 'up';
        }

        if ($diff < -0.02) {
            return 'down';
        }

        return 'flat';
    }
}
