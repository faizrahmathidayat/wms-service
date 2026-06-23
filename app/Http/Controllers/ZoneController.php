<?php

namespace App\Http\Controllers;

use App\Http\Requests\ZoneRequest;
use App\Models\Zone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ZoneController extends Controller
{
    /**
     * @OA\Get(
     *     path="/master/zones",
     *     tags={"Master — Zone"},
     *     summary="Daftar zona gudang",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="warehouse_id", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="is_active",    in="query", required=false, @OA\Schema(type="integer", enum={0,1})),
     *     @OA\Parameter(name="search",       in="query", required=false, description="Filter code atau nama zona", @OA\Schema(type="string")),
     *     @OA\Parameter(name="per_page",     in="query", required=false, description="Default 15, max 50", @OA\Schema(type="integer")),
     *     @OA\Parameter(name="page",         in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Response(
     *         response=200,
     *         description="OK",
     *         @OA\JsonContent(
     *             allOf={@OA\Schema(ref="#/components/schemas/SuccessResponse")},
     *             @OA\Property(property="data", type="array", @OA\Items(
     *                 type="object",
     *                 @OA\Property(property="id",           type="integer", example=1),
     *                 @OA\Property(property="warehouse_id", type="integer", example=1),
     *                 @OA\Property(property="code",         type="string",  example="ZA"),
     *                 @OA\Property(property="name",         type="string",  example="Zona A - Raw Material"),
     *                 @OA\Property(property="sequence",     type="integer", example=1),
     *                 @OA\Property(property="is_active",    type="boolean", example=true),
     *                 @OA\Property(property="warehouse",    type="object",
     *                     @OA\Property(property="id",   type="integer", example=1),
     *                     @OA\Property(property="code", type="string",  example="CIKOKOL"),
     *                     @OA\Property(property="name", type="string",  example="Gudang Cikokol")
     *                 )
     *             ))
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $query = Zone::with('warehouse')->orderBy('warehouse_id')->orderBy('sequence');

        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', (int) $request->input('warehouse_id'));
        }

        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        if ($request->filled('search')) {
            $search = '%' . $request->input('search') . '%';
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', $search)
                  ->orWhere('name', 'like', $search);
            });
        }

        $perPage = min((int) $request->input('per_page', 15), 50);

        return $this->successResponse('OK', $query->simplePaginate($perPage));
    }

    /**
     * @OA\Post(
     *     path="/master/zones",
     *     tags={"Master — Zone"},
     *     summary="Tambah zona baru",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"warehouse_id","code","name","sequence"},
     *             @OA\Property(property="warehouse_id", type="integer", example=1),
     *             @OA\Property(property="code",         type="string",  example="ZA"),
     *             @OA\Property(property="name",         type="string",  example="Zona A - Raw Material"),
     *             @OA\Property(property="sequence",     type="integer", example=1),
     *             @OA\Property(property="is_active",    type="boolean", example=true)
     *         )
     *     ),
     *     @OA\Response(response=201, description="Zona berhasil dibuat", @OA\JsonContent(allOf={@OA\Schema(ref="#/components/schemas/SuccessResponse")})),
     *     @OA\Response(response=422, description="Validasi gagal",        @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=401, description="Unauthenticated",       @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function store(ZoneRequest $request): JsonResponse
    {
        $zone = Zone::create($request->validated());

        return $this->successResponse('Zona berhasil dibuat.', $zone->load('warehouse'), 201);
    }

    /**
     * @OA\Get(
     *     path="/master/zones/{id}",
     *     tags={"Master — Zone"},
     *     summary="Detail zona",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="OK",                  @OA\JsonContent(allOf={@OA\Schema(ref="#/components/schemas/SuccessResponse")})),
     *     @OA\Response(response=404, description="Zona tidak ditemukan", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=401, description="Unauthenticated",      @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function show(int $id): JsonResponse
    {
        $zone = Zone::with('warehouse')->findOrFail($id);

        return $this->successResponse('OK', $zone);
    }

    /**
     * @OA\Put(
     *     path="/master/zones/{id}",
     *     tags={"Master — Zone"},
     *     summary="Update zona",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"warehouse_id","code","name","sequence"},
     *             @OA\Property(property="warehouse_id", type="integer", example=1),
     *             @OA\Property(property="code",         type="string",  example="ZA"),
     *             @OA\Property(property="name",         type="string",  example="Zona A - Raw Material"),
     *             @OA\Property(property="sequence",     type="integer", example=1),
     *             @OA\Property(property="is_active",    type="boolean", example=true)
     *         )
     *     ),
     *     @OA\Response(response=200, description="Zona berhasil diupdate", @OA\JsonContent(allOf={@OA\Schema(ref="#/components/schemas/SuccessResponse")})),
     *     @OA\Response(response=404, description="Zona tidak ditemukan",   @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validasi gagal",          @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=401, description="Unauthenticated",         @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function update(ZoneRequest $request, int $id): JsonResponse
    {
        $zone = Zone::findOrFail($id);
        $zone->update($request->validated());

        return $this->successResponse('Zona berhasil diupdate.', $zone->load('warehouse'));
    }

    /**
     * @OA\Delete(
     *     path="/master/zones/{id}",
     *     tags={"Master — Zone"},
     *     summary="Hapus zona",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Zona berhasil dihapus", @OA\JsonContent(allOf={@OA\Schema(ref="#/components/schemas/SuccessResponse")})),
     *     @OA\Response(response=404, description="Zona tidak ditemukan",  @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=401, description="Unauthenticated",       @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function destroy(int $id): JsonResponse
    {
        $zone = Zone::findOrFail($id);
        $zone->delete();

        return $this->successResponse('Zona berhasil dihapus.');
    }
}
