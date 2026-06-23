<?php

namespace App\Http\Controllers;

use GoldenMom\Middleware\Traits\ApiResponse;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

/**
 * @OA\Info(
 *     title="WMS API - GoldenMom",
 *     version="1.0.0",
 *     description="API Warehouse Management System GoldenMom. Semua endpoint (kecuali /webhooks) memerlukan JWT Bearer token di header Authorization."
 * )
 *
 * @OA\Server(
 *     url=L5_SWAGGER_CONST_HOST,
 *     description="WMS Service"
 * )
 *
 * @OA\SecurityScheme(
 *     securityScheme="bearerAuth",
 *     in="header",
 *     name="Authorization",
 *     type="http",
 *     scheme="bearer",
 *     bearerFormat="JWT"
 * )
 *
 * @OA\Schema(
 *     schema="SuccessResponse",
 *     type="object",
 *     @OA\Property(property="code",    type="integer", example=200),
 *     @OA\Property(property="success", type="boolean", example=true),
 *     @OA\Property(property="message", type="string",  example="OK")
 * )
 *
 * @OA\Schema(
 *     schema="ErrorResponse",
 *     type="object",
 *     @OA\Property(property="code",    type="integer", example=422),
 *     @OA\Property(property="success", type="boolean", example=false),
 *     @OA\Property(property="message", type="string",  example="The given data was invalid."),
 *     @OA\Property(property="errors",  type="object")
 * )
 *
 * @OA\Schema(
 *     schema="QcParameter",
 *     type="object",
 *     @OA\Property(property="id",            type="integer", example=1),
 *     @OA\Property(property="parameter_key", type="string",  example="warna_cangkang"),
 *     @OA\Property(property="label",         type="string",  example="Warna Cangkang"),
 *     @OA\Property(property="standard",      type="string",  example="Cokelat merata", nullable=true),
 *     @OA\Property(property="sequence",      type="integer", example=1)
 * )
 *
 * @OA\Get(
 *     path="/me",
 *     tags={"Auth"},
 *     summary="Informasi user yang sedang login (dari JWT payload)",
 *     security={{"bearerAuth":{}}},
 *     @OA\Response(
 *         response=200,
 *         description="OK",
 *         @OA\JsonContent(
 *             allOf={@OA\Schema(ref="#/components/schemas/SuccessResponse")},
 *             @OA\Property(property="data", type="object",
 *                 @OA\Property(property="sub",       type="integer", example=1,               description="User ID"),
 *                 @OA\Property(property="email",     type="string",  example="admin@gmi.com"),
 *                 @OA\Property(property="name",      type="string",  example="Admin WMS"),
 *                 @OA\Property(property="user_type", type="string",  example="dashboard"),
 *                 @OA\Property(property="role_id",   type="integer", example=2)
 *             )
 *         )
 *     ),
 *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
 * )
 *
 * @OA\Schema(
 *     schema="ProductItem",
 *     type="object",
 *     @OA\Property(property="wms_product_id",  type="integer",  example=3,          nullable=true),
 *     @OA\Property(property="accurate_item_id",type="integer",  example=1053),
 *     @OA\Property(property="name",            type="string",   example="Telur Negeri"),
 *     @OA\Property(property="sku",             type="string",   example="TLR-NGR-01"),
 *     @OA\Property(property="unit",            type="string",   example="kg"),
 *     @OA\Property(property="qty_ordered",     type="number",   example=100),
 *     @OA\Property(property="qc_parameters",   type="array", @OA\Items(ref="#/components/schemas/QcParameter"))
 * )
 */
class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests, ApiResponse;
}
