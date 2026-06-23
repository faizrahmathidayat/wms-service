<?php

namespace App\Http\Controllers;

use App\Http\Requests\LocationRequest;
use App\Models\Location;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    /**
     * @OA\Get(
     *     path="/master/locations",
     *     tags={"Master — Location"},
     *     summary="Daftar lokasi/pallet",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="zone_id",   in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="is_active", in="query", required=false, @OA\Schema(type="integer", enum={0,1})),
     *     @OA\Parameter(name="search",    in="query", required=false, description="Filter code lokasi", @OA\Schema(type="string")),
     *     @OA\Parameter(name="per_page",  in="query", required=false, description="Default 15, max 50", @OA\Schema(type="integer")),
     *     @OA\Parameter(name="page",      in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Response(
     *         response=200,
     *         description="OK",
     *         @OA\JsonContent(
     *             allOf={@OA\Schema(ref="#/components/schemas/SuccessResponse")},
     *             @OA\Property(property="data", type="array", @OA\Items(
     *                 type="object",
     *                 @OA\Property(property="id",             type="integer", example=1),
     *                 @OA\Property(property="zone_id",        type="integer", example=2),
     *                 @OA\Property(property="code",           type="string",  example="ZA-P001"),
     *                 @OA\Property(property="sequence",       type="integer", example=1,    nullable=true),
     *                 @OA\Property(property="capacity_unit",  type="integer", example=1000),
     *                 @OA\Property(property="current_stock",  type="integer", example=250),
     *                 @OA\Property(property="utilisasi",      type="number",  example=25.0, description="current_stock / capacity_unit * 100, null jika capacity_unit = 0"),
     *                 @OA\Property(property="is_active",      type="boolean", example=true),
     *                 @OA\Property(property="zone", type="object",
     *                     @OA\Property(property="id",           type="integer", example=2),
     *                     @OA\Property(property="code",         type="string",  example="ZA"),
     *                     @OA\Property(property="name",         type="string",  example="Zona A - Raw Material"),
     *                     @OA\Property(property="warehouse_id", type="integer", example=1),
     *                     @OA\Property(property="warehouse", type="object",
     *                         @OA\Property(property="id",   type="integer", example=1),
     *                         @OA\Property(property="code", type="string",  example="CIKOKOL"),
     *                         @OA\Property(property="name", type="string",  example="Gudang Cikokol")
     *                     )
     *                 )
     *             ))
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $query = Location::with('zone.warehouse')
            ->orderBy('zone_id')
            ->orderBy('sequence')
            ->orderBy('code');

        if ($request->filled('zone_id')) {
            $query->where('zone_id', (int) $request->input('zone_id'));
        }

        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        if ($request->filled('search')) {
            $query->where('code', 'like', '%' . $request->input('search') . '%');
        }

        $perPage = min((int) $request->input('per_page', 15), 50);

        $paginated = $query->simplePaginate($perPage)->through(function ($location) {
            $utilisasi = $location->capacity_unit > 0
                ? round($location->current_stock / $location->capacity_unit * 100, 1)
                : null;

            return array_merge($location->toArray(), ['utilisasi' => $utilisasi]);
        });

        return $this->successResponse('OK', $paginated);
    }

    /**
     * @OA\Post(
     *     path="/master/locations",
     *     tags={"Master — Location"},
     *     summary="Tambah lokasi/pallet baru",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"zone_id","code","capacity_unit"},
     *             @OA\Property(property="zone_id",       type="integer", example=2),
     *             @OA\Property(property="code",          type="string",  example="ZA-P001"),
     *             @OA\Property(property="capacity_unit", type="integer", example=1000),
     *             @OA\Property(property="sequence",      type="integer", example=1,    nullable=true),
     *             @OA\Property(property="is_active",     type="boolean", example=true)
     *         )
     *     ),
     *     @OA\Response(response=201, description="Lokasi berhasil dibuat", @OA\JsonContent(allOf={@OA\Schema(ref="#/components/schemas/SuccessResponse")})),
     *     @OA\Response(response=422, description="Validasi gagal",          @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=401, description="Unauthenticated",         @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function store(LocationRequest $request): JsonResponse
    {
        $location = Location::create($request->validated());

        return $this->successResponse('Lokasi berhasil dibuat.', $location->load('zone.warehouse'), 201);
    }

    /**
     * @OA\Get(
     *     path="/master/locations/{id}",
     *     tags={"Master — Location"},
     *     summary="Detail lokasi/pallet",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="OK",                    @OA\JsonContent(allOf={@OA\Schema(ref="#/components/schemas/SuccessResponse")})),
     *     @OA\Response(response=404, description="Lokasi tidak ditemukan", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=401, description="Unauthenticated",        @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function show(int $id): JsonResponse
    {
        $location = Location::with('zone.warehouse')->findOrFail($id);

        return $this->successResponse('OK', $location);
    }

    /**
     * @OA\Put(
     *     path="/master/locations/{id}",
     *     tags={"Master — Location"},
     *     summary="Update lokasi/pallet",
     *     description="Field `current_stock` tidak bisa diubah lewat endpoint ini — dikelola otomatis oleh sistem (putaway/scan).",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"zone_id","code","capacity_unit"},
     *             @OA\Property(property="zone_id",       type="integer", example=2),
     *             @OA\Property(property="code",          type="string",  example="ZA-P001"),
     *             @OA\Property(property="capacity_unit", type="integer", example=1000),
     *             @OA\Property(property="sequence",      type="integer", example=1,    nullable=true),
     *             @OA\Property(property="is_active",     type="boolean", example=true)
     *         )
     *     ),
     *     @OA\Response(response=200, description="Lokasi berhasil diupdate", @OA\JsonContent(allOf={@OA\Schema(ref="#/components/schemas/SuccessResponse")})),
     *     @OA\Response(response=404, description="Lokasi tidak ditemukan",   @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validasi gagal",            @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=401, description="Unauthenticated",           @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function update(LocationRequest $request, int $id): JsonResponse
    {
        $location = Location::findOrFail($id);
        $location->update($request->validated());

        return $this->successResponse('Lokasi berhasil diupdate.', $location->load('zone.warehouse'));
    }

    /**
     * @OA\Delete(
     *     path="/master/locations/{id}",
     *     tags={"Master — Location"},
     *     summary="Hapus lokasi/pallet",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Lokasi berhasil dihapus", @OA\JsonContent(allOf={@OA\Schema(ref="#/components/schemas/SuccessResponse")})),
     *     @OA\Response(response=404, description="Lokasi tidak ditemukan",  @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=401, description="Unauthenticated",         @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function destroy(int $id): JsonResponse
    {
        $location = Location::findOrFail($id);
        $location->delete();

        return $this->successResponse('Lokasi berhasil dihapus.');
    }
}
