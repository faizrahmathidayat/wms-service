<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeder gudang PT Golden Mom Indonesia.
 * Source: TDD v7 — "code (CIKOKOL/KARAWACI)"
 *
 * Fase 1  → Cikokol (operasional penuh)
 * Fase 2  → Karawaci (Replenishment Management, picking multi-lokasi)
 */
class WarehouseSeeder extends Seeder
{
    public function run()
    {
        $warehouses = [
            [
                'code'      => 'CIKOKOL',
                'name'      => 'Gudang Cikokol',
                'is_active' => 1,
            ],
            [
                'code'      => 'KARAWACI',
                'name'      => 'Gudang Karawaci',
                'is_active' => 1,
            ],
        ];

        foreach ($warehouses as $data) {
            DB::table('warehouses')->updateOrInsert(
                ['code' => $data['code']],
                array_merge($data, [
                    'created_at' => now(),
                    'updated_at' => now(),
                ])
            );
        }

        $this->command->info('Seeded 2 warehouses: CIKOKOL, KARAWACI.');
    }
}
