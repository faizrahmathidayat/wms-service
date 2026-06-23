<?php

namespace App\Http\Controllers;

use App\Http\Requests\DailyCapacityInputRequest;
use App\Models\DailyCapacityInput;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DailyCapacityInputController extends Controller
{
    /**
     * @OA\Get(
     *     path="/daily-capacity-inputs",
     *     tags={"Daily Capacity Input"},
     *     summary="Daftar input kapasitas SDM & driver harian",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="date",         in="query", required=false, description="Default: hari ini (Y-m-d)", @OA\Schema(type="string", format="date")),
     *     @OA\Parameter(name="warehouse_id", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Response(
     *         response=200,
     *         description="OK",
     *         @OA\JsonContent(
     *             allOf={@OA\Schema(ref="#/components/schemas/SuccessResponse")},
     *             @OA\Property(property="data", type="array", @OA\Items(
     *                 type="object",
     *                 @OA\Property(property="id",              type="integer", example=1),
     *                 @OA\Property(property="warehouse_id",    type="integer", example=1),
     *                 @OA\Property(property="date",            type="string",  example="2026-06-22"),
     *                 @OA\Property(property="staff_present",   type="integer", example=12),
     *                 @OA\Property(property="drivers_present", type="integer", example=4),
     *                 @OA\Property(property="input_at",        type="string",  example="2026-06-22T06:45:00+07:00"),
     *                 @OA\Property(property="warehouse", type="object",
     *                     @OA\Property(property="id",   type="integer", example=1),
     *                     @OA\Property(property="code", type="string",  example="CIKOKOL"),
     *                     @OA\Property(property="name", type="string",  example="Gudang Cikokol")
     *                 ),
     *                 @OA\Property(property="input_by_user", type="object",
     *                     @OA\Property(property="id",   type="integer", example=5),
     *                     @OA\Property(property="name", type="string",  example="Budi Supervisor")
     *                 )
     *             ))
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $date = $request->filled('date') ? $request->input('date') : now()->toDateString();

        $query = DailyCapacityInput::with(['warehouse', 'inputBy'])
            ->whereDate('date', $date)
            ->orderBy('warehouse_id');

        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', (int) $request->input('warehouse_id'));
        }

        $records = $query->get()->map(function ($record) {
            return [
                'id'              => $record->id,
                'warehouse_id'    => $record->warehouse_id,
                'date'            => $record->date->toDateString(),
                'staff_present'   => $record->staff_present,
                'drivers_present' => $record->drivers_present,
                'input_at'        => $record->input_at,
                'warehouse'       => $record->warehouse
                    ? ['id' => $record->warehouse->id, 'code' => $record->warehouse->code, 'name' => $record->warehouse->name]
                    : null,
                'input_by_user'   => $record->inputBy
                    ? ['id' => $record->inputBy->id, 'name' => $record->inputBy->name]
                    : null,
            ];
        });

        return $this->successResponse('OK', $records);
    }

    /**
     * @OA\Post(
     *     path="/daily-capacity-inputs",
     *     tags={"Daily Capacity Input"},
     *     summary="Input (atau update) SDM & driver hadir untuk satu gudang & tanggal",
     *     description="Satu input per gudang per tanggal. Jika sudah ada, data akan diperbarui.",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"warehouse_id","date","staff_present","drivers_present"},
     *             @OA\Property(property="warehouse_id",    type="integer", example=1),
     *             @OA\Property(property="date",            type="string",  format="date", example="2026-06-22"),
     *             @OA\Property(property="staff_present",   type="integer", example=12),
     *             @OA\Property(property="drivers_present", type="integer", example=4)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Input berhasil disimpan",
     *         @OA\JsonContent(
     *             allOf={@OA\Schema(ref="#/components/schemas/SuccessResponse")},
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id",              type="integer"),
     *                 @OA\Property(property="warehouse_id",    type="integer"),
     *                 @OA\Property(property="date",            type="string"),
     *                 @OA\Property(property="staff_present",   type="integer"),
     *                 @OA\Property(property="drivers_present", type="integer"),
     *                 @OA\Property(property="input_at",        type="string")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=422, description="Validasi gagal",  @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function store(DailyCapacityInputRequest $request): JsonResponse
    {
        $user = $request->attributes->get('jwt_user');

        $record = DailyCapacityInput::updateOrCreate(
            [
                'warehouse_id' => (int) $request->input('warehouse_id'),
                'date'         => $request->input('date'),
            ],
            [
                'staff_present'   => (int) $request->input('staff_present'),
                'drivers_present' => (int) $request->input('drivers_present'),
                'input_by'        => $user['id'],
                'input_at'        => now(),
            ]
        );

        return $this->successResponse('Input kapasitas berhasil disimpan.', [
            'id'              => $record->id,
            'warehouse_id'    => $record->warehouse_id,
            'date'            => $record->date->toDateString(),
            'staff_present'   => $record->staff_present,
            'drivers_present' => $record->drivers_present,
            'input_at'        => $record->input_at,
        ]);
    }
}
