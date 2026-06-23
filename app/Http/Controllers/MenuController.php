<?php

namespace App\Http\Controllers;

use GoldenMom\Middleware\Facades\Permission;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    /**
     * @OA\Get(
     *     path="/menus",
     *     tags={"Menu"},
     *     summary="Daftar menu WMS yang dapat diakses oleh role user yang sedang login",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="OK",
     *         @OA\JsonContent(
     *             allOf={@OA\Schema(ref="#/components/schemas/SuccessResponse")},
     *             @OA\Property(property="data", type="array", @OA\Items(
     *                 type="object",
     *                 @OA\Property(property="id",        type="integer", example=1),
     *                 @OA\Property(property="code",      type="string",  example="wms.receiving"),
     *                 @OA\Property(property="name",      type="string",  example="Penerimaan Barang"),
     *                 @OA\Property(property="url",       type="string",  example="/receiving"),
     *                 @OA\Property(property="order",     type="integer", example=1),
     *                 @OA\Property(property="is_active", type="integer", example=1),
     *                 @OA\Property(property="parent_id", type="integer", example=null, nullable=true)
     *             ))
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function index(Request $request)
    {
        $user  = $request->attributes->get('jwt_user');
        $menus = Permission::menus($user, 'wms');

        return $this->successResponse('OK', $menus);
    }
}
