<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Mapping FG → RM untuk kalkulasi OFF FIFO.
 * Source: _SELECT_a_PCode_AS_sku_fg...202606231649.csv
 *
 * conversion_factor = jumlah unit RM per 1 unit FG.
 * Contoh: GM TELUR OMEGA 3 ISI 6 → 6 butir TELUR OMEGA 3 (BTR).
 *
 * Catatan:
 * - Produk CORPORATE (suffix CO) tidak ada dalam mapping ini.
 *   Jika SO memiliki produk CO, kalkulasi OFF akan log "no conversion found".
 * - Beberapa produk RAW_MATERIAL juga ada sebagai fg_product_id
 *   (contoh: 01TE10000RW → 01TE09000RW) untuk merepresentasikan
 *   rantai konversi antar-proses (mentah → matang).
 */
class ProductConversionSeeder extends Seeder
{
    public function run()
    {
        // Format: [sku_fg, sku_rm, conversion_factor]
        $conversions = [
            // ── 01 TELUR OMEGA 9 ────────────────────────────────────────────
            ['01TE01001GQ', '01TE02000RW', 10.0],
            ['01TE01002GQ', '01TE02000RW',  1.0],
            ['01TE01003GQ', '01TE02000RW',  6.0],

            // ── 02 TELUR OMEGA 3 (BTR) ──────────────────────────────────────
            ['01TE02001GM', '01TE02000RW',  6.0],
            ['01TE02001GQ', '01TE02000RW', 10.0],
            ['01TE02001ID', '01TE02000RW', 10.0],
            ['01TE02001MD', '01TE02000RW',  6.0],
            ['01TE02001ST', '01TE02000RW',  6.0],
            ['01TE02002GM', '01TE02000RW', 10.0],
            ['01TE02002GQ', '01TE02000RW', 10.0],
            ['01TE02003GM', '01TE02000RW', 30.0],
            ['01TE02004GM', '01TE02000RW', 60.0],
            ['01TE02005GM', '01TE02000RW', 90.0],
            ['01TE02007GM', '01TE02000RW',  1.0],
            ['01TE02015GM', '01TE02000RW', 10.0],

            // ── 02→03 TELUR OMEGA CURAH KG ──────────────────────────────────
            ['01TE02016GM', '01TE03000RW', 30.0],

            // ── 03 TELUR OMEGA 3 (KG / BTR curah) ──────────────────────────
            ['01TE03000GQ', '01TE03000RW',  1.0],
            ['01TE03001GQ', '01TE02000RW',  1.0],
            ['01TE03001ID', '01TE02000RW',  1.0],

            // ── 04 TELUR NEGERI KUNING (BTR) ────────────────────────────────
            ['01TE04001GM', '01TE04000RW', 10.0],
            ['01TE04001GQ', '01TE04000RW', 10.0],
            ['01TE04001MD', '01TE04000RW', 10.0],
            ['01TE04002GM', '01TE04000RW', 30.0],
            ['01TE04002GQ', '01TE04000RW', 10.0],
            ['01TE04003GM', '01TE04000RW', 90.0],
            ['01TE04005GM', '01TE04000RW',  6.0],
            ['01TE04006GM', '01TE04000RW',  1.0],
            ['01TE04014GM', '01TE04000RW', 15.0],

            // ── 05 TELUR NEGERI KUNING (KG) ─────────────────────────────────
            ['01TE05001GM', '01TE05000RW',  1.0],
            ['01TE05001GQ', '01TE05000RW',  1.0],
            ['01TE05001ID', '01TE04000RW',  1.0], // BTR bukan KG
            ['01TE05002GM', '01TE05000RW', 10.0],
            ['01TE05002GQ', '01TE04000RW',  1.0], // BTR bukan KG
            ['01TE05003GM', '01TE05000RW', 15.0],
            ['01TE05004GM', '01TE05000RW', 20.0],
            ['01TE05005GM', '01TE04000RW', 16.0], // ISI 16 BTR
            ['01TE05006GM', '01TE04000RW', 60.0], // ISI 60 BTR
            ['01TE05007GM', '01TE04000RW', 150.0],
            ['01TE05008GM', '01TE04000RW', 300.0],
            ['01TE05009GM', '01TE05000RW',  5.0],
            ['01TE05010GM', '01TE05000RW', 10.0],
            ['01TE05011GM', '01TE05000RW',  1.0],
            ['01TE05012GM', '01TE05000RW', 30.0],

            // ── 06 TELUR ARAB ───────────────────────────────────────────────
            ['01TE06001AS', '01TE06000RW',  6.0],
            ['01TE06001GM', '01TE06000RW',  6.0],
            ['01TE06001GQ', '01TE06000RW',  6.0],
            ['01TE06001MD', '01TE06000RW',  4.0],
            ['01TE06001ST', '01TE06000RW',  4.0],
            ['01TE06002GM', '01TE06000RW', 30.0],
            ['01TE06002GQ', '01TE06000RW',  1.0],
            ['01TE06002ST', '01TE06000RW',  6.0],
            ['01TE06003GM', '01TE06000RW', 60.0],
            ['01TE06003GQ', '01TE06000RW', 10.0],
            ['01TE06005GM', '01TE06000RW',  1.0],
            ['01TE06005ID', '01TE06000RW',  1.0],

            // ── 07 TELUR KAMPUNG ────────────────────────────────────────────
            ['01TE07001AS', '01TE07000RW',  6.0],
            ['01TE07001GM', '01TE07000RW',  6.0],
            ['01TE07001GQ', '01TE07000RW',  6.0],
            ['01TE07001ID', '01TE07000RW',  1.0],
            ['01TE07001MD', '01TE07000RW',  4.0],
            ['01TE07001ST', '01TE07000RW',  6.0],
            ['01TE07002GM', '01TE07000RW', 30.0],
            ['01TE07002GQ', '01TE07000RW',  1.0],
            ['01TE07003GM', '01TE07000RW', 60.0],
            ['01TE07003GQ', '01TE07000RW', 10.0],
            ['01TE07005GM', '01TE07000RW',  1.0],

            // ── 08 TELUR BEBEK TAWAR ORANGE ─────────────────────────────────
            ['01TE08001GM', '01TE08000RW',  4.0],
            ['01TE08001GQ', '01TE08000RW',  4.0],
            ['01TE08002GM', '01TE08000RW', 30.0],
            ['01TE08002GQ', '01TE08000RW',  1.0],
            ['01TE08003GM', '01TE08000RW', 60.0],
            ['01TE08005GM', '01TE08000RW',  1.0],

            // ── 09 TELUR ASIN MENTAH ORANGE ─────────────────────────────────
            // Asin Mentah dibuat dari Bebek Tawar Orange (raw → salted process)
            ['01TE09001GM', '01TE09000RW',  4.0],
            ['01TE09002GM', '01TE09000RW', 30.0],
            ['01TE09002GQ', '01TE08000RW',  1.0], // BTR → Bebek Tawar
            ['01TE09003GM', '01TE08000RW',  1.0], // BTR → Bebek Tawar

            // ── 10 TELUR ASIN MATANG ORANGE ─────────────────────────────────
            // Asin Matang dibuat dari Asin Mentah (salted → cooked process)
            ['01TE10000RW', '01TE09000RW',  1.0], // RM Matang → RM Mentah
            ['01TE10001AS', '01TE09000RW',  4.0],
            ['01TE10001GM', '01TE09000RW',  4.0],
            ['01TE10001GQ', '01TE09000RW',  4.0],
            ['01TE10001ID', '01TE09000RW',  1.0],
            ['01TE10001MD', '01TE09000RW',  4.0],
            ['01TE10002GM', '01TE09000RW', 10.0],
            ['01TE10002GQ', '01TE09000RW',  1.0],
            ['01TE10003GM', '01TE09000RW', 30.0],
            ['01TE10003GQ', '01TE09000RW', 10.0],
            ['01TE10004GQ', '01TE09000RW',  2.0],
            ['01TE10005GM', '01TE09000RW',  1.0],

            // ── 11→12 TELUR BEBEK TAWAR MERAH UDANG → ASIN MENTAH ───────────
            ['01TE12000RW', '01TE11000RW',  1.0],

            // ── 11→13 TELUR BEBEK TAWAR MERAH UDANG → ASIN MATANG ───────────
            ['01TE13000RW', '01TE11000RW',  1.0],
            ['01TE13001GM', '01TE11000RW',  4.0],
            ['01TE13001GQ', '01TE11000RW',  4.0],
            ['01TE13001ID', '01TE11000RW',  4.0],
            ['01TE13002GM', '01TE11000RW',  1.0],

            // ── 14 TELUR PUYUH ───────────────────────────────────────────────
            ['01TE14001AS', '01TE14000RW', 25.0],
            ['01TE14001GM', '01TE14000RW', 30.0],
            ['01TE14001GQ', '01TE14000RW', 25.0],
            ['01TE14001ID', '01TE14000RW', 25.0],
            ['01TE14001MD', '01TE14000RW', 25.0],
            ['01TE14002GM', '01TE14000RW', 90.0],
            ['01TE14002GQ', '01TE14000RW',  1.0],
            ['01TE14003GQ', '01TE14000RW', 29.0], // 1 kg ≈ 29 butir puyuh
            ['01TE14004GM', '01TE14000RW',  1.0],

            // ── 15 KUNING TELUR ASIN ORANGE BEKU ────────────────────────────
            ['01TE15000RW', '01TE08000RW',  1.0], // Beku ← Bebek Tawar
            ['01TE15001GM', '01TE09000RW', 15.0], // ISI 15 ← Asin Mentah
            ['01TE15002GM', '01TE09000RW', 30.0], // ISI 30 ← Asin Mentah
            ['01TE15004GM', '01TE09000RW', 15.0],
        ];

        $now = now();
        $inserted = 0;
        $skipped  = 0;

        foreach ($conversions as [$skuFg, $skuRm, $factor]) {
            $fgId = DB::table('products')->where('sku', $skuFg)->value('id');
            $rmId = DB::table('products')->where('sku', $skuRm)->value('id');

            if (!$fgId || !$rmId) {
                $this->command->warn("Skip: sku_fg={$skuFg} atau sku_rm={$skuRm} tidak ditemukan di tabel products.");
                $skipped++;
                continue;
            }

            DB::table('product_conversions')->updateOrInsert(
                ['fg_product_id' => $fgId],
                [
                    'rm_product_id'     => $rmId,
                    'conversion_factor' => $factor,
                    'created_at'        => $now,
                    'updated_at'        => $now,
                ]
            );
            $inserted++;
        }

        $this->command->info("ProductConversion: {$inserted} berhasil, {$skipped} dilewati.");
    }
}
