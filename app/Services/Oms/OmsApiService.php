<?php

namespace App\Services\Oms;

use App\Data\Off\SoDetailData;
use App\Data\Off\SoItemData;
use App\Exceptions\OmsApiException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OmsApiService implements OmsApiServiceInterface
{
    /** @var string */
    private $baseUrl;
    /** @var string */
    private $secret;

    public function __construct()
    {
        $this->baseUrl = config('services.oms.base_url');
        $this->secret  = config('services.oms.secret');
    }

    /**
     * Build HMAC signature header for outgoing OMS requests.
     * OMS middleware verifies: sha256=hash_hmac('sha256', body, WMS_SECRET)
     */
    private function hmacSignature(string $body = ''): string
    {
        return 'sha256=' . hash_hmac('sha256', $body, $this->secret);
    }

    public function listSalesOrders(array $filters = []): array
    {
        // GET — body kosong, sign empty string
        $response = Http::withHeaders([
                'X-Webhook-Signature' => $this->hmacSignature(''),
            ])
            ->timeout(10)
            ->get("{$this->baseUrl}/webhooks/wms/sales-orders/list-sales-order", $filters);

        if (!$response->successful()) {
            Log::error('OMS listSalesOrders failed', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);
            throw new OmsApiException(
                "OMS API error listSalesOrders: HTTP {$response->status()}"
            );
        }

        // OMS returns full Laravel paginator inside 'data' key.
        // Return as-is so WMS can forward pagination metadata to FE.
        return $response->json('data', []);
    }

    public function getSoDetail(string $omsSOId): SoDetailData
    {
        // GET — body kosong, sign empty string
        $response = Http::withHeaders([
                'X-Webhook-Signature' => $this->hmacSignature(''),
            ])
            ->timeout(10)
            ->get("{$this->baseUrl}/webhooks/wms/sales-orders/detail-sales-order/{$omsSOId}");

        if (!$response->successful()) {
            Log::error('OMS getSoDetail failed', [
                'oms_so_id' => $omsSOId,
                'status'    => $response->status(),
                'body'      => $response->body(),
            ]);
            throw new OmsApiException(
                "OMS API error for SO {$omsSOId}: HTTP {$response->status()}"
            );
        }

        $data = $response->json('data', []);

        $items = array_map(function ($item) {
            return new SoItemData(
                (int)   ($item['product_id']      ?? 0),
                (int)   ($item['qty_ordered']     ?? 0),
                (float) ($item['price']           ?? 0),
                (float) ($item['amount']          ?? 0),
                (float) ($item['tax_value']       ?? 0),
                (float) ($item['tax_amount']      ?? 0),
                (float) ($item['discount_value']  ?? 0),
                (float) ($item['discount_amount'] ?? 0),
                (float) ($item['total']           ?? 0)
            );
        }, $data['items'] ?? []);

        return new SoDetailData(
            (string) ($data['id']             ?? $omsSOId),
            (int)    ($data['customer_id']    ?? 0),
            (float)  ($data['amount']         ?? 0),
            $data['voucher_type']             ?? null,
            $data['voucher_code']             ?? null,
            isset($data['voucher_value']) ? (float) $data['voucher_value'] : null,
            (float) ($data['voucher_amount']  ?? 0),
            (float) ($data['shipping_cost']   ?? 0),
            (float) ($data['total']           ?? 0),
            $items
        );
    }

    public function listGroupCustomers(array $filters = []): array
    {
        $response = Http::withHeaders([
                'X-Webhook-Signature' => $this->hmacSignature(''),
            ])
            ->timeout(10)
            ->get("{$this->baseUrl}/webhooks/wms/group-customers", $filters);

        if (!$response->successful()) {
            Log::error('OMS listGroupCustomers failed', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);
            throw new OmsApiException(
                "OMS API error listGroupCustomers: HTTP {$response->status()}"
            );
        }

        return $response->json('data', []);
    }

    public function listMitraTypes(array $filters = []): array
    {
        $response = Http::withHeaders([
                'X-Webhook-Signature' => $this->hmacSignature(''),
            ])
            ->timeout(10)
            ->get("{$this->baseUrl}/webhooks/wms/mitra-types", $filters);

        if (!$response->successful()) {
            Log::error('OMS listMitraTypes failed', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);
            throw new OmsApiException(
                "OMS API error listMitraTypes: HTTP {$response->status()}"
            );
        }

        return $response->json('data', []);
    }

    public function updateStatusOff(string $omsSOId, array $payload): void
    {
        // PATCH — punya body JSON; HMAC harus sign raw JSON body yang dikirim,
        // supaya hash_hmac di OMS ($request->getContent()) menghasilkan nilai yang sama.
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $response = Http::withHeaders([
                'X-Webhook-Signature' => $this->hmacSignature($body),
                'Content-Type'        => 'application/json',
            ])
            ->timeout(10)
            ->withBody($body, 'application/json')
            ->patch("{$this->baseUrl}/webhooks/wms/sales-orders/update-status-off/{$omsSOId}");

        if (!$response->successful()) {
            Log::error('OMS updateStatusOff failed', [
                'oms_so_id' => $omsSOId,
                'payload'   => $payload,
                'status'    => $response->status(),
                'body'      => $response->body(),
            ]);
            throw new OmsApiException(
                "OMS API error updateStatusOff {$omsSOId}: HTTP {$response->status()}"
            );
        }
    }
}
