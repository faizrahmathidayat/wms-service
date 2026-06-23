<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Lokasi pallet per gudang.
 * Source: TDD v7 — locations: code (barcode/QR pallet), capacity_unit, current_stock
 *
 * Kode lokasi format: {WH_PREFIX}-{ZONE}-{NO}
 * Kode ini dicetak sebagai label barcode/QR yang ditempel fisik di pallet/rak.
 *
 * Cikokol  → prefix CKL  (Fase 1 — operasional penuh)
 * Karawaci → prefix KRW  (Fase 2 — placeholder awal; dikembangkan saat Fase 2)
 *
 * capacity_unit = jumlah maksimal butir per lokasi.
 */
class LocationSeeder extends Seeder
{
    // Konfigurasi lokasi per gudang per zone
    // [zone_code => [prefix, jumlah_lokasi, kapasitas_per_lokasi]]
    private $config = [
        'CIKOKOL' => [
            'RM'    => ['prefix' => 'CKL-RM',    'count' => 10, 'capacity' => 6000],
            'MESIN' => ['prefix' => 'CKL-MSN',   'count' => 6,  'capacity' => 3000],
            'FG'    => ['prefix' => 'CKL-FG',    'count' => 24, 'capacity' => 9000],
            'PACK'  => ['prefix' => 'CKL-PKG',   'count' => 8,  'capacity' => 3000],
            'LOAD'  => ['prefix' => 'CKL-LD',    'count' => 5,  'capacity' => 15000],
        ],
        'KARAWACI' => [
            'RM'    => ['prefix' => 'KRW-RM',    'count' => 8,  'capacity' => 6000],
            'MESIN' => ['prefix' => 'KRW-MSN',   'count' => 4,  'capacity' => 3000],
            'FG'    => ['prefix' => 'KRW-FG',    'count' => 20, 'capacity' => 9000],
            'PACK'  => ['prefix' => 'KRW-PKG',   'count' => 8,  'capacity' => 3000],
            'LOAD'  => ['prefix' => 'KRW-LD',    'count' => 4,  'capacity' => 15000],
        ],
    ];

    public function run()
    {
        foreach ($this->config as $warehouseCode => $zones) {
            $warehouseId = DB::table('warehouses')->where('code', $warehouseCode)->value('id');

            if (!$warehouseId) {
                $this->command->warn("Warehouse '{$warehouseCode}' tidak ditemukan.");
                continue;
            }

            $totalCreated = 0;

            foreach ($zones as $zoneCode => $def) {
                $zoneId = DB::table('zones')
                    ->where('warehouse_id', $warehouseId)
                    ->where('code', $zoneCode)
                    ->value('id');

                if (!$zoneId) {
                    $this->command->warn("Zone '{$zoneCode}' di {$warehouseCode} tidak ditemukan.");
                    continue;
                }

                for ($i = 1; $i <= $def['count']; $i++) {
                    $code = $def['prefix'] . '-' . str_pad($i, 2, '0', STR_PAD_LEFT);

                    DB::table('locations')->updateOrInsert(
                        ['code' => $code],
                        [
                            'zone_id'       => $zoneId,
                            'code'          => $code,
                            'capacity_unit' => $def['capacity'],
                            'current_stock' => 0,
                            'is_active'     => 1,
                            'created_at'    => now(),
                            'updated_at'    => now(),
                        ]
                    );

                    $totalCreated++;
                }
            }

            $this->command->info("Seeded {$totalCreated} locations untuk gudang {$warehouseCode}.");
        }
    }
}
