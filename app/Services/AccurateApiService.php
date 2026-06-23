<?php

namespace App\Services;

use Carbon\Carbon;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use Illuminate\Support\Facades\Log;
use Psr\Http\Message\RequestInterface;

class AccurateApiService
{
    private Client $client;

    public function __construct()
    {
        $stack = HandlerStack::create();

        // Inject X-Api-Timestamp + X-Api-Signature fresh pada setiap request
        $stack->push(Middleware::mapRequest(function (RequestInterface $request) {
            $datetime  = Carbon::now()->toISOString();
            $signature = hash_hmac('sha256', $datetime, config('services.accurate.signature_secret'));

            return $request
                ->withHeader('X-Api-Timestamp', $datetime)
                ->withHeader('X-Api-Signature', $signature);
        }));

        $this->client = new Client([
            'base_uri' => config('services.accurate.base_url'),
            'handler'  => $stack,
            'headers'  => [
                'Authorization' => 'Bearer ' . config('services.accurate.api_token'),
                'Accept'        => 'application/json',
            ],
            'timeout' => 10,
        ]);
    }

    /**
     * Ambil detail produk dari Accurate.
     *
     * Endpoint : GET /accurate/api/item/detail.do?no={itemNo}&fields=...
     *
     * Struktur response (d):
     *   d.id         — Accurate item ID (integer) → accurate_product_id di WMS
     *   d.no         — item number / SKU → sku di WMS
     *   d.name       — nama produk
     *   d.upcNo      — barcode (nullable)
     *   d.suspended  — true = nonaktif → is_active = 0
     *   d.unit1      — { id, name } unit utama
     */
    public function getProduct(string $itemNo): ?array
    {
        try {
            $response = $this->client->get('/accurate/api/item/detail.do', [
                'query' => [
                    'no'     => $itemNo,
                    'fields' => 'id,no,name,upcNo,suspended,unit1',
                ],
            ]);

            $body = json_decode($response->getBody()->getContents(), true);

            if (!($body['s'] ?? false)) {
                Log::warning('Accurate getProduct failed', ['itemNo' => $itemNo, 'response' => $body]);
                return null;
            }

            return $body['d'] ?? null;

        } catch (GuzzleException $e) {
            Log::error('Accurate API error on getProduct', [
                'itemNo' => $itemNo,
                'error'  => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Ambil detail Supplier (Vendor) dari Accurate.
     *
     * Endpoint : GET /accurate/api/vendor/detail.do?vendorNo={vendorNo}&fields=...
     *
     * Struktur response (d):
     *   d.id           — Accurate vendor ID (integer) → accurate_supplier_id di WMS
     *   d.vendorNo     — nomor vendor, e.g. "V.00001"
     *   d.name         — nama supplier, e.g. "CV ABC"
     *   d.suspended    — true = nonaktif → is_active = 0
     *   d.category     — { id, name } kategori vendor di Accurate
     */
    public function getSupplier(string $vendorNo): ?array
    {
        try {
            $response = $this->client->get('/accurate/api/vendor/detail.do', [
                'query' => [
                    'vendorNo' => $vendorNo,
                    'fields'   => 'id,vendorNo,name,suspended,category',
                ],
            ]);

            $body = json_decode($response->getBody()->getContents(), true);

            if (!($body['s'] ?? false)) {
                Log::warning('Accurate getSupplier failed', ['vendorNo' => $vendorNo, 'response' => $body]);
                return null;
            }

            return $body['d'] ?? null;

        } catch (GuzzleException $e) {
            Log::error('Accurate API error on getSupplier', [
                'vendorNo' => $vendorNo,
                'error'    => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Ambil detail Item Adjustment dari Accurate.
     *
     * Endpoint : GET /accurate/api/item-adjustment/detail.do?id={id}&fields=...
     *
     * Struktur response (d):
     *   d.id                          — Item Adjustment ID
     *   d.number                      — nomor IA, e.g. "IA.2026.06.00001"
     *   d.approvalStatus              — "APPROVED" | "PENDING" | dst.
     *   d.transDate                   — "06/06/2026"
     *   d.detailItem[].itemId         — Accurate product ID
     *   d.detailItem[].item.no        — SKU produk
     *   d.detailItem[].item.name      — nama produk
     *   d.detailItem[].quantity       — jumlah yang disesuaikan
     *   d.detailItem[].itemAdjustmentType — "ADJUSTMENT_OUT" | "ADJUSTMENT_IN"
     *   d.detailItem[].unitCost       — harga satuan
     *   d.detailItem[].warehouseId    — ID gudang di Accurate
     *   d.detailItem[].warehouse.name — nama gudang di Accurate
     */
    public function getItemAdjustment(int $itemAdjustmentId): ?array
    {
        try {
            $response = $this->client->get('/accurate/api/item-adjustment/detail.do', [
                'query' => [
                    'id'     => $itemAdjustmentId,
                    'fields' => 'id,number,approvalStatus,transDate,detailItem',
                ],
            ]);

            $body = json_decode($response->getBody()->getContents(), true);

            if (!($body['s'] ?? false)) {
                Log::warning('Accurate getItemAdjustment failed', [
                    'itemAdjustmentId' => $itemAdjustmentId,
                    'response'         => $body,
                ]);
                return null;
            }

            return $body['d'] ?? null;

        } catch (GuzzleException $e) {
            Log::error('Accurate API error on getItemAdjustment', [
                'itemAdjustmentId' => $itemAdjustmentId,
                'error'            => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Ambil detail Receive Item (Penerimaan Barang) dari Accurate.
     *
     * Endpoint : GET /accurate/api/receive-item/detail.do?number={number}&fields=...
     *
     * Dipanggil saat webhook RECEIPT masuk (accurate.receipt.approved/rejected).
     *
     * Struktur response (d):
     *   d.id                           — Receive Item ID (integer)
     *   d.number                       — nomor RI, e.g. "RI.2026.06.00001"
     *   d.status                       — "RECEIVED" | dst.
     *   d.approvalStatus               — "APPROVED" | "REJECTED" | "PENDING"
     *   d.transDate                    — "06/06/2026"
     *   d.shipDate                     — "05/06/2026"
     *   d.vendor                       — { id, vendorNo, name, ... }
     *   d.detailItem[].item.no         — SKU produk, e.g. "01TE02000RW"
     *   d.detailItem[].item.id         — Accurate item ID (integer)
     *   d.detailItem[].item.name       — nama produk
     *   d.detailItem[].quantity        — jumlah yang diterima
     *   d.detailItem[].itemUnit.name   — satuan, e.g. "BUTIR"
     *   d.detailItem[].unitPrice       — harga satuan
     *   d.detailItem[].warehouse.name  — nama gudang di Accurate
     *   d.detailItem[].purchaseOrderId — Accurate PO ID (integer)
     *   d.detailItem[].purchaseOrder   — { id, number } — PO yang terkait
     */
    public function getReceiveItem(string $receiptNumber): ?array
    {
        try {
            $response = $this->client->get('/accurate/api/receive-item/detail.do', [
                'query' => [
                    'number' => $receiptNumber,
                    'fields' => 'id,number,status,approvalStatus,transDate,shipDate,vendor,detailItem',
                ],
            ]);

            $body = json_decode($response->getBody()->getContents(), true);

            if (!($body['s'] ?? false)) {
                Log::warning('Accurate getReceiveItem failed', [
                    'receiptNumber' => $receiptNumber,
                    'response'      => $body,
                ]);
                return null;
            }

            return $body['d'] ?? null;

        } catch (GuzzleException $e) {
            Log::error('Accurate API error on getReceiveItem', [
                'receiptNumber' => $receiptNumber,
                'error'         => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Ambil detail Purchase Order dari Accurate berdasarkan ID (integer).
     *
     * Endpoint : GET /accurate/api/purchase-order/detail.do?id={id}&fields=...
     *
     * Struktur response (d):
     *   d.id             — PO id (integer)
     *   d.number         — PO number, e.g. "PO.2026.06.00001"
     *   d.status         — "ONPROCESS" | "CLOSED" | dst.
     *   d.approvalStatus — "APPROVED" | "PENDING" | dst.
     *   d.vendor         — { id, name, vendorNo, ... }
     *   d.detailItem[]   — line item: { itemId, item.no, item.name, quantity, remainingQuantity, unitPrice, itemUnit.name }
     */
    public function getPurchaseOrder(int $purchaseOrderId): ?array
    {
        try {
            $response = $this->client->get('/accurate/api/purchase-order/detail.do', [
                'query' => [
                    'id'     => $purchaseOrderId,
                    'fields' => 'id,number,status,approvalStatus,vendor,detailItem',
                ],
            ]);

            $body = json_decode($response->getBody()->getContents(), true);

            if (!($body['s'] ?? false)) {
                Log::warning('Accurate getPurchaseOrder failed', [
                    'purchaseOrderId' => $purchaseOrderId,
                    'response'        => $body,
                ]);
                return null;
            }

            return $body['d'] ?? null;

        } catch (GuzzleException $e) {
            Log::error('Accurate API error on getPurchaseOrder', [
                'purchaseOrderId' => $purchaseOrderId,
                'error'           => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Ambil daftar Purchase Order approved dari Accurate (untuk dropdown inbound).
     *
     * Endpoint : GET /accurate/api/purchase-order/list.do
     *            ?fields=id,status,vendor,number,shipDate,transDate
     *            &approvalStatusFilter=["APPROVED"]
     *            &sp.page={page}&sp.pageSize={pageSize}
     *            &keywords={keywords}   (opsional — cari nomor PO atau nama vendor)
     *
     * Return: ['data' => [...], 'pagination' => ['page' => ..., 'pageCount' => ...]]
     */
    public function getPurchaseOrderList(int $page = 1, int $pageSize = 20, string $keywords = ''): array
    {
        try {
            $query = [
                'fields'               => 'id,status,vendor,number,shipDate,transDate',
                'approvalStatusFilter' => json_encode(['APPROVED']),
                'sp.page'              => $page,
                'sp.pageSize'          => $pageSize,
            ];

            if ($keywords !== '') {
                $query['keywords'] = $keywords;
            }

            $response = $this->client->get('/accurate/api/purchase-order/list.do', [
                'query' => $query,
            ]);

            $body = json_decode($response->getBody()->getContents(), true);

            if (!($body['s'] ?? false)) {
                Log::warning('Accurate getPurchaseOrderList failed', ['page' => $page, 'response' => $body]);
                return ['data' => [], 'pagination' => []];
            }

            return [
                'data'       => $body['d'] ?? [],
                'pagination' => [
                    'page'      => $body['sp']['page']      ?? $page,
                    'pageSize'  => $body['sp']['pageSize']  ?? $pageSize,
                    'pageCount' => $body['sp']['pageCount'] ?? 1,
                    'rowCount'  => $body['sp']['rowCount']  ?? 0,
                ],
            ];

        } catch (GuzzleException $e) {
            Log::error('Accurate API error on getPurchaseOrderList', [
                'page'     => $page,
                'keywords' => $keywords,
                'error'    => $e->getMessage(),
            ]);
            return ['data' => [], 'pagination' => []];
        }
    }

    /**
     * Ambil detail Purchase Order dari Accurate berdasarkan nomor PO (string).
     * Digunakan saat operator memilih PO dari dropdown untuk pre-populate form QC.
     *
     * Endpoint : GET /accurate/api/purchase-order/detail.do?number={number}&fields=...
     *
     * Struktur response (d):
     *   d.id                              — PO id (integer)
     *   d.number                          — e.g. "PO.2025.001"
     *   d.transDate                       — tanggal PO
     *   d.shipDate                        — estimasi tanggal tiba
     *   d.vendor                          — { id, name, vendorNo }
     *   d.detailItem[].itemId             — Accurate item ID
     *   d.detailItem[].item.no            — SKU → cocokkan ke products.sku
     *   d.detailItem[].item.name          — nama produk
     *   d.detailItem[].detailName         — nama kustom di PO (nullable)
     *   d.detailItem[].quantity           — qty PO
     *   d.detailItem[].remainingQuantity  — sisa qty yang belum diterima
     *   d.detailItem[].closed             — true = skip item ini
     *   d.detailItem[].itemUnit.name      — satuan
     */
    public function getPurchaseOrderByNumber(string $number): ?array
    {
        try {
            $response = $this->client->get('/accurate/api/purchase-order/detail.do', [
                'query' => [
                    'number' => $number,
                    'fields' => 'id,number,transDate,shipDate,vendor,detailItem',
                ],
            ]);

            $body = json_decode($response->getBody()->getContents(), true);

            if (!($body['s'] ?? false)) {
                Log::warning('Accurate getPurchaseOrderByNumber failed', [
                    'number'   => $number,
                    'response' => $body,
                ]);
                return null;
            }

            return $body['d'] ?? null;

        } catch (GuzzleException $e) {
            Log::error('Accurate API error on getPurchaseOrderByNumber', [
                'number' => $number,
                'error'  => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Submit Item Adjustment (Stock Adjustment) ke Accurate.
     * Dipakai untuk mencatat waste BS sort H+1 per zona per hari.
     * 1 call = 1 zona = 1 dokumen Stock Adjustment di Accurate.
     *
     * @param  array   $lines               [['accurate_product_id' => ..., 'qty_wasted' => ...], ...]
     * @param  string  $date                Format: "d/m/Y" sesuai Accurate (misal "09/06/2026")
     * @param  string  $desc                Keterangan dokumen (misal "BS Sort H+1 — Zona RM — 2026-06-09")
     * @param  string  $accurateWarehouseId ID gudang di Accurate
     * @return array|null                   ['id' => ..., 'number' => ...] atau null jika gagal
     */
    public function submitItemAdjustment(
        array  $lines,
        string $date,
        string $desc,
        string $accurateWarehouseId
    ): ?array {
        $detailItem = array_map(function ($line) use ($accurateWarehouseId) {
            return [
                'item'               => ['id' => $line['accurate_product_id']],
                'quantity'           => $line['qty_wasted'],
                'itemAdjustmentType' => 'ADJUSTMENT_OUT',
                'warehouse'          => ['id' => $accurateWarehouseId],
            ];
        }, $lines);

        try {
            $response = $this->client->post('/accurate/api/item-adjustment/save.do', [
                'json' => [
                    'transDate'   => $date,
                    'description' => $desc,
                    'detailItem'  => $detailItem,
                ],
            ]);

            $body = json_decode($response->getBody()->getContents(), true);

            if (!($body['s'] ?? false)) {
                Log::warning('Accurate submitItemAdjustment failed', ['response' => $body]);
                return null;
            }

            return $body['d'] ?? null;

        } catch (GuzzleException $e) {
            Log::error('Accurate API error on submitItemAdjustment', ['error' => $e->getMessage()]);
            return null;
        }
    }

}
