<?php

namespace App\Http\Controllers;

use App\Http\Requests\ConfirmHandoverRequest;
use App\Http\Requests\DisputeHandoverRequest;
use App\Http\Requests\StoreHandoverRequest;
use App\Services\HandoverService;
use Illuminate\Http\Request;

/**
 * @OA\Tag(name="Handover", description="Serah Terima Digital antar area produksi")
 */
class HandoverController extends Controller
{
    private HandoverService $service;

    public function __construct(HandoverService $service)
    {
        $this->service = $service;
    }

    /**
     * @OA\Get(
     *     path="/handovers",
     *     tags={"Handover"},
     *     summary="List handover berdasarkan tab (OUT / Request IN / IN)",
     *     description="Selalu mengembalikan counts ketiga tab. Gunakan `type` untuk filter tab aktif. Jika `type` tidak diisi, hanya counts yang dikembalikan tanpa items.",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="type", in="query", required=false,
     *         description="out = SENT+CONFIRMED+DISPUTED | request_in = SENT belum dikonfirmasi | in = CONFIRMED sudah dikonfirmasi",
     *         @OA\Schema(type="string", enum={"out","request_in","in"})
     *     ),
     *     @OA\Parameter(
     *         name="status", in="query", required=false,
     *         description="Filter tambahan per status spesifik, bisa dikombinasikan dengan type",
     *         @OA\Schema(type="string", enum={"SENT","CONFIRMED","DISPUTED"})
     *     ),
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer", default=15, minimum=1, maximum=100)),
     *     @OA\Response(
     *         response=200, description="OK",
     *         @OA\JsonContent(
     *             @OA\Property(property="code", type="integer", example=200),
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="OK"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="counts", type="object",
     *                     @OA\Property(property="out",        type="integer", example=3),
     *                     @OA\Property(property="request_in", type="integer", example=2),
     *                     @OA\Property(property="in",         type="integer", example=1)
     *                 ),
     *                 @OA\Property(property="items", type="array", @OA\Items(type="object"))
     *             )
     *         )
     *     ),
     *     @OA\Response(response=403, description="User belum assign ke warehouse", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function index(Request $request)
    {
        $request->validate([
            'type'     => 'nullable|in:out,request_in,in',
            'status'   => 'nullable|in:SENT,CONFIRMED,DISPUTED',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $warehouseId = $request->attributes->get('wms_warehouse_id');

        $data = $this->service->list($request->only(['type', 'status', 'per_page']), $warehouseId);

        return $this->successResponse('OK', $data);
    }

    /**
     * @OA\Get(
     *     path="/handovers/{id}",
     *     tags={"Handover"},
     *     summary="Detail handover beserta item dan data BS pengirim",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="OK", @OA\JsonContent(ref="#/components/schemas/SuccessResponse")),
     *     @OA\Response(response=404, description="Not found", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function show(int $id)
    {
        $data = $this->service->show($id);
        return $this->successResponse('OK', $data);
    }

    /**
     * @OA\Post(
     *     path="/handovers",
     *     tags={"Handover"},
     *     summary="Kirim mutasi stok (status langsung SENT)",
     *     description="Pengirim membuat dan langsung mengirim serah terima. FIFO divalidasi. BS dan foto bukti disertakan. Foto bisa lebih dari satu.",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 required={"warehouse_id","from_zone_id","to_zone_id","batch_id","qty_sent","photos"},
     *                 @OA\Property(property="warehouse_id",    type="integer", example=1),
     *                 @OA\Property(property="from_zone_id",    type="integer", example=2),
     *                 @OA\Property(property="to_zone_id",      type="integer", example=3),
     *                 @OA\Property(property="batch_id",        type="integer", example=5),
     *                 @OA\Property(property="qty_sent",        type="integer", example=200),
     *                 @OA\Property(property="notes",           type="string",  example="Harap cek kondisi kemasan."),
     *                 @OA\Property(property="qty_bolong",      type="integer", example=0),
     *                 @OA\Property(property="qty_retak_halus", type="integer", example=2),
     *                 @OA\Property(property="qty_retak_parah", type="integer", example=1),
     *                 @OA\Property(property="qty_abnormal",    type="integer", example=0),
     *                 @OA\Property(property="photos",          type="array", @OA\Items(type="string", format="binary"))
     *             )
     *         )
     *     ),
     *     @OA\Response(response=201, description="Handover dikirim", @OA\JsonContent(ref="#/components/schemas/SuccessResponse")),
     *     @OA\Response(response=422, description="Validasi gagal / FIFO violation", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function store(StoreHandoverRequest $request)
    {
        $user   = $request->attributes->get('jwt_user');
        $header = $this->service->create(
            $request->validated(),
            $request->file('photos'),
            $user
        );

        return $this->successResponse('Mutasi stok berhasil dikirim.', $header, 201);
    }

    /**
     * @OA\Put(
     *     path="/handovers/{id}/confirm",
     *     tags={"Handover"},
     *     summary="Konfirmasi penerimaan (SENT → CONFIRMED)",
     *     description="Penerima mengisi qty_received, verifikasi BS pengirim, dan foto konfirmasi. Foto bisa lebih dari satu.",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 required={"qty_received","photos"},
     *                 @OA\Property(property="qty_received",    type="integer", example=198),
     *                 @OA\Property(property="qty_bolong",      type="integer", example=0),
     *                 @OA\Property(property="qty_retak_halus", type="integer", example=2),
     *                 @OA\Property(property="qty_retak_parah", type="integer", example=1),
     *                 @OA\Property(property="qty_abnormal",    type="integer", example=0),
     *                 @OA\Property(property="receiver_notes",  type="string",  example="Kondisi barang baik."),
     *                 @OA\Property(property="photos",          type="array", @OA\Items(type="string", format="binary"))
     *             )
     *         )
     *     ),
     *     @OA\Response(response=200, description="Handover dikonfirmasi", @OA\JsonContent(ref="#/components/schemas/SuccessResponse")),
     *     @OA\Response(response=422, description="Status bukan SENT", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function confirm(ConfirmHandoverRequest $request, int $id)
    {
        $user   = $request->attributes->get('jwt_user');
        $header = $this->service->confirm(
            $request->validated(),
            $request->file('photos'),
            $id,
            $user
        );

        return $this->successResponse('Handover berhasil dikonfirmasi.', $header);
    }

    /**
     * @OA\Put(
     *     path="/handovers/{id}/dispute",
     *     tags={"Handover"},
     *     summary="Tolak handover (SENT → DISPUTED)",
     *     description="Penerima menolak handover dengan alasan. Status menjadi DISPUTED.",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"notes"},
     *             @OA\Property(property="notes", type="string", example="Qty tidak sesuai, hanya diterima 180 bukan 200.")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Handover ditolak", @OA\JsonContent(ref="#/components/schemas/SuccessResponse")),
     *     @OA\Response(response=422, description="Status bukan SENT", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function dispute(DisputeHandoverRequest $request, int $id)
    {
        $user   = $request->attributes->get('jwt_user');
        $header = $this->service->dispute($request->validated(), $id, $user);

        return $this->successResponse('Handover berhasil ditolak.', $header);
    }
}
