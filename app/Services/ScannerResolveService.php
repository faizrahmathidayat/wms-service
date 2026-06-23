<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\Location;
use App\Models\Product;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ScannerResolveService
{
    const CACHE_TTL    = 300;
    const CACHE_PREFIX = 'scanner:resolve:';

    public function resolve(string $barcode): ?array
    {
        // Batch tidak di-cache — effective_remaining berubah setiap handover SENT/CONFIRMED
        $batch = Batch::with(['product', 'location.zone'])
            ->where('code', $barcode)
            ->whereNotIn('status', [
                Batch::STATUS_CONSUMED,
                Batch::STATUS_WASTED,
                Batch::STATUS_REJECTED,
            ])
            ->first();

        if ($batch) {
            return $this->buildBatchResult($batch);
        }

        // Location & Product di-cache — data jarang berubah
        $cacheKey = self::CACHE_PREFIX . md5($barcode);

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($barcode) {
            return $this->lookupStaticBarcode($barcode);
        });
    }

    private function buildBatchResult(Batch $batch): array
    {
        $qtyPhysical = $batch->qty_received - $batch->qty_rejected;

        $alreadySent = (int) DB::table('handover_details as hd')
            ->join('handover_headers as hh', 'hh.id', '=', 'hd.handover_header_id')
            ->where('hd.batch_id', $batch->id)
            ->whereIn('hh.status', ['SENT', 'CONFIRMED'])
            ->sum('hd.qty_sent');

        return [
            'type' => 'batch',
            'data' => [
                'id'                  => $batch->id,
                'code'                => $batch->code,
                'product'             => [
                    'id'   => $batch->product->id,
                    'name' => $batch->product->name,
                    'code' => $batch->product->code,
                ],
                'qty_physical'        => $qtyPhysical,
                'qty_available'       => $batch->qty_available,
                'effective_remaining' => $qtyPhysical - $alreadySent,
                'zona_status'         => $batch->zona_status,
                'current_age'         => $batch->current_age,
                'arrived_at'          => $batch->arrived_at
                    ? $batch->arrived_at->format('Y-m-d')
                    : null,
                'location'            => $batch->location ? [
                    'id'        => $batch->location->id,
                    'code'      => $batch->location->code,
                    'zone_name' => $batch->location->zone
                        ? $batch->location->zone->name
                        : null,
                ] : null,
            ],
        ];
    }

    private function lookupStaticBarcode(string $barcode): ?array
    {
        // 1. Location (pallet QR)
        $location = Location::with('zone')
            ->where('code', $barcode)
            ->where('is_active', true)
            ->first();

        if ($location) {
            return [
                'type' => 'location',
                'data' => [
                    'id'            => $location->id,
                    'code'          => $location->code,
                    'zone'          => [
                        'id'   => $location->zone->id,
                        'name' => $location->zone->name,
                        'code' => $location->zone->code,
                    ],
                    'capacity_unit' => $location->capacity_unit,
                    'current_stock' => $location->current_stock,
                    'is_active'     => $location->is_active,
                ],
            ];
        }

        // 2. Product (barcode dari Accurate)
        $product = Product::where('barcode', $barcode)
            ->where('is_active', true)
            ->first();

        if ($product) {
            return [
                'type' => 'product',
                'data' => [
                    'id'      => $product->id,
                    'name'    => $product->name,
                    'code'    => $product->code,
                    'barcode' => $product->barcode,
                    'unit'    => $product->unit,
                ],
            ];
        }

        return null;
    }
}
