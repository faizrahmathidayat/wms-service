<?php

namespace App\Http\Controllers;

use App\Models\Warehouse;
use Illuminate\Http\JsonResponse;

class WarehouseController extends Controller
{
    /**
     * @OA\Get(
     *     path="/warehouses",
     *     tags={"Warehouse"},
     *     summary="Daftar semua gudang",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="OK",
     *         @OA\JsonContent(
     *             allOf={@OA\Schema(ref="#/components/schemas/SuccessResponse")},
     *             @OA\Property(property="data", type="array", @OA\Items(
     *                 type="object",
     *                 @OA\Property(property="id",        type="integer", example=1),
     *                 @OA\Property(property="code",      type="string",  example="CIKOKOL"),
     *                 @OA\Property(property="name",      type="string",  example="Gudang Cikokol"),
     *                 @OA\Property(property="is_active", type="boolean", example=true)
     *             ))
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function index(): JsonResponse
    {
        $warehouses = Warehouse::orderBy('code')->get(['id', 'code', 'name', 'is_active']);

        return $this->successResponse('OK', $warehouses);
    }
}
