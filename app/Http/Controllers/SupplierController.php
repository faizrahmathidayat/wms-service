<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SupplierController extends Controller
{
    /**
     * @OA\Get(
     *     path="/master/suppliers",
     *     tags={"Master — Supplier"},
     *     summary="Daftar supplier",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="search",    in="query", required=false, description="Filter nama atau kategori supplier", @OA\Schema(type="string")),
     *     @OA\Parameter(name="is_active", in="query", required=false, @OA\Schema(type="integer", enum={0,1})),
     *     @OA\Parameter(name="per_page",  in="query", required=false, description="Default 15, max 50", @OA\Schema(type="integer")),
     *     @OA\Parameter(name="page",      in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Response(
     *         response=200,
     *         description="OK",
     *         @OA\JsonContent(
     *             allOf={@OA\Schema(ref="#/components/schemas/SuccessResponse")},
     *             @OA\Property(property="data", type="array", @OA\Items(
     *                 type="object",
     *                 @OA\Property(property="id",                   type="integer", example=1),
     *                 @OA\Property(property="accurate_supplier_id", type="string",  example="SUP-001"),
     *                 @OA\Property(property="code",                 type="string",  example="SUP-CKL-01", nullable=true, description="Kode supplier dari Accurate"),
     *                 @OA\Property(property="name",                 type="string",  example="PT Telur Mandiri"),
     *                 @OA\Property(property="category",             type="string",  example="Negeri", nullable=true),
     *                 @OA\Property(property="is_active",            type="boolean", example=true),
     *                 @OA\Property(property="tier",                 type="string",  example="trusted", nullable=true, description="trusted (>=90%) / watch (<90%) — null jika belum ada data QC")
     *             ))
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $query = Supplier::orderBy('name');

        if ($request->filled('search')) {
            $search = '%' . $request->input('search') . '%';
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', $search)
                  ->orWhere('category', 'like', $search);
            });
        }

        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $perPage   = min((int) $request->input('per_page', 15), 50);
        $paginated = $query->simplePaginate($perPage);

        // QC stats hanya untuk supplier di halaman ini (tidak load semua)
        $supplierIds = collect($paginated->items())->pluck('id');

        $qcStats = DB::table('qc_checks')
            ->join('batches',            'batches.id',            '=', 'qc_checks.batch_id')
            ->join('receiving_sessions', 'receiving_sessions.id', '=', 'batches.receiving_session_id')
            ->whereIn('receiving_sessions.supplier_id', $supplierIds)
            ->select(
                'receiving_sessions.supplier_id',
                DB::raw('COUNT(*) as total'),
                DB::raw('SUM(qc_checks.is_passed) as passed')
            )
            ->groupBy('receiving_sessions.supplier_id')
            ->get()
            ->keyBy('supplier_id');

        $paginated->through(function ($supplier) use ($qcStats) {
            $stats = $qcStats->get($supplier->id);
            $score = ($stats && $stats->total > 0)
                ? $stats->passed / $stats->total * 100
                : null;

            $data         = $supplier->toArray();
            $data['tier'] = $score !== null ? ($score >= 90 ? 'trusted' : 'watch') : null;
            return $data;
        });

        return $this->successResponse('OK', $paginated);
    }
}
