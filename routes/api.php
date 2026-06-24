<?php

use App\Http\Controllers\DailyCapacityInputController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\Off\OffAssessmentController;
use App\Http\Controllers\OverviewController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\HandoverController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\ReceivingSessionController;
use App\Http\Controllers\ScannerController;
use App\Http\Controllers\SortRecordController;
use App\Http\Controllers\WarehouseController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\QcParameterController;
use App\Http\Controllers\ZoneController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Webhook routes didaftarkan di RouteServiceProvider (throttle terpisah 300/menit).
// File ini hanya berisi routes yang memerlukan JWT.

Route::middleware(['jwt', 'jwt.blacklist'])->group(function () {

    // Tidak butuh permission check — utility endpoints
    Route::get('/me', function (Request $request) {
        return response()->json([
            'code'    => 200,
            'success' => true,
            'data'    => $request->attributes->get('jwt_user'),
        ]);
    });

    Route::get('/menus',      [MenuController::class,     'index']);
    Route::get('/warehouses', [WarehouseController::class, 'index']);

    // Master data — akses dashboard (admin)
    Route::prefix('master')->middleware('permissions:wms,admin')->group(function () {
        Route::apiResource('zones',     ZoneController::class);
        Route::apiResource('locations', LocationController::class);

        Route::get('suppliers', [SupplierController::class, 'index']);

        // QC Parameter: header = product, detail = array parameters
        Route::get('qc-parameters',                  [QcParameterController::class, 'index']);
        Route::get('qc-parameters/{product_id}',     [QcParameterController::class, 'show']);
        Route::put('qc-parameters/{product_id}',     [QcParameterController::class, 'update']);
    });

    // Overview
    Route::prefix('overview')->middleware('permissions:wms,operations,overview')->group(function () {
        Route::get('/supplier-scorecard', [OverviewController::class, 'supplierScorecard']);
        Route::get('/production-flow',    [OverviewController::class, 'productionFlow']);
    });

    // Input kapasitas harian SDM & driver (Supervisor, sebelum 07:00)
    Route::middleware('permissions:wms,operations,order-feasibility')->group(function () {
        Route::get('/daily-capacity-inputs',  [DailyCapacityInputController::class, 'index']);
        Route::post('/daily-capacity-inputs', [DailyCapacityInputController::class, 'store']);
    });

    // OFF Assessment — feasibility kalkulasi
    Route::prefix('off')->middleware('permissions:wms,operations,order-feasibility')->group(function () {
        Route::get('/sales-orders',    [OffAssessmentController::class, 'salesOrders']);
        Route::get('/group-customers', [OffAssessmentController::class, 'groupCustomers']);
        Route::get('/mitra-types',     [OffAssessmentController::class, 'mitraTypes']);
        Route::get('/assessments',                                     [OffAssessmentController::class, 'index']);
        Route::post('/assessments',                                    [OffAssessmentController::class, 'store']);
        Route::get('/assessments/{assessment}',                        [OffAssessmentController::class, 'show']);
        Route::post('/assessments/{assessment}/approve',               [OffAssessmentController::class, 'approve']);
        Route::post('/assessments/{assessment}/override',              [OffAssessmentController::class, 'override']);
        Route::delete('/assessments/{assessment}/estimasi/{workOrder}', [OffAssessmentController::class, 'destroyEstimasi']);
    });

    // Inventory
    Route::prefix('inventory')->middleware('permissions:wms,operations,overview')->group(function () {
        Route::get('/heatmap',        [InventoryController::class, 'heatmap']);
        Route::get('/batches',        [InventoryController::class, 'batches']);
        Route::get('/filter-options', [InventoryController::class, 'filterOptions']);
        Route::get('/bs-history',     [InventoryController::class, 'bsHistory']);
    });

    // Inbound & QC
    Route::prefix('receiving')->group(function () {

        // Dashboard → submenu overview
        Route::get('/dashboard', [ReceivingSessionController::class, 'dashboard'])
            ->middleware('permissions:wms,operations,overview');

        // Sesi & QC → submenu inbound-qc
        Route::middleware('permissions:wms,operations,inbound-qc')->group(function () {
            Route::get('/sessions',                  [ReceivingSessionController::class, 'index']);
            Route::get('/sessions/{id}/print-label', [ReceivingSessionController::class, 'printLabel']);
            Route::get('/sessions/{id}',             [ReceivingSessionController::class, 'show'])
                ->where('id', '[^/]+');
            Route::post('/qc-checks',                [ReceivingSessionController::class, 'storeQcCheck']);
            Route::post('/sessions/submit-qc/{id}',  [ReceivingSessionController::class, 'submitQc']);
            Route::post('/sessions/{id}/confirm',    [ReceivingSessionController::class, 'confirm']);
            Route::post('/sessions/{id}/putaway',    [ReceivingSessionController::class, 'putaway']);
            Route::post('/locations/open',           [ReceivingSessionController::class, 'openLocation']);
        });

        // Override QC block → butuh can_approve (bukan can_store)
        Route::post('/sessions/{id}/override', [ReceivingSessionController::class, 'override'])
            ->middleware('permissions:wms,operations,inbound-qc,can_approve');
    });

    // Apps (operator mobile) — BS Sorting, Scanner, Handover
    Route::middleware('user_type:apps')->group(function () {

        Route::prefix('sort-records')->group(function () {
            Route::get('/pending', [SortRecordController::class, 'pending']);
            Route::post('/',       [SortRecordController::class, 'store']);
        });

        Route::prefix('scanner')->group(function () {
            Route::post('/resolve', [ScannerController::class, 'resolve']);
            Route::post('/confirm', [ScannerController::class, 'confirm']);
        });

        Route::prefix('handovers')->group(function () {
            Route::get('/',             [HandoverController::class, 'index']);
            Route::post('/',            [HandoverController::class, 'store']);
            Route::get('/{id}',         [HandoverController::class, 'show']);
            Route::put('/{id}/confirm', [HandoverController::class, 'confirm']);
            Route::put('/{id}/dispute', [HandoverController::class, 'dispute']);
        });
    });
});
