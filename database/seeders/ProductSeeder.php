<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * 13 Produk Telur — PT Golden Mom Indonesia
 * Source:
 *   - docs/MASTER PRODUCT WMS SEEDER.csv → sku, accurate_id, name
 *   - TDD v7 tabel "Seeder Konfigurasi Umur Telur" → age config
 *   - Migration create_products_table → ENUM rules (category, unit)
 *
 * ┌─────────────────────────────────────────────────────────────────────────┐
 * │  category ENUM : telur_segar | telur_asin | sayur | buah | grocery     │
 * │                  | frozen                                               │
 * │  unit ENUM     : butir | kg | tray | pack | pcs                        │
 * │                                                                         │
 * │  age_mechanism : "mundur" = hitung MUNDUR -1/hari (segar/matang)       │
 * │                  "maju"   = hitung MAJU   +1/hari (asin dalam proses)  │
 * │  freshness_score   : batas BAWAH layak kirim (kirim hanya jika > FS)  │
 * │  notify_threshold_age  : nilai umur trigger notifikasi sistem          │
 * │  conversion_reminder_age : trigger reminder Bebek Tawar → Asin Mentah │
 * │  steam_reminder_age  : trigger reminder kukus Asin Mentah → Matang    │
 * │                                                                         │
 * │  code  : kode pendek untuk UI (maks 20 char), contoh: NEG, OMG         │
 * │  color : hex warna dot produk di UI, contoh: #C8860A                   │
 * └─────────────────────────────────────────────────────────────────────────┘
 *
 * accurate_product_id = itemId Accurate (integer) sesuai master product CSV.
 *
 * Produk KG (01TE03000RW, 01TE05000RW):
 *   Telur fisik sama dengan varian BUTIR, unit berbeda (dijual per kg curah).
 *   Age config identik dengan varian BUTIR-nya.
 */
class ProductSeeder extends Seeder
{
    public function run()
    {
        // ─── CONFIG ROW 1 (TDD v7) ─────────────────────────────────────────
        // Berlaku untuk: Omega, Negeri, Arab, Kampung, Puyuh, Bebek Tawar Orange
        // Mundur dari U24 → kirim hanya jika current_age > 15 → notif di U17
        $configRow1 = [
            'age_mechanism'           => 'mundur',
            'age_start'               => 24,
            'freshness_score'         => 15,
            'notify_threshold_age'    => 17,
            'conversion_reminder_age' => null,
            'steam_reminder_age'      => null,
        ];

        $products = [

            // ─── TELUR OMEGA 3 ────────────────────────────────────────────
            array_merge($configRow1, [
                'accurate_product_id' => '1053',
                'sku'                 => '01TE02000RW',
                'code'                => 'OMG',
                'color'               => '#D4A217',
                'name'                => 'TELUR OMEGA 3 (BTR)',
                'category'            => 'telur_segar',
                'unit'                => 'butir',
                'barcode'             => null,
                'is_active'           => 1,
            ]),

            array_merge($configRow1, [
                'accurate_product_id' => '1060',
                'sku'                 => '01TE03000RW',
                'code'                => 'OM3K',
                'color'               => '#D4A217',
                'name'                => 'TELUR OMEGA 3 (KG)',
                'category'            => 'telur_segar',
                'unit'                => 'kg',
                'barcode'             => null,
                'is_active'           => 1,
            ]),

            // ─── TELUR NEGERI KUNING ──────────────────────────────────────
            array_merge($configRow1, [
                'accurate_product_id' => '1052',
                'sku'                 => '01TE04000RW',
                'code'                => 'NEG',
                'color'               => '#C8860A',
                'name'                => 'TELUR NEGERI KUNING (BTR)',
                'category'            => 'telur_segar',
                'unit'                => 'butir',
                'barcode'             => null,
                'is_active'           => 1,
            ]),

            array_merge($configRow1, [
                'accurate_product_id' => '1059',
                'sku'                 => '01TE05000RW',
                'code'                => 'NGK',
                'color'               => '#C8860A',
                'name'                => 'TELUR NEGERI KUNING (KG)',
                'category'            => 'telur_segar',
                'unit'                => 'kg',
                'barcode'             => null,
                'is_active'           => 1,
            ]),

            // ─── TELUR ARAB ───────────────────────────────────────────────
            array_merge($configRow1, [
                'accurate_product_id' => '1048',
                'sku'                 => '01TE06000RW',
                'code'                => 'ARB',
                'color'               => '#C4B482',
                'name'                => 'TELUR ARAB',
                'category'            => 'telur_segar',
                'unit'                => 'butir',
                'barcode'             => null,
                'is_active'           => 1,
            ]),

            // ─── TELUR KAMPUNG ────────────────────────────────────────────
            array_merge($configRow1, [
                'accurate_product_id' => '1051',
                'sku'                 => '01TE07000RW',
                'code'                => 'KMP',
                'color'               => '#7AAF4E',
                'name'                => 'TELUR KAMPUNG',
                'category'            => 'telur_segar',
                'unit'                => 'butir',
                'barcode'             => null,
                'is_active'           => 1,
            ]),

            // ─── TELUR BEBEK TAWAR ORANGE ─────────────────────────────────
            array_merge($configRow1, [
                'accurate_product_id' => '1050',
                'sku'                 => '01TE08000RW',
                'code'                => 'ASN',
                'color'               => '#E5681A',
                'name'                => 'TELUR BEBEK TAWAR ORANGE',
                'category'            => 'telur_segar',
                'unit'                => 'butir',
                'barcode'             => null,
                'is_active'           => 1,
            ]),

            // ─── TELUR ASIN MENTAH ORANGE ─────────────────────────────────
            // Row 4 TDD: Maju dari U1, reminder kukus di U18
            [
                'accurate_product_id'     => '2550',
                'sku'                     => '01TE09000RW',
                'code'                    => 'ASNO',
                'color'                   => '#E07A45',
                'name'                    => 'TELUR ASIN MENTAH ORANGE',
                'category'                => 'telur_asin',
                'unit'                    => 'butir',
                'barcode'                 => null,
                'age_mechanism'           => 'maju',
                'age_start'               => 1,
                'freshness_score'         => null,
                'notify_threshold_age'    => null,
                'conversion_reminder_age' => null,
                'steam_reminder_age'      => 18,
                'is_active'               => 1,
            ],

            // ─── TELUR ASIN MATANG ORANGE ─────────────────────────────────
            // Row 6 TDD: Mundur dari U24, kirim hanya jika > 12, notif di U14
            [
                'accurate_product_id'     => '960',
                'sku'                     => '01TE10000RW',
                'code'                    => 'ATGO',
                'color'                   => '#C45A1E',
                'name'                    => 'TELUR ASIN MATANG ORANGE',
                'category'                => 'telur_asin',
                'unit'                    => 'butir',
                'barcode'                 => null,
                'age_mechanism'           => 'mundur',
                'age_start'               => 24,
                'freshness_score'         => 12,
                'notify_threshold_age'    => 14,
                'conversion_reminder_age' => null,
                'steam_reminder_age'      => null,
                'is_active'               => 1,
            ],

            // ─── TELUR BEBEK TAWAR MERAH UDANG ───────────────────────────
            // Row 3 TDD: Mundur dari U24, WAJIB konversi ke Asin Mentah saat U20
            // freshness_score = null (tidak boleh dijual segar, harus dikonversi)
            [
                'accurate_product_id'     => '1049',
                'sku'                     => '01TE11000RW',
                'code'                    => 'BBM',
                'color'                   => '#C0392B',
                'name'                    => 'TELUR BEBEK TAWAR MERAH UDANG',
                'category'                => 'telur_segar',
                'unit'                    => 'butir',
                'barcode'                 => null,
                'age_mechanism'           => 'mundur',
                'age_start'               => 24,
                'freshness_score'         => null,
                'notify_threshold_age'    => null,
                'conversion_reminder_age' => 20,
                'steam_reminder_age'      => null,
                'is_active'               => 1,
            ],

            // ─── TELUR ASIN MENTAH MERAH UDANG ───────────────────────────
            // Row 5 TDD: Maju dari U1, WAJIB kukus di U20
            [
                'accurate_product_id'     => '961',
                'sku'                     => '01TE12000RW',
                'code'                    => 'ASNM',
                'color'                   => '#E04040',
                'name'                    => 'TELUR ASIN MENTAH MERAH UDANG',
                'category'                => 'telur_asin',
                'unit'                    => 'butir',
                'barcode'                 => null,
                'age_mechanism'           => 'maju',
                'age_start'               => 1,
                'freshness_score'         => null,
                'notify_threshold_age'    => null,
                'conversion_reminder_age' => null,
                'steam_reminder_age'      => 20,
                'is_active'               => 1,
            ],

            // ─── TELUR ASIN MATANG MERAH UDANG ───────────────────────────
            // Row 7 TDD: Mundur dari U24, kirim hanya jika > 12, notif di U14
            [
                'accurate_product_id'     => '956',
                'sku'                     => '01TE13000RW',
                'code'                    => 'ATGM',
                'color'                   => '#AA2222',
                'name'                    => 'TELUR ASIN MATANG MERAH UDANG',
                'category'                => 'telur_asin',
                'unit'                    => 'butir',
                'barcode'                 => null,
                'age_mechanism'           => 'mundur',
                'age_start'               => 24,
                'freshness_score'         => 12,
                'notify_threshold_age'    => 14,
                'conversion_reminder_age' => null,
                'steam_reminder_age'      => null,
                'is_active'               => 1,
            ],

            // ─── TELUR PUYUH ──────────────────────────────────────────────
            array_merge($configRow1, [
                'accurate_product_id' => '1055',
                'sku'                 => '01TE14000RW',
                'code'                => 'PYH',
                'color'               => '#7B4F31',
                'name'                => 'TELUR PUYUH',
                'category'            => 'telur_segar',
                'unit'                => 'butir',
                'barcode'             => null,
                'is_active'           => 1,
            ]),

        ];

        foreach ($products as $data) {
            DB::table('products')->updateOrInsert(
                ['sku' => $data['sku']],
                array_merge($data, [
                    'created_at' => now(),
                    'updated_at' => now(),
                ])
            );
        }

        $this->command->info('Seeded 13 produk telur (category & unit sesuai ENUM migration, age config sesuai TDD v7).');
    }
}
