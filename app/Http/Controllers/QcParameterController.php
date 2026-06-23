<?php

namespace App\Http\Controllers;

use App\Http\Requests\QcParameterRequest;
use App\Models\Product;
use App\Models\QcParameter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class QcParameterController extends Controller
{
    /**
     * @OA\Get(
     *     path="/master/qc-parameters",
     *     tags={"Master — QC Parameter"},
     *     summary="Daftar produk beserta jumlah QC parameter yang sudah dikonfigurasi",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="search",   in="query", required=false, description="Filter nama/SKU produk", @OA\Schema(type="string")),
     *     @OA\Parameter(name="per_page", in="query", required=false, description="Default 15, max 50", @OA\Schema(type="integer")),
     *     @OA\Parameter(name="page",     in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Response(
     *         response=200,
     *         description="OK",
     *         @OA\JsonContent(
     *             allOf={@OA\Schema(ref="#/components/schemas/SuccessResponse")},
     *             @OA\Property(property="data", type="array", @OA\Items(
     *                 type="object",
     *                 @OA\Property(property="id",              type="integer", example=1),
     *                 @OA\Property(property="sku",             type="string",  example="TLR-A-60"),
     *                 @OA\Property(property="name",            type="string",  example="Telur Ayam A"),
     *                 @OA\Property(property="unit",            type="string",  example="kg"),
     *                 @OA\Property(property="parameter_count", type="integer", example=5)
     *             ))
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $query = Product::withCount('qcParameters')
            ->where('is_active', true)
            ->orderBy('name');

        if ($request->filled('search')) {
            $search = '%' . $request->input('search') . '%';
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', $search)
                  ->orWhere('sku', 'like', $search);
            });
        }

        $perPage  = min((int) $request->input('per_page', 15), 50);
        $products = $query->simplePaginate($perPage)->through(function ($product) {
            return [
                'id'              => $product->id,
                'sku'             => $product->sku,
                'name'            => $product->name,
                'unit'            => $product->unit,
                'parameter_count' => $product->qc_parameters_count,
            ];
        });

        return $this->successResponse('OK', $products);
    }

    /**
     * @OA\Get(
     *     path="/master/qc-parameters/{product_id}",
     *     tags={"Master — QC Parameter"},
     *     summary="Detail QC parameter suatu produk",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="product_id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(
     *         response=200,
     *         description="OK",
     *         @OA\JsonContent(
     *             allOf={@OA\Schema(ref="#/components/schemas/SuccessResponse")},
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="product", type="object",
     *                     @OA\Property(property="id",   type="integer", example=1),
     *                     @OA\Property(property="sku",  type="string",  example="TLR-A-60"),
     *                     @OA\Property(property="name", type="string",  example="Telur Ayam A"),
     *                     @OA\Property(property="unit", type="string",  example="kg")
     *                 ),
     *                 @OA\Property(property="parameters", type="array", @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="id",            type="integer", example=1),
     *                     @OA\Property(property="parameter_key", type="string",  example="warna_cangkang"),
     *                     @OA\Property(property="label",         type="string",  example="Warna Cangkang"),
     *                     @OA\Property(property="standard",      type="string",  example="Cokelat merata", nullable=true),
     *                     @OA\Property(property="sequence",      type="integer", example=1)
     *                 ))
     *             )
     *         )
     *     ),
     *     @OA\Response(response=404, description="Produk tidak ditemukan", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=401, description="Unauthenticated",        @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function show(int $productId): JsonResponse
    {
        $product = Product::findOrFail($productId);

        return $this->successResponse('OK', [
            'product'    => [
                'id'   => $product->id,
                'sku'  => $product->sku,
                'name' => $product->name,
                'unit' => $product->unit,
            ],
            'parameters' => $product->qcParameters()
                ->orderBy('sequence')
                ->get(['id', 'parameter_key', 'label', 'standard', 'sequence']),
        ]);
    }

    /**
     * @OA\Put(
     *     path="/master/qc-parameters/{product_id}",
     *     tags={"Master — QC Parameter"},
     *     summary="Simpan / replace QC parameter untuk satu produk",
     *     description="Operasi ini menggantikan **semua** parameter yang ada. Kirim array kosong untuk menghapus semua parameter produk tersebut.",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="product_id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"parameters"},
     *             @OA\Property(property="parameters", type="array", minItems=1,
     *                 @OA\Items(
     *                     type="object",
     *                     required={"parameter_key","label","sequence"},
     *                     @OA\Property(property="parameter_key", type="string",  example="warna_cangkang"),
     *                     @OA\Property(property="label",         type="string",  example="Warna Cangkang"),
     *                     @OA\Property(property="standard",      type="string",  example="Cokelat merata", nullable=true),
     *                     @OA\Property(property="sequence",      type="integer", example=1)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Parameter berhasil disimpan",
     *         @OA\JsonContent(
     *             allOf={@OA\Schema(ref="#/components/schemas/SuccessResponse")},
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="product", type="object",
     *                     @OA\Property(property="id",   type="integer", example=1),
     *                     @OA\Property(property="sku",  type="string",  example="TLR-A-60"),
     *                     @OA\Property(property="name", type="string",  example="Telur Ayam A"),
     *                     @OA\Property(property="unit", type="string",  example="kg")
     *                 ),
     *                 @OA\Property(property="parameters", type="array", @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="id",            type="integer"),
     *                     @OA\Property(property="parameter_key", type="string"),
     *                     @OA\Property(property="label",         type="string"),
     *                     @OA\Property(property="standard",      type="string", nullable=true),
     *                     @OA\Property(property="sequence",      type="integer")
     *                 ))
     *             )
     *         )
     *     ),
     *     @OA\Response(response=404, description="Produk tidak ditemukan", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validasi gagal",         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=401, description="Unauthenticated",        @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function update(QcParameterRequest $request, int $productId): JsonResponse
    {
        $product = Product::findOrFail($productId);

        $now        = now();
        $parameters = [];
        foreach ($request->input('parameters') as $param) {
            $parameters[] = [
                'product_id'    => $productId,
                'parameter_key' => $param['parameter_key'],
                'label'         => $param['label'],
                'standard'      => $param['standard'] ?? null,
                'sequence'      => $param['sequence'],
                'created_at'    => $now,
                'updated_at'    => $now,
            ];
        }

        DB::transaction(function () use ($productId, $parameters) {
            QcParameter::where('product_id', $productId)->delete();

            if (!empty($parameters)) {
                QcParameter::insert($parameters);
            }
        });

        $saved = $product->qcParameters()
            ->orderBy('sequence')
            ->get(['id', 'parameter_key', 'label', 'standard', 'sequence']);

        return $this->successResponse('QC parameter berhasil disimpan.', [
            'product'    => [
                'id'   => $product->id,
                'sku'  => $product->sku,
                'name' => $product->name,
                'unit' => $product->unit,
            ],
            'parameters' => $saved,
        ]);
    }
}
