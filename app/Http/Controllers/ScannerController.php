<?php

namespace App\Http\Controllers;

use App\Http\Requests\ScannerConfirmRequest;
use App\Models\Batch;
use App\Models\ReceivingSession;
use App\Services\InboundQcService;
use App\Services\ScannerResolveService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ScannerController extends Controller
{
    private ScannerResolveService $resolver;
    private InboundQcService $inboundService;

    public function __construct(ScannerResolveService $resolver, InboundQcService $inboundService)
    {
        $this->resolver       = $resolver;
        $this->inboundService = $inboundService;
    }

    /**
     * @OA\Post(
     *     path="/scanner/resolve",
     *     tags={"Scanner"},
     *     summary="Resolve barcode — lookup batch, lokasi, atau produk",
     *     description="Universal barcode lookup. Dicek berurutan: batch → location → product.\nBatch selalu fresh dari DB. Location & product di-cache Redis TTL 5 menit.\nResponse ≤2 detik.",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"barcode"},
     *             @OA\Property(property="barcode", type="string", maxLength=100, example="GMI-BTH-000042")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Barcode ditemukan",
     *         @OA\JsonContent(
     *             allOf={@OA\Schema(ref="#/components/schemas/SuccessResponse")},
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="type", type="string", enum={"location","batch","product"}, example="batch"),
     *                 @OA\Property(property="data", type="object",
     *                     @OA\Property(property="id",                   type="integer", example=42),
     *                     @OA\Property(property="code",                 type="string",  example="GMI-BTH-000042"),
     *                     @OA\Property(property="qty_physical",         type="integer", example=500, description="qty_received - qty_rejected"),
     *                     @OA\Property(property="qty_available",        type="integer", example=200, description="Stok belum di-reserve WO"),
     *                     @OA\Property(property="effective_remaining",  type="integer", example=400, description="Stok yang bisa dikirim sekarang (qty_physical - already SENT/CONFIRMED)")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(response=404, description="Barcode tidak ditemukan", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validasi gagal",          @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=401, description="Unauthenticated",         @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function resolve(Request $request): JsonResponse
    {
        $request->validate(['barcode' => 'required|string|max:100']);

        $result = $this->resolver->resolve($request->input('barcode'));

        if ($result === null) {
            return $this->errorResponse('Barcode tidak ditemukan.', 404);
        }

        return $this->successResponse('OK', $result);
    }

    /**
     * @OA\Post(
     *     path="/scanner/confirm",
     *     tags={"Scanner"},
     *     summary="Konfirmasi putaway via scanner",
     *     description="Scan-to-action untuk putaway. Batch harus berasal dari proses inbound (memiliki receiving_session_id).\nMendelegasikan ke logika putaway yang sudah ada di InboundQcService.",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"batch_id","location_id"},
     *             @OA\Property(property="batch_id",    type="integer", example=42),
     *             @OA\Property(property="location_id", type="integer", example=1)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Putaway berhasil",
     *         @OA\JsonContent(
     *             allOf={@OA\Schema(ref="#/components/schemas/SuccessResponse")},
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="batch_id",       type="integer", example=42),
     *                 @OA\Property(property="location",       type="object",
     *                     @OA\Property(property="id",        type="integer", example=1),
     *                     @OA\Property(property="code",      type="string",  example="RM-P001"),
     *                     @OA\Property(property="zone_name", type="string",  example="Gudang RM")
     *                 ),
     *                 @OA\Property(property="session_status", type="string", example="PUTAWAY_DONE")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=404, description="Batch tidak ditemukan",                        @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validasi gagal / status tidak memenuhi syarat", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=401, description="Unauthenticated",                               @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function confirm(ScannerConfirmRequest $request): JsonResponse
    {
        $user    = $request->attributes->get('jwt_user');
        $batchId = (int) $request->input('batch_id');
        $locId   = (int) $request->input('location_id');

        $batch = Batch::findOrFail($batchId);

        if (!$batch->receiving_session_id) {
            return $this->errorResponse('Batch tidak berasal dari proses inbound.', 422);
        }

        $session = ReceivingSession::findOrFail($batch->receiving_session_id);

        $result = $this->inboundService->putaway(
            $session,
            ['batches' => [['batch_id' => $batchId, 'location_id' => $locId]]],
            $user
        );

        $updatedBatch = $result->batches->firstWhere('id', $batchId);

        $locationData = null;
        if ($updatedBatch && $updatedBatch->location) {
            $locationData = [
                'id'        => $updatedBatch->location->id,
                'code'      => $updatedBatch->location->code,
                'zone_name' => $updatedBatch->location->zone
                    ? $updatedBatch->location->zone->name
                    : null,
            ];
        }

        return $this->successResponse('Putaway berhasil.', [
            'batch_id'       => $batchId,
            'location'       => $locationData,
            'session_status' => $result->status,
        ]);
    }
}
