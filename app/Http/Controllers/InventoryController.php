<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    // -------------------------------------------------------------------------
    // HEATMAP
    // -------------------------------------------------------------------------

    /**
     * @OA\Get(
     *     path="/inventory/heatmap",
     *     tags={"Inventory"},
     *     summary="Egg Batch Age Heat Map",
     *     description="Tiap cell = 1 batch. Posisi X = current_age (hari). Baris Y = produk. Intensitas warna = qty_available relatif terhadap max_qty produk tersebut.\n\nFilter zona via `zone_code` (RM, MESIN, FG, PACKING) atau kosong untuk semua.",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="warehouse_id", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="zone_code",    in="query", required=false, description="Filter zona: RM | MESIN | FG | PACKING", @OA\Schema(type="string")),
     *     @OA\Response(
     *         response=200,
     *         description="OK",
     *         @OA\JsonContent(
     *             allOf={@OA\Schema(ref="#/components/schemas/SuccessResponse")},
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="stats", type="object",
     *                     @OA\Property(property="total_qty",    type="integer", example=99800),
     *                     @OA\Property(property="akurasi_pct", type="number",  example=99.2, description="qty_available / qty_received × 100"),
     *                     @OA\Property(property="updated_at",  type="string",  example="08:45")
     *                 ),
     *                 @OA\Property(property="critical_alerts", type="array", @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="batch_id",      type="integer", example=5),
     *                     @OA\Property(property="batch_code",    type="string",  example="NEG-0517-A"),
     *                     @OA\Property(property="product_name",  type="string",  example="Telur Negeri Kuning (Btr)"),
     *                     @OA\Property(property="qty_available", type="integer", example=4200),
     *                     @OA\Property(property="location_code", type="string",  example="RM-A-05", nullable=true)
     *                 )),
     *                 @OA\Property(property="zones", type="array", description="Daftar zona tersedia untuk tab filter", @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="code", type="string", example="RM"),
     *                     @OA\Property(property="name", type="string", example="Gudang RM")
     *                 )),
     *                 @OA\Property(property="heatmap", type="array", @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="product_id",    type="integer", example=3),
     *                     @OA\Property(property="product_name",  type="string",  example="Telur Negeri Kuning (Btr)"),
     *                     @OA\Property(property="product_color", type="string",  example="#D4A017", nullable=true),
     *                     @OA\Property(property="max_qty",       type="integer", example=12600, description="Qty tertinggi di antara batch produk ini — untuk skala intensitas"),
     *                     @OA\Property(property="batches", type="array", @OA\Items(
     *                         type="object",
     *                         @OA\Property(property="batch_id",      type="integer", example=5),
     *                         @OA\Property(property="batch_code",    type="string",  example="NEG-0513-A"),
     *                         @OA\Property(property="current_age",   type="integer", example=19),
     *                         @OA\Property(property="qty_available", type="integer", example=12600),
     *                         @OA\Property(property="zona_status",   type="string",  example="HIJAU"),
     *                         @OA\Property(property="location_code", type="string",  example="RM-A-02", nullable=true),
     *                         @OA\Property(property="location_id",   type="integer", example=2, nullable=true)
     *                     ))
     *                 ))
     *             )
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function heatmap(Request $request): JsonResponse
    {
        $request->validate([
            'warehouse_id' => 'nullable|integer|exists:warehouses,id',
            'zone_code'    => 'nullable|string|max:20',
        ]);

        $warehouseId = $request->input('warehouse_id') ? (int) $request->input('warehouse_id') : null;
        $zoneCode    = $request->input('zone_code');

        // Fetch semua batch aktif beserta product + location info
        $query = DB::table('batches as b')
            ->join('products as p',      'p.id', '=', 'b.product_id')
            ->leftJoin('locations as l', 'l.id', '=', 'b.location_id')
            ->leftJoin('zones as z',     'z.id', '=', 'l.zone_id')
            ->whereIn('b.status', ['AVAILABLE', 'IN_PROCESS'])
            ->where('b.qty_available', '>', 0)
            ->where('p.product_type', 'RAW_MATERIAL')
            ->select([
                'b.id as batch_id',
                'b.code as batch_code',
                'b.product_id',
                'p.name as product_name',
                'p.color as product_color',
                'b.current_age',
                'b.qty_available',
                'b.qty_received',
                'b.zona_status',
                'b.location_id',
                'l.code as location_code',
                'b.updated_at',
                'z.code as zone_code',
            ]);

        if ($warehouseId) {
            $query->where('z.warehouse_id', $warehouseId);
        }

        if ($zoneCode) {
            $query->where('z.code', strtoupper($zoneCode));
        }

        $batches = $query->orderBy('p.name')->orderBy('b.current_age', 'desc')->get();

        // Stats
        $totalQty      = $batches->sum('qty_available');
        $totalReceived = $batches->sum('qty_received');
        $akurasiPct    = $totalReceived > 0
            ? round($batches->sum('qty_available') / $totalReceived * 100, 1)
            : null;
        $latestUpdate  = $batches->max('updated_at');

        // Critical alerts — zona MERAH, urut by qty desc
        $criticalAlerts = $batches
            ->where('zona_status', 'MERAH')
            ->sortByDesc('qty_available')
            ->values()
            ->map(function ($b) {
                return [
                    'batch_id'      => $b->batch_id,
                    'batch_code'    => $b->batch_code,
                    'product_name'  => $b->product_name,
                    'qty_available' => (int) $b->qty_available,
                    'location_code' => $b->location_code,
                ];
            })->values();

        // Zona tersedia (untuk tab filter di frontend)
        $zonesQuery = DB::table('zones')->where('is_active', 1)->orderBy('sequence');
        if ($warehouseId) {
            $zonesQuery->where('warehouse_id', $warehouseId);
        }
        $zones = $zonesQuery->get(['code', 'name']);

        // Heatmap — group by product
        $heatmap = $batches
            ->groupBy('product_id')
            ->map(function ($productBatches) {
                $first  = $productBatches->first();
                $maxQty = $productBatches->max('qty_available');

                $cells = $productBatches->map(function ($b) {
                    return [
                        'batch_id'      => $b->batch_id,
                        'batch_code'    => $b->batch_code,
                        'current_age'   => (int) $b->current_age,
                        'qty_available' => (int) $b->qty_available,
                        'zona_status'   => $b->zona_status,
                        'location_code' => $b->location_code,
                        'location_id'   => $b->location_id,
                    ];
                })->values();

                return [
                    'product_id'    => $first->product_id,
                    'product_name'  => $first->product_name,
                    'product_color' => $first->product_color,
                    'max_qty'       => (int) $maxQty,
                    'batches'       => $cells,
                ];
            })
            ->values();

        return $this->successResponse('OK', [
            'stats' => [
                'total_qty'    => (int) $totalQty,
                'akurasi_pct'  => $akurasiPct,
                'updated_at'   => $latestUpdate
                    ? \Carbon\Carbon::parse($latestUpdate)->format('H:i')
                    : null,
            ],
            'critical_alerts' => $criticalAlerts,
            'zones'           => $zones,
            'heatmap'         => $heatmap,
        ]);
    }

    // -------------------------------------------------------------------------
    // SEMUA BATCH
    // -------------------------------------------------------------------------

    /**
     * @OA\Get(
     *     path="/inventory/batches",
     *     tags={"Inventory"},
     *     summary="List semua batch aktif (Semua Batch tab)",
     *     description="Menampilkan batch dengan status AVAILABLE/IN_PROCESS. Kolom USIA = current_age / notify_threshold_age. Warna USIA = zona_status (HIJAU/KUNING/MERAH).",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="warehouse_id",  in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="product_id",    in="query", required=false, description="Filter produk (NAMA BARANG dropdown)", @OA\Schema(type="integer")),
     *     @OA\Parameter(name="zona_status",   in="query", required=false, description="HIJAU | KUNING | MERAH", @OA\Schema(type="string", enum={"HIJAU","KUNING","MERAH"})),
     *     @OA\Parameter(name="arrived_at",    in="query", required=false, description="Filter TGL TIBA (YYYY-MM-DD)", @OA\Schema(type="string", format="date")),
     *     @OA\Parameter(name="location_id",   in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="search",        in="query", required=false, description="Batch code atau nama supplier", @OA\Schema(type="string")),
     *     @OA\Parameter(name="page",          in="query", required=false, @OA\Schema(type="integer", default=1)),
     *     @OA\Parameter(name="per_page",      in="query", required=false, @OA\Schema(type="integer", default=10)),
     *     @OA\Response(
     *         response=200,
     *         description="OK",
     *         @OA\JsonContent(
     *             allOf={@OA\Schema(ref="#/components/schemas/SuccessResponse")},
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="data", type="array", @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="id",                    type="integer", example=5),
     *                     @OA\Property(property="batch_code",            type="string",  example="NEG-0510-A"),
     *                     @OA\Property(property="product_id",            type="integer", example=3),
     *                     @OA\Property(property="product_name",          type="string",  example="Telur Negeri Kuning (Btr)"),
     *                     @OA\Property(property="product_color",         type="string",  example="#D4A017", nullable=true),
     *                     @OA\Property(property="arrived_at",            type="string",  example="05-10"),
     *                     @OA\Property(property="current_age",           type="integer", example=22),
     *                     @OA\Property(property="notify_threshold_age",  type="integer", example=9, nullable=true),
     *                     @OA\Property(property="zona_status",           type="string",  example="HIJAU"),
     *                     @OA\Property(property="qty_available",         type="integer", example=8400),
     *                     @OA\Property(property="location_code",         type="string",  example="RM-A-01", nullable=true),
     *                     @OA\Property(property="location_id",           type="integer", example=1, nullable=true)
     *                 ))
     *             )
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function batches(Request $request): JsonResponse
    {
        $request->validate([
            'warehouse_id' => 'nullable|integer|exists:warehouses,id',
            'product_id'   => 'nullable|integer|exists:products,id',
            'zona_status'  => 'nullable|string|in:HIJAU,KUNING,MERAH',
            'arrived_at'   => 'nullable|date',
            'location_id'  => 'nullable|integer|exists:locations,id',
            'search'       => 'nullable|string|max:100',
            'per_page'     => 'nullable|integer|min:1|max:100',
        ]);

        $perPage = (int) $request->input('per_page', 10);

        $query = DB::table('batches as b')
            ->join('products as p',  'p.id', '=', 'b.product_id')
            ->leftJoin('locations as l', 'l.id', '=', 'b.location_id')
            ->leftJoin('zones as z',     'z.id', '=', 'l.zone_id')
            ->leftJoin('receiving_sessions as rs', 'rs.id', '=', 'b.receiving_session_id')
            ->leftJoin('suppliers as s', 's.id', '=', 'rs.supplier_id')
            ->whereIn('b.status', ['AVAILABLE', 'IN_PROCESS'])
            ->select([
                'b.id',
                'b.code as batch_code',
                'b.product_id',
                'p.name as product_name',
                'p.color as product_color',
                'b.arrived_at',
                'b.current_age',
                'p.notify_threshold_age',
                'b.zona_status',
                'b.qty_available',
                'b.location_id',
                'l.code as location_code',
            ]);

        if ($request->filled('warehouse_id')) {
            $query->where('z.warehouse_id', (int) $request->input('warehouse_id'));
        }

        if ($request->filled('product_id')) {
            $query->where('b.product_id', (int) $request->input('product_id'));
        }

        if ($request->filled('zona_status')) {
            $query->where('b.zona_status', $request->input('zona_status'));
        }

        if ($request->filled('arrived_at')) {
            $query->whereDate('b.arrived_at', $request->input('arrived_at'));
        }

        if ($request->filled('location_id')) {
            $query->where('b.location_id', (int) $request->input('location_id'));
        }

        if ($request->filled('search')) {
            $keyword = '%' . $request->input('search') . '%';
            $query->where(function ($q) use ($keyword) {
                $q->where('b.code', 'like', $keyword)
                  ->orWhere('s.name', 'like', $keyword);
            });
        }

        $paginated = $query
            ->orderBy('b.arrived_at')
            ->orderBy('b.id')
            ->simplePaginate($perPage);

        $paginated->through(function ($row) {
            return [
                'id'                   => $row->id,
                'batch_code'           => $row->batch_code,
                'product_id'           => $row->product_id,
                'product_name'         => $row->product_name,
                'product_color'        => $row->product_color,
                'arrived_at'           => $row->arrived_at
                    ? \Carbon\Carbon::parse($row->arrived_at)->format('m-d')
                    : null,
                'current_age'          => (int) $row->current_age,
                'notify_threshold_age' => $row->notify_threshold_age !== null
                    ? (int) $row->notify_threshold_age
                    : null,
                'zona_status'          => $row->zona_status,
                'qty_available'        => (int) $row->qty_available,
                'location_id'          => $row->location_id,
                'location_code'        => $row->location_code,
            ];
        });

        return $this->successResponse('OK', $paginated);
    }

    // -------------------------------------------------------------------------
    // FILTER OPTIONS
    // -------------------------------------------------------------------------

    /**
     * @OA\Get(
     *     path="/inventory/filter-options",
     *     tags={"Inventory"},
     *     summary="Dropdown options untuk filter inventory (produk + lokasi)",
     *     description="Mengembalikan daftar produk RAW_MATERIAL aktif dan lokasi yang tersedia untuk dropdown filter.",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="warehouse_id", in="query", required=false, description="Filter lokasi per gudang", @OA\Schema(type="integer")),
     *     @OA\Response(
     *         response=200,
     *         description="OK",
     *         @OA\JsonContent(
     *             allOf={@OA\Schema(ref="#/components/schemas/SuccessResponse")},
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="products", type="array", @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="id",    type="integer", example=3),
     *                     @OA\Property(property="name",  type="string",  example="Telur Negeri Kuning (Btr)"),
     *                     @OA\Property(property="color", type="string",  example="#D4A017", nullable=true)
     *                 )),
     *                 @OA\Property(property="locations", type="array", @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="id",   type="integer", example=1),
     *                     @OA\Property(property="code", type="string",  example="RM-A-01")
     *                 ))
     *             )
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function filterOptions(Request $request): JsonResponse
    {
        $request->validate([
            'warehouse_id' => 'nullable|integer|exists:warehouses,id',
        ]);

        $products = Product::where('is_active', 1)
            ->where('product_type', 'RAW_MATERIAL')
            ->orderBy('name')
            ->get(['id', 'name', 'color']);

        $locationQuery = DB::table('locations as l')
            ->join('zones as z', 'z.id', '=', 'l.zone_id')
            ->where('l.is_active', 1)
            ->orderBy('l.code')
            ->select('l.id', 'l.code');

        if ($request->filled('warehouse_id')) {
            $locationQuery->where('z.warehouse_id', (int) $request->input('warehouse_id'));
        }

        $locations = $locationQuery->get();

        return $this->successResponse('OK', [
            'products'  => $products,
            'locations' => $locations,
        ]);
    }

    // -------------------------------------------------------------------------
    // HISTORY TRANSFER BS
    // -------------------------------------------------------------------------

    /**
     * Tujuan per jenis BS — business rule tetap:
     *   retak_halus + abnormal → Mutasi GOMO  (masih bisa dijual/diproses)
     *   retak_parah + bolong   → Pemusnahan   (terlalu rusak)
     */
    private static $bsTujuan = [
        'retak_halus' => 'Mutasi GOMO',
        'abnormal'    => 'Mutasi GOMO',
        'retak_parah' => 'Pemusnahan',
        'bolong'      => 'Pemusnahan',
    ];

    /** Label tampilan per jenis. */
    private static $bsLabel = [
        'retak_halus' => 'Retak Halus',
        'abnormal'    => 'Abnormal',
        'retak_parah' => 'Retak Parah',
        'bolong'      => 'Bolong',
    ];

    /**
     * @OA\Get(
     *     path="/inventory/bs-history",
     *     tags={"Inventory"},
     *     summary="History transfer BS — riwayat per jenis BS per batch",
     *     description="Setiap baris = 1 jenis BS dari 1 batch. Source: inventory_bs di-unpivot per jenis (qty > 0).\n\nBusiness rule TUJUAN:\n- Retak Halus / Abnormal → Mutasi GOMO\n- Retak Parah / Bolong → Pemusnahan\n\nSTATUS: sort_record_id NULL = Menunggu, terisi = Terkonfirmasi.",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="warehouse_id", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="product_id",   in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="jenis_bs",     in="query", required=false, description="bolong | retak_halus | retak_parah | abnormal", @OA\Schema(type="string")),
     *     @OA\Parameter(name="tujuan",       in="query", required=false, description="Mutasi GOMO | Pemusnahan", @OA\Schema(type="string")),
     *     @OA\Parameter(name="status",       in="query", required=false, description="Menunggu | Terkonfirmasi", @OA\Schema(type="string", enum={"Menunggu","Terkonfirmasi"})),
     *     @OA\Parameter(name="date_from",    in="query", required=false, @OA\Schema(type="string", format="date")),
     *     @OA\Parameter(name="date_to",      in="query", required=false, @OA\Schema(type="string", format="date")),
     *     @OA\Parameter(name="page",         in="query", required=false, @OA\Schema(type="integer", default=1)),
     *     @OA\Parameter(name="per_page",     in="query", required=false, @OA\Schema(type="integer", default=10)),
     *     @OA\Response(
     *         response=200,
     *         description="OK",
     *         @OA\JsonContent(
     *             allOf={@OA\Schema(ref="#/components/schemas/SuccessResponse")},
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="total",        type="integer", example=12),
     *                 @OA\Property(property="per_page",     type="integer", example=10),
     *                 @OA\Property(property="current_page", type="integer", example=1),
     *                 @OA\Property(property="last_page",    type="integer", example=2),
     *                 @OA\Property(property="data", type="array", @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="inventory_bs_id",  type="integer", example=5),
     *                     @OA\Property(property="tanggal",          type="string",  example="05-17"),
     *                     @OA\Property(property="batch_id",         type="integer", example=3),
     *                     @OA\Property(property="batch_code",       type="string",  example="NEG-0510-A"),
     *                     @OA\Property(property="product_id",       type="integer", example=3),
     *                     @OA\Property(property="product_name",     type="string",  example="Telur Negeri Kuning (Btr)"),
     *                     @OA\Property(property="product_color",    type="string",  example="#D4A017", nullable=true),
     *                     @OA\Property(property="jenis_bs",         type="string",  example="retak_halus"),
     *                     @OA\Property(property="jenis_bs_label",   type="string",  example="Retak Halus"),
     *                     @OA\Property(property="qty",              type="integer", example=480),
     *                     @OA\Property(property="tujuan",           type="string",  example="Mutasi GOMO"),
     *                     @OA\Property(property="pic",              type="string",  example="Budi Santoso", nullable=true),
     *                     @OA\Property(property="status",           type="string",  example="Terkonfirmasi")
     *                 ))
     *             )
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function bsHistory(Request $request): JsonResponse
    {
        $request->validate([
            'warehouse_id' => 'nullable|integer|exists:warehouses,id',
            'product_id'   => 'nullable|integer|exists:products,id',
            'jenis_bs'     => 'nullable|string|in:bolong,retak_halus,retak_parah,abnormal',
            'tujuan'       => 'nullable|string|in:Mutasi GOMO,Pemusnahan',
            'status'       => 'nullable|string|in:Menunggu,Terkonfirmasi',
            'date_from'    => 'nullable|date',
            'date_to'      => 'nullable|date|after_or_equal:date_from',
            'per_page'     => 'nullable|integer|min:1|max:100',
        ]);

        $perPage     = (int) $request->input('per_page', 10);
        $page        = (int) $request->input('page', 1);
        $filterJenis = $request->input('jenis_bs');
        $filterTujuan = $request->input('tujuan');
        $filterStatus = $request->input('status');

        // Tentukan jenis yang perlu di-fetch berdasarkan filter tujuan.
        // tujuan adalah business rule berdasarkan jenis — derive filter list.
        $activeJenis = array_keys(self::$bsTujuan); // semua 4 jenis by default

        if ($filterJenis) {
            $activeJenis = [$filterJenis];
        } elseif ($filterTujuan) {
            $activeJenis = array_keys(array_filter(
                self::$bsTujuan,
                function ($t) use ($filterTujuan) { return $t === $filterTujuan; }
            ));
        }

        // Query base: inventory_bs join batch, product, sort_record, user
        $baseQuery = DB::table('inventory_bs as ib')
            ->join('batches as b',   'b.id', '=', 'ib.batch_id')
            ->join('products as p',  'p.id', '=', 'b.product_id')
            ->leftJoin('sort_records as sr', 'sr.id', '=', 'ib.sort_record_id')
            ->leftJoin('users as u',         'u.id', '=', 'sr.sorted_by');

        if ($request->filled('warehouse_id')) {
            $baseQuery->where('ib.warehouse_id', (int) $request->input('warehouse_id'));
        }

        if ($request->filled('product_id')) {
            $baseQuery->where('b.product_id', (int) $request->input('product_id'));
        }

        if ($request->filled('date_from')) {
            $baseQuery->whereDate('ib.date_collected', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $baseQuery->whereDate('ib.date_collected', '<=', $request->input('date_to'));
        }

        if ($filterStatus === 'Menunggu') {
            $baseQuery->whereNull('ib.sort_record_id');
        } elseif ($filterStatus === 'Terkonfirmasi') {
            $baseQuery->whereNotNull('ib.sort_record_id');
        }

        // UNION ALL — satu sub-query per jenis yang aktif
        $qtyColumns = [
            'bolong'      => 'ib.qty_bolong',
            'retak_halus' => 'ib.qty_retak_halus',
            'retak_parah' => 'ib.qty_retak_parah',
            'abnormal'    => 'ib.qty_abnormal',
        ];

        $unions = [];
        foreach ($activeJenis as $jenis) {
            $qtyCol = $qtyColumns[$jenis];
            $unions[] = (clone $baseQuery)
                ->where($qtyCol, '>', 0)
                ->select([
                    'ib.id as inventory_bs_id',
                    'ib.date_collected',
                    'b.id as batch_id',
                    'b.code as batch_code',
                    'b.product_id',
                    'p.name as product_name',
                    'p.color as product_color',
                    DB::raw("'{$jenis}' as jenis_bs"),
                    DB::raw("{$qtyCol} as qty"),
                    'ib.sort_record_id',
                    'u.name as pic',
                ]);
        }

        if (empty($unions)) {
            return $this->successResponse('OK', [
                'data'         => [],
                'total'        => 0,
                'per_page'     => $perPage,
                'current_page' => $page,
                'last_page'    => 1,
            ]);
        }

        // Gabungkan dengan UNION ALL, bungkus jadi subquery untuk paginate
        $firstQuery = array_shift($unions);
        foreach ($unions as $u) {
            $firstQuery->unionAll($u);
        }

        $subSql    = $firstQuery->toSql();
        $bindings  = $firstQuery->getBindings();

        $total = DB::selectOne(
            "SELECT COUNT(*) as cnt FROM ({$subSql}) as bs_union",
            $bindings
        )->cnt;

        $offset = ($page - 1) * $perPage;

        $rows = DB::select(
            "SELECT * FROM ({$subSql}) as bs_union ORDER BY date_collected DESC, batch_code ASC, jenis_bs ASC LIMIT ? OFFSET ?",
            array_merge($bindings, [$perPage, $offset])
        );

        $data = array_map(function ($row) {
            $jenis  = $row->jenis_bs;
            $status = $row->sort_record_id ? 'Terkonfirmasi' : 'Menunggu';
            return [
                'inventory_bs_id' => $row->inventory_bs_id,
                'tanggal'         => \Carbon\Carbon::parse($row->date_collected)->format('m-d'),
                'batch_id'        => $row->batch_id,
                'batch_code'      => $row->batch_code,
                'product_id'      => $row->product_id,
                'product_name'    => $row->product_name,
                'product_color'   => $row->product_color,
                'jenis_bs'        => $jenis,
                'jenis_bs_label'  => self::$bsLabel[$jenis],
                'qty'             => (int) $row->qty,
                'tujuan'          => self::$bsTujuan[$jenis],
                'pic'             => $row->pic,
                'status'          => $status,
            ];
        }, $rows);

        return $this->successResponse('OK', [
            'data'         => $data,
            'total'        => (int) $total,
            'per_page'     => $perPage,
            'current_page' => $page,
            'last_page'    => (int) ceil($total / $perPage) ?: 1,
        ]);
    }
}
