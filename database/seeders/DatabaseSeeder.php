<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Urutan seeder penting — setiap seeder bergantung pada seeder sebelumnya.
 *
 * Jalankan semua : php artisan db:seed
 * Satu seeder    : php artisan db:seed --class=ProductSeeder
 * Reset + seed   : php artisan migrate:fresh --seed
 */
class DatabaseSeeder extends Seeder
{
    public function run()
    {
        $this->call([
            WarehouseSeeder::class,         // 1. Gudang: CIKOKOL, KARAWACI
            ZoneSeeder::class,              // 2. Zone per gudang (5 zona)
            LocationSeeder::class,          // 3. Lokasi/pallet per zona
            WarehouseScheduleSeeder::class, // 4. Jadwal penerimaan per gudang (TDD v7 BARU)
            CapacityConfigSeeder::class,    // 5. Konfigurasi kapasitas per gudang
            ProductSeeder::class,           // 6. 196 produk telur (RM + FG + BS)
            QcParameterSeeder::class,       // 7. Parameter QC per produk (PRD v7)
            ProductConversionSeeder::class, // 8. Mapping FG → RM + conversion_factor (untuk OFF FIFO)
        ]);
    }
}
