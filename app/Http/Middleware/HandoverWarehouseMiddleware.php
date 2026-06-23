<?php

namespace App\Http\Middleware;

use App\Models\HandoverHeader;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;

class HandoverWarehouseMiddleware
{
    /**
     * Validasi akses warehouse untuk semua route handover.
     *
     * 1. User harus memiliki warehouse_id di tabel users → 403 jika belum assign.
     *    warehouse_id di-attach ke request sebagai 'wms_warehouse_id'.
     *
     * 2. store (POST /) — warehouse_id di request body harus sesuai milik user.
     *
     * 3. confirm + dispute (PUT /{id}/...) — warehouse_id di HandoverHeader
     *    harus sesuai milik user.
     */
    public function handle(Request $request, Closure $next)
    {
        $jwtUser     = $request->attributes->get('jwt_user');
        $warehouseId = User::where('id', $jwtUser['id'])->value('warehouse_id');

        if (!$warehouseId) {
            return response()->json([
                'code'    => 403,
                'success' => false,
                'message' => 'User belum di-assign ke warehouse.',
            ], 403);
        }

        $request->attributes->set('wms_warehouse_id', $warehouseId);

        $action = $request->route()->getActionMethod();

        if ($action === 'store') {
            $requestWarehouseId = (int) $request->input('warehouse_id');

            if ($requestWarehouseId !== (int) $warehouseId) {
                return response()->json([
                    'code'    => 403,
                    'success' => false,
                    'message' => 'Anda hanya dapat membuat handover untuk warehouse Anda sendiri.',
                ], 403);
            }
        }

        if (in_array($action, ['confirm', 'dispute'])) {
            $id                = (int) $request->route('id');
            $headerWarehouseId = HandoverHeader::where('id', $id)->value('warehouse_id');

            if ($headerWarehouseId === null) {
                return response()->json([
                    'code'    => 404,
                    'success' => false,
                    'message' => 'Handover tidak ditemukan.',
                ], 404);
            }

            if ((int) $headerWarehouseId !== (int) $warehouseId) {
                return response()->json([
                    'code'    => 403,
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses ke handover ini.',
                ], 403);
            }
        }

        return $next($request);
    }
}
