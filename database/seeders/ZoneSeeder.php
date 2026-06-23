<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Zone per gudang.
 * Source: TDD v7 — sequence (1=RM, 2=Mesin, 3=FG, 4=Packing, 5=Loading)
 *
 * Kedua gudang (CIKOKOL & KARAWACI) menggunakan struktur zone yang sama.
 */
class ZoneSeeder extends Seeder
{
    public function run()
    {
        $warehouseCodes = ['CIKOKOL', 'KARAWACI'];

        $zoneDefinitions = [
            ['code' => 'RM',    'name' => 'Gudang Raw Material — Penerimaan Barang', 'sequence' => 1],
            ['code' => 'MESIN', 'name' => 'Produksi Mesin — Cuci & Sortir',          'sequence' => 2],
            ['code' => 'FG',    'name' => 'Gudang Finished Goods',                    'sequence' => 3],
            ['code' => 'PACK',  'name' => 'Produksi Packing',                         'sequence' => 4],
            ['code' => 'LOAD',  'name' => 'Gudang Loading — Ekspedisi',               'sequence' => 5],
        ];

        foreach ($warehouseCodes as $code) {
            $warehouseId = DB::table('warehouses')->where('code', $code)->value('id');

            if (!$warehouseId) {
                $this->command->warn("Warehouse '{$code}' tidak ditemukan. Jalankan WarehouseSeeder lebih dulu.");
                continue;
            }

            foreach ($zoneDefinitions as $zone) {
                DB::table('zones')->updateOrInsert(
                    ['warehouse_id' => $warehouseId, 'code' => $zone['code']],
                    array_merge($zone, [
                        'warehouse_id' => $warehouseId,
                        'is_active'    => 1,
                        'created_at'   => now(),
                        'updated_at'   => now(),
                    ])
                );
            }

            $this->command->info("Seeded 5 zones untuk gudang {$code}.");
        }
    }
}
