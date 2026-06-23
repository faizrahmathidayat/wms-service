<?php

namespace App\Jobs;

use App\Models\QueueJobLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Job yang dieksekusi saat webhook dari OMS masuk.
 *
 * Event yang ditangani:
 *   oms.warehouse.created  → handleWarehouse()
 *   oms.warehouse.updated  → handleWarehouse()
 *   oms.warehouse.deleted  → deleteWarehouse()
 *   oms.customer.created   → handleCustomer()
 *   oms.customer.updated   → handleCustomer()
 *   oms.customer.deleted   → deleteCustomer()
 *   oms.packaging_spec.synced → handlePackagingSpec()  [replace-all per customer]
 *
 * Event oms.order.* TIDAK ditangani di sini — WMS tidak menerima order via webhook OMS.
 */
class ProcessOmsWebhookJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries   = 3;
    public $backoff = [30, 120, 600];

    private $payload;

    public function __construct(array $payload)
    {
        $this->payload = $payload;
    }

    public function handle(): void
    {
        $log = QueueJobLog::where('event_id', $this->payload['event_id'])->first();

        if ($log && $log->isProcessed()) {
            return;
        }

        if ($log) {
            $log->markProcessing();
        }

        $data      = $this->payload['data'] ?? [];
        $eventType = $this->payload['event_type'] ?? '';

        switch ($eventType) {
            case 'oms.warehouse.created':
            case 'oms.warehouse.updated':
                $this->handleWarehouse($data);
                break;
            case 'oms.warehouse.deleted':
                $this->deleteWarehouse($data);
                break;

            case 'oms.customer.created':
            case 'oms.customer.updated':
                $this->handleCustomer($data);
                break;
            case 'oms.customer.deleted':
                $this->deleteCustomer($data);
                break;

            case 'oms.packaging_spec.synced':
                $this->handlePackagingSpec($data);
                break;

            default:
                Log::warning("Unhandled OMS event: {$eventType}", [
                    'event_id' => $this->payload['event_id'] ?? null,
                ]);
        }

        if ($log) {
            $log->markProcessed();
        }
    }

    public function failed(Throwable $e): void
    {
        $log = QueueJobLog::where('event_id', $this->payload['event_id'] ?? '')->first();

        if ($log) {
            $log->markFailed($e->getMessage());
        }

        Log::error('ProcessOmsWebhookJob failed', [
            'event_id'   => $this->payload['event_id'] ?? null,
            'event_type' => $this->payload['event_type'] ?? null,
            'error'      => $e->getMessage(),
        ]);
    }

    // =========================================================================
    // Warehouse
    // =========================================================================

    /**
     * Upsert warehouse berdasarkan oms_warehouse_id.
     *
     * Payload yang diharapkan:
     *   data.warehouse_id  — ID warehouse di OMS (string, required)
     *   data.code          — kode warehouse di WMS, e.g. "CIKOKOL" (required)
     *   data.name          — nama lengkap gudang (required)
     *   data.is_active     — boolean, default true (optional)
     */
    private function handleWarehouse(array $data): void
    {
        DB::table('warehouses')->updateOrInsert(
            ['oms_warehouse_id' => $data['warehouse_id']],
            [
                'code'       => $data['code'],
                'name'       => $data['name'],
                'is_active'  => $data['is_active'] ?? 1,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
    }

    /**
     * Soft-delete: nonaktifkan warehouse (is_active = 0).
     * Data tidak dihapus karena ada inventory & history yang bergantung.
     *
     * Payload yang diharapkan:
     *   data.warehouse_id — ID warehouse di OMS (string, required)
     */
    private function deleteWarehouse(array $data): void
    {
        DB::table('warehouses')
            ->where('oms_warehouse_id', $data['warehouse_id'])
            ->update(['is_active' => 0, 'updated_at' => now()]);
    }

    // =========================================================================
    // Customer
    // =========================================================================

    /**
     * Upsert customer berdasarkan oms_customer_id.
     * Packaging specs ditangani terpisah via event oms.packaging_spec.synced.
     *
     * Payload yang diharapkan:
     *   data.customer_id — ID customer di OMS (string, required)
     *   data.name        — nama customer (required)
     *   data.channel     — ENUM: MODERN_TRADE | GENERAL_TRADE | dst. (required)
     *   data.priority    — integer, default 99 (optional)
     */
    private function handleCustomer(array $data): void
    {
        DB::table('customers')->updateOrInsert(
            ['oms_customer_id' => $data['customer_id']],
            [
                'name'       => $data['name'],
                'channel'    => $data['channel'],
                'priority'   => $data['priority'] ?? 99,
                'is_active'  => 1,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
    }

    /**
     * Soft-delete: nonaktifkan customer (is_active = 0).
     *
     * Payload yang diharapkan:
     *   data.customer_id — ID customer di OMS (string, required)
     */
    private function deleteCustomer(array $data): void
    {
        DB::table('customers')
            ->where('oms_customer_id', $data['customer_id'])
            ->update(['is_active' => 0, 'updated_at' => now()]);
    }

    // =========================================================================
    // Packaging Specs  (replace-all per customer)
    // =========================================================================

    /**
     * Replace-all packaging specs untuk satu customer.
     *
     * Strategi: hapus semua spec lama milik customer ini, lalu bulk insert
     * spec baru. Jika data.specs kosong → semua spec customer dihapus.
     *
     * Query profile (4 query, bebas N+1):
     *   1. SELECT customers WHERE oms_customer_id = ?
     *   2. SELECT products WHERE sku IN (...)
     *   3. DELETE packaging_specs WHERE customer_id = ?
     *   4. INSERT packaging_specs (bulk)
     *
     * Payload yang diharapkan:
     *   data.customer_id       — ID customer di OMS (string, required)
     *   data.specs[]           — array spec (bisa kosong)
     *     .sku                 — SKU produk di WMS (required)
     *     .packaging_type      — ENUM: tray|kardus|ikat|peti|keranjang (required)
     *     .stack_count         — integer (optional)
     *     .label_format        — string (optional)
     */
    private function handlePackagingSpec(array $data): void
    {
        // --- 1. Lookup customer ---
        $customer = DB::table('customers')
            ->where('oms_customer_id', $data['customer_id'])
            ->first();

        if (! $customer) {
            Log::warning('OMS handlePackagingSpec: customer not found — sync customer first', [
                'oms_customer_id' => $data['customer_id'],
            ]);
            return;
        }

        $specs = $data['specs'] ?? [];

        // --- 2. Lookup semua SKU sekaligus (1 query, bukan N) ---
        $skus     = array_column($specs, 'sku');
        $products = ! empty($skus)
            ? DB::table('products')->whereIn('sku', $skus)->pluck('id', 'sku')
            : collect();

        // Log SKU yang tidak ditemukan di WMS
        $missingSkus = array_diff($skus, $products->keys()->toArray());
        if (! empty($missingSkus)) {
            Log::warning('OMS handlePackagingSpec: SKU(s) tidak ditemukan di WMS, spec dilewati', [
                'oms_customer_id' => $data['customer_id'],
                'missing_skus'    => array_values($missingSkus),
            ]);
        }

        // --- 3. Bangun insert rows (skip SKU yang tidak ada) ---
        $now = now();

        $insertRows = collect($specs)
            ->filter(fn($spec) => isset($spec['sku']) && $products->has($spec['sku']))
            ->map(fn($spec) => [
                'customer_id'    => $customer->id,
                'product_id'     => $products[$spec['sku']],
                'packaging_type' => $spec['packaging_type'],
                'stack_count'    => $spec['stack_count'] ?? null,
                'label_format'   => $spec['label_format'] ?? null,
                'created_at'     => $now,
                'updated_at'     => $now,
            ])
            ->values()
            ->toArray();

        // --- 4. Replace-all dalam satu transaksi (delete + bulk insert) ---
        DB::transaction(function () use ($customer, $insertRows) {
            DB::table('packaging_specs')
                ->where('customer_id', $customer->id)
                ->delete();

            if (! empty($insertRows)) {
                DB::table('packaging_specs')->insert($insertRows);
            }
        });
    }
}
