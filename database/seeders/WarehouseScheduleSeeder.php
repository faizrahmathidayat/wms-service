<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Jadwal penerimaan barang per gudang.
 * Source: TDD v7 — "WarehouseScheduleSeeder (BARU v7)"
 *
 * "Cikokol: Sen-Jum 08:00-14:00, Sab 08:00-12:00."
 * "Karawaci: referensi saja, tidak di-enforce ketat."
 *
 * day_of_week: 0=Minggu, 1=Senin, 2=Selasa, 3=Rabu, 4=Kamis, 5=Jumat, 6=Sabtu
 *
 * is_enforced:
 *   1 = sistem MEMBLOKIR penerimaan di luar jadwal (Cikokol)
 *       override butuh alasan + otorisasi Supervisor
 *   0 = jadwal hanya sebagai REFERENSI, tidak diblokir oleh sistem (Karawaci)
 */
class WarehouseScheduleSeeder extends Seeder
{
    public function run()
    {
        $schedules = [

            // ─── CIKOKOL — Di-enforce ketat ─────────────────────────────────
            // Senin–Jumat: 08:00–14:00
            // Sabtu: 08:00–12:00
            // Minggu: tidak ada jadwal = tidak ada penerimaan
            'CIKOKOL' => [
                ['day_of_week' => 1, 'open_time' => '08:00:00', 'close_time' => '14:00:00', 'is_enforced' => 1], // Senin
                ['day_of_week' => 2, 'open_time' => '08:00:00', 'close_time' => '14:00:00', 'is_enforced' => 1], // Selasa
                ['day_of_week' => 3, 'open_time' => '08:00:00', 'close_time' => '14:00:00', 'is_enforced' => 1], // Rabu
                ['day_of_week' => 4, 'open_time' => '08:00:00', 'close_time' => '14:00:00', 'is_enforced' => 1], // Kamis
                ['day_of_week' => 5, 'open_time' => '08:00:00', 'close_time' => '14:00:00', 'is_enforced' => 1], // Jumat
                ['day_of_week' => 6, 'open_time' => '08:00:00', 'close_time' => '12:00:00', 'is_enforced' => 1], // Sabtu
            ],

            // ─── KARAWACI — Referensi saja, tidak di-enforce ────────────────
            // Senin–Sabtu: 06:00–22:00 (operasional panjang)
            // is_enforced = 0: sistem tidak memblokir penerimaan di luar jam ini
            'KARAWACI' => [
                ['day_of_week' => 1, 'open_time' => '06:00:00', 'close_time' => '22:00:00', 'is_enforced' => 0], // Senin
                ['day_of_week' => 2, 'open_time' => '06:00:00', 'close_time' => '22:00:00', 'is_enforced' => 0], // Selasa
                ['day_of_week' => 3, 'open_time' => '06:00:00', 'close_time' => '22:00:00', 'is_enforced' => 0], // Rabu
                ['day_of_week' => 4, 'open_time' => '06:00:00', 'close_time' => '22:00:00', 'is_enforced' => 0], // Kamis
                ['day_of_week' => 5, 'open_time' => '06:00:00', 'close_time' => '22:00:00', 'is_enforced' => 0], // Jumat
                ['day_of_week' => 6, 'open_time' => '06:00:00', 'close_time' => '22:00:00', 'is_enforced' => 0], // Sabtu
            ],

        ];

        foreach ($schedules as $warehouseCode => $days) {
            $warehouseId = DB::table('warehouses')->where('code', $warehouseCode)->value('id');

            if (!$warehouseId) {
                $this->command->warn("Warehouse '{$warehouseCode}' tidak ditemukan.");
                continue;
            }

            foreach ($days as $day) {
                DB::table('warehouse_schedules')->updateOrInsert(
                    [
                        'warehouse_id' => $warehouseId,
                        'day_of_week'  => $day['day_of_week'],
                    ],
                    array_merge($day, [
                        'warehouse_id' => $warehouseId,
                        'created_at'   => now(),
                        'updated_at'   => now(),
                    ])
                );
            }

            $this->command->info("Seeded " . count($days) . " jadwal untuk gudang {$warehouseCode}.");
        }
    }
}
