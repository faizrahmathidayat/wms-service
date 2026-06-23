<?php

namespace App\Http\Controllers;

use App\Actions\StoreSortRecordAction;
use App\Http\Requests\StoreSortRecordRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SortRecordController extends Controller
{
    /**
     * @OA\Get(
     *     path="/sort-records/pending",
     *     tags={"BS Sorting"},
     *     summary="Aggregasi BS belum di-sort per produk untuk dashboard PIC",
     *     description="Menampilkan total BS yang terkumpul di pallet harian dan belum di-sort, dikelompokkan per produk.\n\nFilter: `warehouse_id` (wajib) + `sort_date` (opsional, default: hari ini).",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="warehouse_id", in="query", required=true,  @OA\Schema(type="integer", example=1)),
     *     @OA\Parameter(name="sort_date",    in="query", required=false, @OA\Schema(type="string", format="date", example="2026-06-09")),
     *     @OA\Response(
     *         response=200,
     *         description="OK",
     *         @OA\JsonContent(
     *             allOf={@OA\Schema(ref="#/components/schemas/SuccessResponse")},
     *             @OA\Property(property="data", type="array", @OA\Items(
     *                 type="object",
     *                 @OA\Property(property="product_id",       type="integer", example=3),
     *                 @OA\Property(property="product_name",     type="string",  example="Telur Omega KG"),
     *                 @OA\Property(property="total_bolong",     type="integer", example=10),
     *                 @OA\Property(property="total_retak_halus",type="integer", example=5),
     *                 @OA\Property(property="total_retak_parah",type="integer", example=0),
     *                 @OA\Property(property="total_abnormal",   type="integer", example=9),
     *                 @OA\Property(property="total_bs",         type="integer", example=24)
     *             ))
     *         )
     *     ),
     *     @OA\Response(response=422, description="warehouse_id wajib diisi", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=401, description="Unauthenticated",          @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function pending(Request $request)
    {
        $request->validate([
            'warehouse_id' => 'required|integer|exists:warehouses,id',
            'sort_date'    => 'nullable|date|before_or_equal:today',
        ]);

        $warehouseId = $request->input('warehouse_id');
        $sortDate    = $request->input('sort_date', now()->toDateString());

        $data = DB::table('inventory_bs AS ib')
            ->join('batches AS b',  'b.id',  '=', 'ib.batch_id')
            ->join('products AS p', 'p.id',  '=', 'b.product_id')
            ->select([
                'b.product_id',
                'p.name AS product_name',
                DB::raw('SUM(ib.qty_bolong)                                                           AS total_bolong'),
                DB::raw('SUM(ib.qty_retak_halus)                                                      AS total_retak_halus'),
                DB::raw('SUM(ib.qty_retak_parah)                                                      AS total_retak_parah'),
                DB::raw('SUM(ib.qty_abnormal)                                                         AS total_abnormal'),
                DB::raw('SUM(ib.qty_bolong + ib.qty_retak_halus + ib.qty_retak_parah + ib.qty_abnormal) AS total_bs'),
            ])
            ->where('ib.warehouse_id', $warehouseId)
            ->where('ib.date_collected', '<=', $sortDate)
            ->whereNull('ib.sort_record_id')
            ->groupBy('b.product_id', 'p.name')
            ->orderBy('p.name')
            ->get();

        return $this->successResponse('OK', $data);
    }

    /**
     * @OA\Post(
     *     path="/sort-records",
     *     tags={"BS Sorting"},
     *     summary="Input hasil sort BS H+1",
     *     description="Menyimpan hasil sortir BS untuk 1 atau lebih produk dalam 1 gudang.\n\nEksekusi 6-step transaction: insert sort_record → tandai inventory_bs → hitung waste per zona → insert waste_records → deduct batches.qty_available → log qty_mutasi_fg.\n\nSetelah transaction sukses, job `SendBsWasteToAccurateJob` di-dispatch ke queue.",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"warehouse_id","sort_date","items"},
     *             @OA\Property(property="warehouse_id", type="integer", example=1),
     *             @OA\Property(property="sort_date",    type="string",  format="date", example="2026-06-09"),
     *             @OA\Property(property="items", type="array", @OA\Items(
     *                 type="object",
     *                 required={"product_id","qty_retak_halus","qty_retak_parah","qty_bolong","qty_abnormal","qty_mutasi_fg","qty_mutasi_toko","qty_musnah"},
     *                 @OA\Property(property="product_id",      type="integer", example=3),
     *                 @OA\Property(property="qty_retak_halus", type="integer", example=5),
     *                 @OA\Property(property="qty_retak_parah", type="integer", example=0),
     *                 @OA\Property(property="qty_bolong",      type="integer", example=10),
     *                 @OA\Property(property="qty_abnormal",    type="integer", example=9),
     *                 @OA\Property(property="qty_mutasi_fg",   type="integer", example=0),
     *                 @OA\Property(property="qty_mutasi_toko", type="integer", example=15),
     *                 @OA\Property(property="qty_musnah",      type="integer", example=9)
     *             ))
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Sort record berhasil disimpan",
     *         @OA\JsonContent(
     *             allOf={@OA\Schema(ref="#/components/schemas/SuccessResponse")},
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="sort_record_ids",       type="array", @OA\Items(type="integer"), example={55,56}),
     *                 @OA\Property(property="waste_records_created", type="integer", example=4),
     *                 @OA\Property(property="batches_deducted",      type="integer", example=3)
     *             )
     *         )
     *     ),
     *     @OA\Response(response=422, description="Validasi gagal / tidak ada BS untuk produk tersebut", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function store(StoreSortRecordRequest $request)
    {
        $user                = $request->attributes->get('jwt_user');
        $accurateWarehouseId = config('services.accurate.warehouse_id');

        $action = new StoreSortRecordAction();
        $result = $action->execute($request->validated(), $user, $accurateWarehouseId);

        return $this->successResponse('Sort record berhasil disimpan.', $result, 201);
    }
}
