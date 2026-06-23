<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * QC Parameter per produk telur.
 * Source: PRD WMS v7 — "Form QC Digital per Jenis Telur"
 *
 * 4 grup parameter dari PRD:
 *   Negeri & Omega  → cangkang cokelat,        50–80gr (curah) / 60–70gr (butir), kondisi isi normal
 *   Arab & Kampung  → cangkang putih/cream,     40–50gr,                           bentuk fisik normal, tidak retak
 *   Bebek / Asin    → cangkang biru,            min. diameter 4cm,                 keras, tidak bau (+ spesifik per varian)
 *   Puyuh           → cangkang berbintik,       min. 10gr,                         bercak normal, tidak abnormal
 *
 * Setiap produk mendapat 3 baris di tabel qc_parameters:
 *   sequence 1 → warna_cangkang
 *   sequence 2 → gramasi
 *   sequence 3 → kondisi_fisik
 */
class QcParameterSeeder extends Seeder
{
    public function run(): void
    {
        $groups = [

            // ── Negeri & Omega ────────────────────────────────────────────────
            // SKU: 01TE02000RW (Omega BTR), 01TE03000RW (Omega KG),
            //      01TE04000RW (Negeri Kuning BTR), 01TE05000RW (Negeri Kuning KG)
            'negeri_omega' => [
                'skus'   => ['01TE02000RW', '01TE03000RW', '01TE04000RW', '01TE05000RW'],
                'params' => [
                    [
                        'parameter_key' => 'warna_cangkang',
                        'label'         => 'Warna Cangkang',
                        'standard'      => 'Cokelat',
                        'sequence'      => 1,
                    ],
                    [
                        'parameter_key' => 'gramasi',
                        'label'         => 'Gramasi',
                        'standard'      => '50–80gr (curah) / 60–70gr (butir)',
                        'sequence'      => 2,
                    ],
                    [
                        'parameter_key' => 'kondisi_fisik',
                        'label'         => 'Kondisi Fisik',
                        'standard'      => 'Kondisi isi normal',
                        'sequence'      => 3,
                    ],
                ],
            ],

            // ── Arab & Kampung ────────────────────────────────────────────────
            // SKU: 01TE06000RW (Arab), 01TE07000RW (Kampung)
            'arab_kampung' => [
                'skus'   => ['01TE06000RW', '01TE07000RW'],
                'params' => [
                    [
                        'parameter_key' => 'warna_cangkang',
                        'label'         => 'Warna Cangkang',
                        'standard'      => 'Putih/Cream',
                        'sequence'      => 1,
                    ],
                    [
                        'parameter_key' => 'gramasi',
                        'label'         => 'Gramasi',
                        'standard'      => '40–50gr',
                        'sequence'      => 2,
                    ],
                    [
                        'parameter_key' => 'kondisi_fisik',
                        'label'         => 'Kondisi Fisik',
                        'standard'      => 'Bentuk fisik normal, tidak retak',
                        'sequence'      => 3,
                    ],
                ],
            ],

            // ── Bebek Tawar ───────────────────────────────────────────────────
            // SKU: 01TE08000RW (Orange), 01TE11000RW (Merah Udang)
            'bebek_tawar' => [
                'skus'   => ['01TE08000RW', '01TE11000RW'],
                'params' => [
                    [
                        'parameter_key' => 'warna_cangkang',
                        'label'         => 'Warna Cangkang',
                        'standard'      => 'Biru',
                        'sequence'      => 1,
                    ],
                    [
                        'parameter_key' => 'gramasi',
                        'label'         => 'Gramasi',
                        'standard'      => 'Min. diameter 4cm',
                        'sequence'      => 2,
                    ],
                    [
                        'parameter_key' => 'kondisi_fisik',
                        'label'         => 'Kondisi Fisik',
                        'standard'      => 'Cangkang keras, tidak bau',
                        'sequence'      => 3,
                    ],
                ],
            ],

            // ── Asin Mentah ───────────────────────────────────────────────────
            // SKU: 01TE09000RW (Orange), 01TE12000RW (Merah Udang)
            'asin_mentah' => [
                'skus'   => ['01TE09000RW', '01TE12000RW'],
                'params' => [
                    [
                        'parameter_key' => 'warna_cangkang',
                        'label'         => 'Warna Cangkang',
                        'standard'      => 'Biru',
                        'sequence'      => 1,
                    ],
                    [
                        'parameter_key' => 'gramasi',
                        'label'         => 'Gramasi',
                        'standard'      => 'Min. diameter 4cm',
                        'sequence'      => 2,
                    ],
                    [
                        'parameter_key' => 'kondisi_fisik',
                        'label'         => 'Kondisi Fisik',
                        'standard'      => 'Cangkang keras, tidak retak, tidak bau',
                        'sequence'      => 3,
                    ],
                ],
            ],

            // ── Asin Matang ───────────────────────────────────────────────────
            // SKU: 01TE10000RW (Orange), 01TE13000RW (Merah Udang)
            'asin_matang' => [
                'skus'   => ['01TE10000RW', '01TE13000RW'],
                'params' => [
                    [
                        'parameter_key' => 'warna_cangkang',
                        'label'         => 'Warna Cangkang',
                        'standard'      => 'Biru',
                        'sequence'      => 1,
                    ],
                    [
                        'parameter_key' => 'gramasi',
                        'label'         => 'Gramasi',
                        'standard'      => 'Min. diameter 4cm',
                        'sequence'      => 2,
                    ],
                    [
                        'parameter_key' => 'kondisi_fisik',
                        'label'         => 'Kondisi Fisik',
                        'standard'      => 'Cangkang keras, tidak berjamur, tidak bau. Kematangan optimal',
                        'sequence'      => 3,
                    ],
                ],
            ],

            // ── Puyuh ─────────────────────────────────────────────────────────
            // SKU: 01TE14000RW
            'puyuh' => [
                'skus'   => ['01TE14000RW'],
                'params' => [
                    [
                        'parameter_key' => 'warna_cangkang',
                        'label'         => 'Warna Cangkang',
                        'standard'      => 'Berbintik cokelat/hitam',
                        'sequence'      => 1,
                    ],
                    [
                        'parameter_key' => 'gramasi',
                        'label'         => 'Gramasi',
                        'standard'      => 'Min. 10gr',
                        'sequence'      => 2,
                    ],
                    [
                        'parameter_key' => 'kondisi_fisik',
                        'label'         => 'Kondisi Fisik',
                        'standard'      => 'Bercak normal, tidak abnormal',
                        'sequence'      => 3,
                    ],
                ],
            ],

        ];

        $inserted = 0;
        $skipped  = 0;

        foreach ($groups as $groupName => $group) {
            foreach ($group['skus'] as $sku) {
                $productId = DB::table('products')->where('sku', $sku)->value('id');

                if (!$productId) {
                    $this->command->warn("  [skip] Produk '{$sku}' tidak ditemukan — jalankan ProductSeeder lebih dulu.");
                    $skipped++;
                    continue;
                }

                foreach ($group['params'] as $param) {
                    DB::table('qc_parameters')->updateOrInsert(
                        [
                            'product_id'    => $productId,
                            'parameter_key' => $param['parameter_key'],
                        ],
                        [
                            'label'      => $param['label'],
                            'standard'   => $param['standard'],
                            'sequence'   => $param['sequence'],
                            'updated_at' => now(),
                            'created_at' => now(),
                        ]
                    );
                    $inserted++;
                }
            }
        }

        $this->command->info("QcParameterSeeder: {$inserted} parameter di-upsert, {$skipped} produk diskip.");
    }
}
