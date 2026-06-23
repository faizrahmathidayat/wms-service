<?php

namespace App\Jobs;

use App\Models\AuditLog;
use App\Models\QueueJobLog;
use App\Models\ReceivingSession;
use App\Services\AccurateApiService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProcessAccurateWebhookJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries   = 3;
    public $backoff = [30, 120, 600];

    private $event;

    public function __construct(array $event)
    {
        $this->event = $event;
    }

    public function handle(AccurateApiService $accurate): void
    {
        $uuid = $this->event['uuid'] ?? null;
        $type = strtoupper($this->event['type'] ?? '');
        $log  = QueueJobLog::where('event_id', $uuid)->first();

        if ($log && $log->isProcessed()) {
            return;
        }

        if ($log) {
            $log->markProcessing();
        }

        // Accurate kadang kirim data sebagai object tunggal, bukan array of records
        $data = $this->event['data'] ?? [];
        $records = isset($data[0]) || empty($data) ? $data : [$data];

        foreach ($records as $record) {
            $action = strtoupper($record['action'] ?? '');

            switch ($type) {
                case 'ITEM':
                    $action === 'DELETE'
                        ? $this->deleteProduct($record)
                        : $this->upsertProduct($record, $accurate);
                    break;

                case 'PURCHASE_ORDER':
                    $this->handlePurchaseOrder($record, $action, $accurate);
                    break;

                case 'ITEM_ADJUSTMENT':
                    $this->handleItemAdjustment($record, $accurate);
                    break;

                case 'RECEIPT':
                    $this->handleReceipt($record, $action, $accurate);
                    break;

                case 'VENDOR':
                    $this->handleVendor($record, $action, $accurate);
                    break;

                default:
                    Log::warning("Unhandled Accurate type: {$type}");
            }
        }

        if ($log) {
            $log->markProcessed();
        }
    }

    public function failed(Throwable $e): void
    {
        $log = QueueJobLog::where('event_id', $this->event['uuid'] ?? '')->first();

        if ($log) {
            $log->markFailed($e->getMessage());
        }

        Log::error('ProcessAccurateWebhookJob failed', [
            'uuid'  => $this->event['uuid'] ?? null,
            'type'  => $this->event['type'] ?? null,
            'error' => $e->getMessage(),
        ]);
    }

    // -------------------------------------------------------------------------

    /**
     * Upsert produk dari webhook ITEM Accurate.
     *
     * Field mapping dari response Accurate:
     *   d.id        → accurate_product_id
     *   d.no        → sku
     *   d.name      → name
     *   d.upcNo     → barcode (nullable)
     *   d.suspended → is_active = !suspended
     *
     * Field yang TIDAK disentuh webhook (milik WMS admin):
     *   category, unit, age_mechanism, age_start, freshness_score, dst.
     */
    private function upsertProduct(array $record, AccurateApiService $accurate): void
    {
        $itemId = $record['itemId'];
        $itemNo = $record['itemNo'];

        // Query by itemNo (SKU) — endpoint item/detail.do?no=
        $detail = $accurate->getProduct($itemNo);

        if (!$detail) {
            Log::warning('Accurate product detail not found, skip upsert', [
                'itemId' => $itemId,
                'itemNo' => $itemNo,
            ]);
            return;
        }

        $isActive = ($detail['suspended'] ?? false) ? 0 : 1;
        $barcode  = $detail['upcNo'] ?? null;

        $exists = DB::table('products')
            ->where('accurate_product_id', (string) $itemId)
            ->exists();

        if ($exists) {
            // Update hanya field yang Accurate kelola
            DB::table('products')
                ->where('accurate_product_id', (string) $itemId)
                ->update([
                    'sku'        => $detail['no'],
                    'name'       => $detail['name'],
                    'barcode'    => $barcode,
                    'is_active'  => $isActive,
                    'updated_at' => now(),
                ]);
        } else {
            // Insert produk baru dari Accurate
            // category & age config wajib diisi admin WMS setelah sync
            // unit: ambil dari Accurate, lowercase agar sesuai ENUM migration
            $unitRaw = $detail['unit1']['name'] ?? 'butir';
            $unit    = in_array(strtolower($unitRaw), ['butir', 'kg', 'tray', 'pack', 'pcs'])
                ? strtolower($unitRaw)
                : 'butir'; // fallback ke 'butir' jika unit Accurate tidak ada di ENUM

            DB::table('products')->insert([
                'accurate_product_id' => (string) $itemId,
                'sku'                 => $detail['no'],
                'name'                => $detail['name'],
                'barcode'             => $barcode,
                'category'            => 'grocery',  // default aman; admin WMS update ke kategori yang tepat
                'unit'                => $unit,
                'age_mechanism'       => 'none',     // default; admin WMS set sesuai jenis telur
                'is_active'           => $isActive,
                'created_at'          => now(),
                'updated_at'          => now(),
            ]);
        }
    }

    private function deleteProduct(array $record): void
    {
        DB::table('products')
            ->where('accurate_product_id', (string) $record['itemId'])
            ->update(['is_active' => 0, 'updated_at' => now()]);
    }

    // -------------------------------------------------------------------------
    // PURCHASE ORDER
    // -------------------------------------------------------------------------

    /**
     * Handler untuk type PURCHASE_ORDER dari Accurate.
     *
     * Payload record yang diterima:
     *   { "purchaseOrderId": 50, "purchaseOrderNo": "PO.2023.09.00001", "action": "WRITE" }
     *
     * Yang dilakukan WMS:
     *   WRITE — ambil detail PO dari Accurate API, upsert supplier, sync ke receiving_sessions
     *   DELETE — log saja (tidak ada status CANCELLED di receiving_sessions untuk Phase 1)
     *
     * PENTING: Webhook PO tidak membuat receiving_session baru.
     * Session dibuat oleh operator saat barang fisik tiba (butuh warehouse_id + created_by).
     * Webhook hanya memastikan supplier sudah terdaftar di WMS dan link supplier_id
     * ke session yang sudah ada dengan po_number ini.
     */
    private function handlePurchaseOrder(array $record, string $action, AccurateApiService $accurate): void
    {
        $purchaseOrderId = $record['purchaseOrderId'] ?? null;
        $purchaseOrderNo = $record['purchaseOrderNo'] ?? null;

        if (!$purchaseOrderId || !$purchaseOrderNo) {
            Log::warning('PURCHASE_ORDER webhook: missing purchaseOrderId or purchaseOrderNo', $record);
            return;
        }

        if ($action === 'DELETE') {
            // Phase 1: tidak ada status CANCELLED di receiving_sessions.
            // Cukup log sebagai warning agar admin WMS aware.
            Log::warning('PURCHASE_ORDER deleted in Accurate — manual review diperlukan jika ada receiving session aktif', [
                'purchaseOrderId' => $purchaseOrderId,
                'purchaseOrderNo' => $purchaseOrderNo,
            ]);
            return;
        }

        // WRITE: ambil detail PO dari Accurate
        $detail = $accurate->getPurchaseOrder($purchaseOrderId);

        if (!$detail) {
            Log::warning('PURCHASE_ORDER webhook: gagal ambil detail dari Accurate API', [
                'purchaseOrderId' => $purchaseOrderId,
                'purchaseOrderNo' => $purchaseOrderNo,
            ]);
            return;
        }

        // 1. Upsert supplier ke tabel suppliers (agar operator bisa pilih supplier saat buat session)
        $supplierId = $this->upsertSupplierFromPo($detail);

        // 2. Sync supplier_id ke receiving_sessions yang sudah ada dengan PO ini
        //    (kasus: session dibuat manual sebelum supplier ter-sync)
        if ($supplierId) {
            DB::table('receiving_sessions')
                ->where('po_number_accurate', $purchaseOrderNo)
                ->update([
                    'supplier_id' => $supplierId,
                    'updated_at'  => now(),
                ]);
        }

        // 3. Log item detail untuk audit — operator bisa lihat apa yang diexpect masuk
        $itemSummary = array_map(function ($line) {
            return [
                'itemId'            => $line['itemId'] ?? null,
                'sku'               => $line['item']['no'] ?? null,
                'name'              => $line['item']['name'] ?? null,
                'quantity'          => $line['quantity'] ?? null,
                'remainingQuantity' => $line['remainingQuantity'] ?? null,
                'unit'              => $line['itemUnit']['name'] ?? null,
                'unitPrice'         => $line['unitPrice'] ?? null,
            ];
        }, $detail['detailItem'] ?? []);

        Log::info('PURCHASE_ORDER webhook processed', [
            'purchaseOrderId' => $purchaseOrderId,
            'purchaseOrderNo' => $purchaseOrderNo,
            'status'          => $detail['status'] ?? null,
            'approvalStatus'  => $detail['approvalStatus'] ?? null,
            'supplierId'      => $supplierId,
            'items'           => $itemSummary,
        ]);
    }

    // -------------------------------------------------------------------------
    // ITEM ADJUSTMENT (STOCK_ADJ)
    // -------------------------------------------------------------------------

    /**
     * Handler untuk type ITEM_ADJUSTMENT dari Accurate.
     *
     * Payload record yang diterima:
     *   { "itemAdjustmentId": 50, "itemAdjustmentNo": "IA.2026.06.00001", "action": "WRITE" }
     *
     * Yang dilakukan WMS:
     *   - Ambil detail IA dari Accurate API
     *   - Cari waste_record yang memiliki accurate_adj_id = itemAdjustmentId
     *   - Update adj_approved_at = transDate dari Accurate
     *   - Jika tidak ditemukan → log warning (adj dibuat langsung di Accurate, bukan dari WMS)
     *
     * Prasyarat: waste_record sudah diisi accurate_adj_id saat WMS submit adj ke Accurate.
     * Lihat migration: 2026_06_07_000010_add_accurate_adj_to_waste_records_table.php
     */
    private function handleItemAdjustment(array $record, AccurateApiService $accurate): void
    {
        $itemAdjustmentId = $record['itemAdjustmentId'] ?? null;
        $itemAdjustmentNo = $record['itemAdjustmentNo'] ?? null;

        if (!$itemAdjustmentId) {
            Log::warning('ITEM_ADJUSTMENT webhook: missing itemAdjustmentId', $record);
            return;
        }

        $detail = $accurate->getItemAdjustment($itemAdjustmentId);

        if (!$detail) {
            Log::warning('ITEM_ADJUSTMENT webhook: gagal ambil detail dari Accurate API', [
                'itemAdjustmentId' => $itemAdjustmentId,
                'itemAdjustmentNo' => $itemAdjustmentNo,
            ]);
            return;
        }

        // Hanya proses jika status APPROVED di Accurate
        if (strtoupper($detail['approvalStatus'] ?? '') !== 'APPROVED') {
            Log::info('ITEM_ADJUSTMENT webhook: approvalStatus bukan APPROVED, skip', [
                'itemAdjustmentId' => $itemAdjustmentId,
                'approvalStatus'   => $detail['approvalStatus'] ?? null,
            ]);
            return;
        }

        // Cari waste_record yang di-submit ke Accurate dengan ID ini
        $affectedRows = DB::table('waste_records')
            ->where('accurate_adj_id', (string) $itemAdjustmentId)
            ->whereNull('adj_approved_at')
            ->update([
                'adj_approved_at' => now(),
                'updated_at'      => now(),
            ]);

        if ($affectedRows === 0) {
            // Tidak ditemukan — kemungkinan adj dibuat langsung di Accurate (bukan dari WMS)
            // atau waste_record sudah diapprove sebelumnya
            Log::warning('ITEM_ADJUSTMENT webhook: tidak ada waste_record yang cocok', [
                'itemAdjustmentId' => $itemAdjustmentId,
                'itemAdjustmentNo' => $detail['number'] ?? $itemAdjustmentNo,
                'hint'             => 'adj mungkin dibuat langsung di Accurate, bukan dari WMS',
            ]);
        } else {
            Log::info('ITEM_ADJUSTMENT webhook processed', [
                'itemAdjustmentId' => $itemAdjustmentId,
                'itemAdjustmentNo' => $detail['number'] ?? $itemAdjustmentNo,
                'affectedRows'     => $affectedRows,
                'items'            => $this->summarizeAdjItems($detail['detailItem'] ?? []),
            ]);
        }
    }

    /**
     * Ringkasan line item dari Item Adjustment untuk keperluan logging.
     */
    private function summarizeAdjItems(array $detailItems): array
    {
        return array_map(function ($line) {
            return [
                'itemId'              => $line['itemId'] ?? null,
                'sku'                 => $line['item']['no'] ?? null,
                'name'                => $line['item']['name'] ?? null,
                'quantity'            => $line['quantity'] ?? null,
                'adjustmentType'      => $line['itemAdjustmentType'] ?? null,    // ADJUSTMENT_OUT | ADJUSTMENT_IN
                'adjustmentTypeName'  => $line['itemAdjustmentTypeName'] ?? null, // "Pengurangan" | "Penambahan"
                'unitCost'            => $line['unitCost'] ?? null,
                'warehouseId'         => $line['warehouseId'] ?? null,
                'warehouseName'       => $line['warehouse']['name'] ?? null,
            ];
        }, $detailItems);
    }

    // -------------------------------------------------------------------------
    // RECEIPT (PENERIMAAN BARANG)
    // -------------------------------------------------------------------------

    /**
     * Handler untuk type RECEIPT dari Accurate.
     *
     * Payload record yang diterima:
     *   { "receiveItemId": 50, "receiveItemNo": "RI.2026.06.00001", "action": "WRITE" }
     *
     * Yang dilakukan WMS:
     *   WRITE + approvalStatus APPROVED  → session APPROVED, batches PENDING→AVAILABLE
     *   WRITE + approvalStatus REJECTED  → session REJECTED, batches PENDING→REJECTED
     *   DELETE                           → log warning saja (butuh manual review)
     *
     * Lookup session: prefer accurate_receipt_id (diisi WMS saat submit receipt ke Accurate),
     * fallback ke po_number_accurate dari detailItem pertama jika receipt dibuat di Accurate langsung.
     *
     * Session + batch update dibungkus DB::transaction agar konsisten.
     *
     * Lihat migration: 2026_06_08_000010_add_accurate_receipt_to_receiving_sessions_table.php
     */
    private function handleReceipt(array $record, string $action, AccurateApiService $accurate): void
    {
        $receiveItemId = $record['receiveItemId'] ?? null;
        $receiveItemNo = $record['receiveItemNo'] ?? null;

        if ($action === 'DELETE') {
            Log::warning('RECEIPT deleted in Accurate — manual review diperlukan jika ada session aktif', [
                'receiveItemId' => $receiveItemId,
                'receiveItemNo' => $receiveItemNo,
            ]);
            return;
        }

        if (!$receiveItemNo) {
            Log::warning('RECEIPT webhook: missing receiveItemNo', $record);
            return;
        }

        $detail = $accurate->getReceiveItem($receiveItemNo);

        if (!$detail) {
            Log::warning('RECEIPT webhook: gagal ambil detail dari Accurate API', [
                'receiveItemId' => $receiveItemId,
                'receiveItemNo' => $receiveItemNo,
            ]);
            return;
        }

        $approvalStatus    = strtoupper($detail['approvalStatus'] ?? '');
        $accurateReceiptId = (string) ($detail['id'] ?? '');

        // Prefer lookup by accurate_receipt_id (sudah diisi WMS saat submit receipt ke Accurate).
        // Fallback ke po_number_accurate untuk receipt yang dibuat langsung di Accurate.
        $session = ($accurateReceiptId !== '')
            ? DB::table('receiving_sessions')->where('accurate_receipt_id', $accurateReceiptId)->first()
            : null;

        if (!$session) {
            $poNumber = null;
            foreach ($detail['detailItem'] ?? [] as $line) {
                $poNumber = $line['purchaseOrder']['number'] ?? null;
                if ($poNumber) {
                    break;
                }
            }

            if (!$poNumber) {
                Log::warning('RECEIPT webhook: tidak dapat menemukan PO number dari detailItem', [
                    'receiveItemId' => $receiveItemId,
                    'receiveItemNo' => $receiveItemNo,
                ]);
                return;
            }

            $session = DB::table('receiving_sessions')
                ->where('po_number_accurate', $poNumber)
                ->first();
        }

        if (!$session) {
            Log::warning('RECEIPT webhook: tidak ada receiving_session untuk receipt/PO ini', [
                'receiveItemNo'     => $receiveItemNo,
                'accurateReceiptId' => $accurateReceiptId,
                'hint'              => 'Receipt mungkin dibuat langsung di Accurate sebelum session WMS dibuat',
            ]);
            return;
        }

        // Guard: jangan proses ulang session yang sudah terminal
        if (in_array($session->status, ['APPROVED', 'REJECTED', 'PUTAWAY_DONE'])) {
            Log::info('RECEIPT webhook: session sudah dalam status terminal, skip', [
                'sessionId'    => $session->id,
                'status'       => $session->status,
                'receiveItemNo' => $receiveItemNo,
            ]);
            return;
        }

        if ($approvalStatus === 'APPROVED') {
            DB::transaction(function () use ($session, $detail, $accurateReceiptId) {
                DB::table('receiving_sessions')
                    ->where('id', $session->id)
                    ->update([
                        'status'              => 'APPROVED',
                        'accurate_receipt_id' => $accurateReceiptId,
                        'accurate_receipt_no' => $detail['number'],
                        'approved_at'         => now(),
                        'updated_at'          => now(),
                    ]);

                // Cari lokasi pertama aktif di zona RM untuk warehouse session ini
                $rmZone = DB::table('zones')
                    ->where('warehouse_id', $session->warehouse_id)
                    ->where('code', 'RM')
                    ->where('is_active', 1)
                    ->first();

                $rmLocation = $rmZone
                    ? DB::table('locations')
                        ->where('zone_id', $rmZone->id)
                        ->where('is_active', 1)
                        ->orderBy('sequence')
                        ->orderBy('id')
                        ->first()
                    : null;

                if (!$rmLocation) {
                    Log::warning('handleReceipt: zona RM atau lokasi aktif tidak ditemukan — batch tidak di-assign ke lokasi', [
                        'sessionId'   => $session->id,
                        'warehouseId' => $session->warehouse_id,
                    ]);
                }

                // Hitung total qty_received sebelum batch di-update (untuk increment current_stock)
                $totalQtyReceived = $rmLocation
                    ? (int) DB::table('batches')
                        ->where('receiving_session_id', $session->id)
                        ->where('status', 'PENDING')
                        ->sum('qty_received')
                    : 0;

                // Update batch: AVAILABLE + assign lokasi RM (jika ada)
                $batchUpdate = [
                    'qty_available' => DB::raw('qty_received'),
                    'status'        => 'AVAILABLE',
                    'zona_status'   => 'HIJAU',
                    'updated_at'    => now(),
                ];

                if ($rmLocation) {
                    $batchUpdate['location_id'] = $rmLocation->id;
                }

                DB::table('batches')
                    ->where('receiving_session_id', $session->id)
                    ->where('status', 'PENDING')
                    ->update($batchUpdate);

                // Tambah current_stock lokasi RM sejumlah total qty yang diterima
                if ($rmLocation && $totalQtyReceived > 0) {
                    DB::table('locations')
                        ->where('id', $rmLocation->id)
                        ->increment('current_stock', $totalQtyReceived);
                }

                AuditLog::create([
                    'user_id'    => null,
                    'action'     => 'webhook.receipt.approved',
                    'model_type' => ReceivingSession::class,
                    'model_id'   => $session->id,
                    'old_values' => ['status' => $session->status],
                    'new_values' => [
                        'status'              => 'APPROVED',
                        'accurate_receipt_id' => $accurateReceiptId,
                        'accurate_receipt_no' => $detail['number'],
                        'vendor'              => $detail['vendor']['name'] ?? null,
                        'rm_location_id'      => $rmLocation ? $rmLocation->id : null,
                        'qty_assigned'        => $totalQtyReceived,
                    ],
                ]);
            });

            Log::info('RECEIPT webhook: session APPROVED — putaway dapat dibuka', [
                'sessionId'     => $session->id,
                'receiveItemId' => $detail['id'],
                'receiveItemNo' => $detail['number'],
                'vendor'        => $detail['vendor']['name'] ?? null,
                'items'         => $this->summarizeReceiptItems($detail['detailItem'] ?? []),
            ]);

        } elseif ($approvalStatus === 'REJECTED') {
            DB::transaction(function () use ($session, $detail, $accurateReceiptId) {
                DB::table('receiving_sessions')
                    ->where('id', $session->id)
                    ->update([
                        'status'              => 'REJECTED',
                        'accurate_receipt_id' => $accurateReceiptId,
                        'accurate_receipt_no' => $detail['number'],
                        'updated_at'          => now(),
                    ]);

                // Accurate menolak receipt → batch PENDING ikut REJECTED
                DB::table('batches')
                    ->where('receiving_session_id', $session->id)
                    ->where('status', 'PENDING')
                    ->update(['status' => 'REJECTED', 'updated_at' => now()]);

                AuditLog::create([
                    'user_id'    => null,
                    'action'     => 'webhook.receipt.rejected',
                    'model_type' => ReceivingSession::class,
                    'model_id'   => $session->id,
                    'old_values' => ['status' => $session->status],
                    'new_values' => [
                        'status'              => 'REJECTED',
                        'accurate_receipt_id' => $accurateReceiptId,
                        'accurate_receipt_no' => $detail['number'],
                        'vendor'              => $detail['vendor']['name'] ?? null,
                    ],
                ]);
            });

            Log::warning('RECEIPT webhook: session REJECTED oleh Accurate — notifikasi Supervisor diperlukan', [
                'sessionId'     => $session->id,
                'receiveItemNo' => $detail['number'],
                'vendor'        => $detail['vendor']['name'] ?? null,
            ]);

        } else {
            Log::info('RECEIPT webhook: approvalStatus bukan APPROVED/REJECTED, skip', [
                'receiveItemId'  => $receiveItemId,
                'receiveItemNo'  => $receiveItemNo,
                'approvalStatus' => $approvalStatus,
            ]);
        }
    }

    /**
     * Ringkasan line item dari Receipt untuk keperluan logging.
     */
    private function summarizeReceiptItems(array $detailItems): array
    {
        return array_map(function ($line) {
            return [
                'itemId'    => $line['item']['id'] ?? null,
                'sku'       => $line['item']['no'] ?? null,
                'name'      => $line['detailName'] ?? ($line['item']['name'] ?? null),
                'quantity'  => $line['quantity'] ?? null,
                'unit'      => $line['itemUnit']['name'] ?? null,
                'unitPrice' => $line['unitPrice'] ?? null,
                'warehouse' => $line['warehouse']['name'] ?? null,
                'poNumber'  => $line['purchaseOrder']['number'] ?? null,
            ];
        }, $detailItems);
    }

    // -------------------------------------------------------------------------
    // VENDOR (SUPPLIER)
    // -------------------------------------------------------------------------

    /**
     * Handler untuk type VENDOR dari Accurate.
     *
     * Payload record yang diterima:
     *   { "vendorId": 351, "vendorNo": "V.00001", "action": "WRITE" }
     *
     * Yang dilakukan WMS:
     *   WRITE  — ambil detail vendor dari Accurate API, upsert ke tabel suppliers
     *   DELETE — set is_active = 0 (soft delete)
     *
     * Source: TDD v7 event catalog — "accurate.supplier.created / updated — Upsert suppliers"
     *
     * Field mapping dari response Accurate:
     *   d.id           → accurate_supplier_id
     *   d.name         → name
     *   d.category.name → category (nullable)
     *   d.suspended    → is_active = !suspended
     */
    private function handleVendor(array $record, string $action, AccurateApiService $accurate): void
    {
        $vendorId = $record['vendorId'] ?? null;
        $vendorNo = $record['vendorNo'] ?? null;

        if ($action === 'DELETE') {
            if ($vendorId) {
                DB::table('suppliers')
                    ->where('accurate_supplier_id', (string) $vendorId)
                    ->update(['is_active' => 0, 'updated_at' => now()]);

                Log::info('VENDOR webhook: supplier dinonaktifkan', ['vendorId' => $vendorId]);
            }
            return;
        }

        if (!$vendorNo) {
            Log::warning('VENDOR webhook: missing vendorNo', $record);
            return;
        }

        $detail = $accurate->getSupplier($vendorNo);

        if (!$detail) {
            Log::warning('VENDOR webhook: gagal ambil detail dari Accurate API', [
                'vendorId' => $vendorId,
                'vendorNo' => $vendorNo,
            ]);
            return;
        }

        $isActive = ($detail['suspended'] ?? false) ? 0 : 1;
        $category = $detail['category']['name'] ?? null;

        DB::table('suppliers')->updateOrInsert(
            ['accurate_supplier_id' => (string) $detail['id']],
            [
                'accurate_supplier_id' => (string) $detail['id'],
                'code'                 => $detail['vendorNo'] ?? null,
                'name'                 => $detail['name'],
                'category'             => $category,
                'is_active'            => $isActive,
                'updated_at'           => now(),
                'created_at'           => now(),
            ]
        );

        Log::info('VENDOR webhook processed', [
            'vendorId'  => $detail['id'],
            'vendorNo'  => $detail['vendorNo'],
            'name'      => $detail['name'],
            'isActive'  => $isActive,
        ]);
    }

    /**
     * Upsert supplier dari data PO Accurate.
     * Mengembalikan WMS supplier.id, atau null jika data vendor tidak tersedia.
     *
     * Accurate PO detail vendor:
     *   { "id": 351, "name": "CV ABC", "vendorNo": "V.00001", ... }
     *
     * accurate_supplier_id = vendor.id (integer Accurate, bukan vendorNo string)
     */
    private function upsertSupplierFromPo(array $poDetail): ?int
    {
        $vendorData = $poDetail['vendor'] ?? null;

        if (!$vendorData || empty($vendorData['id'])) {
            return null;
        }

        $accurateSupplierId = (string) $vendorData['id'];
        $supplierName       = $vendorData['name'] ?? 'Unknown Supplier';
        $vendorNo           = $vendorData['vendorNo'] ?? null;

        DB::table('suppliers')->updateOrInsert(
            ['accurate_supplier_id' => $accurateSupplierId],
            [
                'accurate_supplier_id' => $accurateSupplierId,
                'code'                 => $vendorNo,
                'name'                 => $supplierName,
                'is_active'            => 1,
                'updated_at'           => now(),
                'created_at'           => now(),
            ]
        );

        return DB::table('suppliers')
            ->where('accurate_supplier_id', $accurateSupplierId)
            ->value('id');
    }
}
