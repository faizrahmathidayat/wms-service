<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Konfigurasi kapasitas produksi per gudang.
 * Source: TDD v7 — "CapacityConfigSeeder — Konfigurasi awal per gudang: off_calc_time = 07:00"
 *
 * PERHATIAN:
 *   machine_capacity_per_shift dan packing_capacity_per_day diisi 0 (default migration).
 *   Nilai aktual harus diisi oleh admin/supervisor setelah go-live sesuai kondisi fisik gudang.
 *   off_calc_time = 07:00 sesuai TDD v7 (OFFFeasibilityCalcJob berjalan pukul 07:00 WIB).
 */
class CapacityConfigSeeder extends Seeder
{
    public function run()
    {
        $warehouseCodes = ['CIKOKOL', 'KARAWACI'];

        foreach ($warehouseCodes as $code) {
            $warehouseId = DB::table('warehouses')->where('code', $code)->value('id');

            if (!$warehouseId) {
                $this->command->warn("Warehouse '{$code}' tidak ditemukan.");
                continue;
            }

            DB::table('capacity_configs')->updateOrInsert(
                ['warehouse_id' => $warehouseId],
                [
                    'warehouse_id'                => $warehouseId,
                    'machine_capacity_per_shift'  => 0,  // wajib diisi admin setelah go-live
                    'packing_capacity_per_day'    => 0,  // wajib diisi admin setelah go-live
                    'off_calc_time'               => '07:00:00',
                    'created_at'                  => now(),
                    'updated_at'                  => now(),
                ]
            );
        }

        $this->command->info('Seeded capacity config untuk CIKOKOL & KARAWACI (off_calc_time=07:00).');
        $this->command->warn('PERHATIAN: machine_capacity_per_shift & packing_capacity_per_day masih 0 — update manual setelah go-live.');
    }
}
