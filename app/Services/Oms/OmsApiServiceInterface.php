<?php

namespace App\Services\Oms;

use App\Data\Off\SoDetailData;

interface OmsApiServiceInterface
{
    /**
     * GET /webhooks/wms/sales-orders/list-sales-order
     */
    public function listSalesOrders(array $filters = []): array;

    /**
     * GET /webhooks/wms/sales-orders/detail-sales-order/{code}
     */
    public function getSoDetail(string $omsSOId): SoDetailData;

    /**
     * PATCH /webhooks/wms/sales-orders/update-status-off/{code}
     */
    public function updateStatusOff(string $omsSOId, array $payload): void;

    /**
     * GET /webhooks/wms/group-customers
     */
    public function listGroupCustomers(array $filters = []): array;

    /**
     * GET /webhooks/wms/mitra-types
     */
    public function listMitraTypes(array $filters = []): array;
}
