<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Semua produk telur PT Golden Mom Indonesia — 196 SKU.
 * Source: master_barang_202606231704.csv (kolom: sku, KdJenisBarang, name)
 *
 * accurate_product_id:
 *   - Produk RM utama (13 produk, kolom $knownIds): numeric Accurate itemId.
 *   - Produk lain (FG, BS, dll): diisi SKU code sementara.
 *     Update kolom ini ketika numeric Accurate itemId diketahui.
 *
 * age_mechanism hanya berlaku untuk product_type = RAW_MATERIAL.
 * Catatan: suffix TD tidak selalu RM — gunakan KdJenisBarang sebagai penentu.
 *
 * ┌─────────────────────────────────────────────────────────────────────┐
 * │ product_type : RAW_MATERIAL | FINISH_GOOD                          │
 * │ category     : telur_segar | telur_asin | frozen                   │
 * │ unit         : butir | kg | tray | pack                            │
 * └─────────────────────────────────────────────────────────────────────┘
 */
class ProductSeeder extends Seeder
{
    /**
     * Produk RM utama dengan accurate_product_id numeric (Accurate itemId).
     * Format: sku => [accurate_product_id, code, color]
     */
    private $knownIds = [
        '01TE02000RW' => ['1053', 'OMG',  '#D4A217'],
        '01TE03000RW' => ['1060', 'OM3K', '#D4A217'],
        '01TE04000RW' => ['1052', 'NEG',  '#C8860A'],
        '01TE05000RW' => ['1059', 'NGK',  '#C8860A'],
        '01TE06000RW' => ['1048', 'ARB',  '#C4B482'],
        '01TE07000RW' => ['1051', 'KMP',  '#7AAF4E'],
        '01TE08000RW' => ['1050', 'ASN',  '#E5681A'],
        '01TE09000RW' => ['2550', 'ASNO', '#E07A45'],
        '01TE10000RW' => ['960',  'ATGO', '#C45A1E'],
        '01TE11000RW' => ['1049', 'BBM',  '#C0392B'],
        '01TE12000RW' => ['961',  'ASNM', '#E04040'],
        '01TE13000RW' => ['956',  'ATGM', '#AA2222'],
        '01TE14000RW' => ['1055', 'PYH',  '#7B4F31'],
    ];

    public function run()
    {
        // Format: [sku, product_type, name]
        $rows = [
            // ── 01 TELUR OMEGA 9 ────────────────────────────────────────────
            ['01TE01000RW', 'RAW_MATERIAL', 'TELUR OMEGA 9 (BTR)'],
            ['01TE01001GQ', 'FINISH_GOOD',  'GQE TELUR OMEGA 9 ISI 10'],
            ['01TE01002GQ', 'FINISH_GOOD',  'GQE TELUR OMEGA 9 (BTR)'],
            ['01TE01003GQ', 'FINISH_GOOD',  'GQE TELUR OMEGA 9 ISI 6'],

            // ── 02 TELUR OMEGA 3 (BTR) ──────────────────────────────────────
            ['01TE02000RW', 'RAW_MATERIAL', 'TELUR OMEGA 3 (BTR)'],
            ['01TE02001CO', 'FINISH_GOOD',  'GM TELUR OMEGA 3 ISI 6 CORPORATE'],
            ['01TE02001GM', 'FINISH_GOOD',  'GM TELUR OMEGA 3 ISI 6'],
            ['01TE02001GQ', 'FINISH_GOOD',  'GQE TELUR OMEGA 3 ISI 10'],
            ['01TE02001ID', 'FINISH_GOOD',  'IDM TELUR OMEGA 3 ISI 10'],
            ['01TE02001MD', 'FINISH_GOOD',  'MIDI TELUR OMEGA 3 ISI 6'],
            ['01TE02001ST', 'FINISH_GOOD',  'SAT TELUR OMEGA 3 ISI 6'],
            ['01TE02002CO', 'FINISH_GOOD',  'GM TELUR OMEGA 3 ISI 10 CORPORATE'],
            ['01TE02002GM', 'FINISH_GOOD',  'GM TELUR OMEGA 3 ISI 10'],
            ['01TE02002GQ', 'FINISH_GOOD',  'GQE TELUR OMEGA 3 ECO PACK ISI 10'],
            ['01TE02003CO', 'FINISH_GOOD',  'GM TELUR OMEGA 3 ISI 30 CORPORATE'],
            ['01TE02003GM', 'FINISH_GOOD',  'GM TELUR OMEGA 3 ISI 30'],
            ['01TE02004CO', 'FINISH_GOOD',  'GM TELUR OMEGA 3 ISI 60 CORPORATE'],
            ['01TE02004GM', 'FINISH_GOOD',  'GM TELUR OMEGA 3 ISI 60'],
            ['01TE02005CO', 'FINISH_GOOD',  'GM TELUR OMEGA 3 ISI 90 CORPORATE'],
            ['01TE02005GM', 'FINISH_GOOD',  'GM TELUR OMEGA 3 ISI 90'],
            ['01TE02006CO', 'FINISH_GOOD',  'GQE TELUR OMEGA 3 ISI 10 CORPORATE'],
            ['01TE02006CO - 1', 'FINISH_GOOD', 'GQE TELUR OMEGA 3 ISI 10 CORPORATE - 1'],
            ['01TE02007GM', 'FINISH_GOOD',  'GM TELUR OMEGA 3 (BTR)'],
            ['01TE02008GM', 'FINISH_GOOD',  'BS TELUR OMEGA RETAK HALUS (BTR)'],
            ['01TE02009GM', 'FINISH_GOOD',  'BS TELUR OMEGA RETAK HALUS (TRAY)'],
            ['01TE02010GM', 'FINISH_GOOD',  'BS TELUR OMEGA RETAK KASAR (BTR)'],
            ['01TE02011GM', 'FINISH_GOOD',  'BS TELUR OMEGA RETAK KASAR (TRAY)'],
            ['01TE02012GM', 'FINISH_GOOD',  'BS TELUR OMEGA RETAK BOLONG (BUNGKUS)'],
            ['01TE02013GM', 'FINISH_GOOD',  'BS TELUR OMEGA BAIK TAK TERPAKAI (BTR)'],
            ['01TE02014GM', 'FINISH_GOOD',  'BS TELUR OMEGA BAIK TAK TERPAKAI (TRAY)'],
            ['01TE02015GM', 'FINISH_GOOD',  'AST TELUR OMEGA 3 ISI 10'],
            ['01TE02016GM', 'FINISH_GOOD',  'GM TELUR OMEGA CURAH 30 KG'],

            // ── 03 TELUR OMEGA 3 (KG / BTR curah) ──────────────────────────
            ['01TE03000GQ', 'FINISH_GOOD',  'GQE TELUR OMEGA 3 (KG)'],
            ['01TE03000RW', 'RAW_MATERIAL', 'TELUR OMEGA 3 (KG)'],
            ['01TE03000TD', 'RAW_MATERIAL', 'TELUR OMEGA 3 CURAH (TRD)'],
            ['01TE03001GQ', 'FINISH_GOOD',  'GQE TELUR OMEGA 3 (BTR)'],
            ['01TE03001ID', 'FINISH_GOOD',  'IDM TELUR OMEGA 3 CURAH (BTR)'],

            // ── 04 TELUR NEGERI KUNING (BTR) ────────────────────────────────
            ['01TE04000RW', 'RAW_MATERIAL', 'TELUR NEGERI KUNING (BTR)'],
            ['01TE04001CO', 'FINISH_GOOD',  'GM TELUR NEGERI KUNING SUPER ISI 10 CORPORATE'],
            ['01TE04001GM', 'FINISH_GOOD',  'GM TELUR NEGERI KUNING SUPER ISI 10'],
            ['01TE04001GQ', 'FINISH_GOOD',  'GQE TELUR NEGERI KUNING SUPER ISI 10'],
            ['01TE04001MD', 'FINISH_GOOD',  'MIDI TELUR NEGERI KUNING SUPER ISI 10'],
            ['01TE04002CO', 'FINISH_GOOD',  'GM TELUR NEGERI KUNING SUPER ISI 30 CORPORATE'],
            ['01TE04002GM', 'FINISH_GOOD',  'GM TELUR NEGERI KUNING SUPER ISI 30'],
            ['01TE04002GQ', 'FINISH_GOOD',  'GQE TELUR NEGERI KUNING ECO PACK ISI 10'],
            ['01TE04003CO', 'FINISH_GOOD',  'GM TELUR NEGERI KUNING SUPER ISI 90 CORPORATE'],
            ['01TE04003GM', 'FINISH_GOOD',  'GM TELUR NEGERI KUNING SUPER ISI 90'],
            ['01TE04004CO', 'FINISH_GOOD',  'GQE TELUR NEGERI KUNING SUPER ISI 10 CORPORATE'],
            ['01TE04005CO', 'FINISH_GOOD',  'GQE TELUR NEGERI KUNING SUPER ISI 6 CORPORATE'],
            ['01TE04005GM', 'FINISH_GOOD',  'GQE TELUR NEGERI KUNING SUPER ISI 6'],
            ['01TE04006GM', 'FINISH_GOOD',  'GM TELUR NEGERI KUNING (BTR)'],
            ['01TE04007GM', 'FINISH_GOOD',  'BS TELUR NEGERI KUNING RETAK HALUS (BTR)'],
            ['01TE04008GM', 'FINISH_GOOD',  'BS TELUR NEGERI KUNING RETAK HALUS (TRAY)'],
            ['01TE04009GM', 'FINISH_GOOD',  'BS TELUR NEGERI KUNING RETAK KASAR (BTR)'],
            ['01TE04010GM', 'FINISH_GOOD',  'BS TELUR NEGERI KUNING RETAK KASAR (TRAY)'],
            ['01TE04011GM', 'FINISH_GOOD',  'BS TELUR NEGERI KUNING RETAK BOLONG (BUNGKUS)'],
            ['01TE04012GM', 'FINISH_GOOD',  'BS TELUR NEGERI KUNING BAIK TAK TERPAKAI (BTR)'],
            ['01TE04013GM', 'FINISH_GOOD',  'BS TELUR NEGERI KUNING BAIK TAK TERPAKAI (TRAY)'],
            ['01TE04014GM', 'FINISH_GOOD',  'GQE TELUR NEGERI KUNING SUPER ISI 15'],

            // ── 05 TELUR NEGERI KUNING (KG / curah) ─────────────────────────
            ['01TE05000RW', 'RAW_MATERIAL', 'TELUR NEGERI KUNING (KG)'],
            ['01TE05000TD', 'FINISH_GOOD',  'TELUR NEGERI KUNING CURAH (TRD)'],
            ['01TE05001CO', 'FINISH_GOOD',  'GM TELUR NEGERI KUNING CURAH 1 KG CORPORATE'],
            ['01TE05001GM', 'FINISH_GOOD',  'GM TELUR NEGERI KUNING CURAH 1 KG'],
            ['01TE05001GQ', 'FINISH_GOOD',  'GQE TELUR NEGERI KUNING (KG)'],
            ['01TE05001ID', 'FINISH_GOOD',  'IDM TELUR NEGERI KUNING CURAH (BTR)'],
            ['01TE05002CO', 'FINISH_GOOD',  'GM TELUR NEGERI KUNING CURAH 10 KG CORPORATE'],
            ['01TE05002GM', 'FINISH_GOOD',  'GM TELUR NEGERI KUNING CURAH 10 KG'],
            ['01TE05002GQ', 'FINISH_GOOD',  'GQE TELUR NEGERI KUNING (BTR)'],
            ['01TE05003CO', 'FINISH_GOOD',  'GM TELUR NEGERI KUNING CURAH 15 KG CORPORATE'],
            ['01TE05003GM', 'FINISH_GOOD',  'GM TELUR NEGERI KUNING CURAH 15 KG'],
            ['01TE05004CO', 'FINISH_GOOD',  'GM TELUR NEGERI KUNING CURAH 20 KG CORPORATE'],
            ['01TE05004GM', 'FINISH_GOOD',  'GM TELUR NEGERI KUNING CURAH 20 KG'],
            ['01TE05005CO', 'FINISH_GOOD',  'GM TELUR NEGERI KUNING CURAH ISI 16 CORPORATE'],
            ['01TE05005GM', 'FINISH_GOOD',  'GM TELUR NEGERI KUNING CURAH ISI 16'],
            ['01TE05006CO', 'FINISH_GOOD',  'GM TELUR NEGERI KUNING CURAH ISI 60 CORPORATE'],
            ['01TE05006GM', 'FINISH_GOOD',  'GM TELUR NEGERI KUNING CURAH ISI 60'],
            ['01TE05007CO', 'FINISH_GOOD',  'GM TELUR NEGERI KUNING CURAH ISI 150 CORPORATE'],
            ['01TE05007GM', 'FINISH_GOOD',  'GM TELUR NEGERI KUNING CURAH ISI 150'],
            ['01TE05008CO', 'FINISH_GOOD',  'GM TELUR NEGERI KUNING CURAH ISI 300 CORPORATE'],
            ['01TE05008GM', 'FINISH_GOOD',  'GM TELUR NEGERI KUNING CURAH ISI 300'],
            ['01TE05009GM', 'FINISH_GOOD',  'GM TELUR NEGERI KUNING CURAH 5KG (45-55GR PER BUTIR)'],
            ['01TE05010GM', 'FINISH_GOOD',  'GM TELUR NEGERI KUNING CURAH 10KG (45-55GR PER BUTIR)'],
            ['01TE05011GM', 'FINISH_GOOD',  'GM TELUR NEGERI KUNING KG'],
            ['01TE05012GM', 'FINISH_GOOD',  'GM TELUR NEGERI KUNING CURAH 30 KG'],

            // ── 06 TELUR ARAB ───────────────────────────────────────────────
            ['01TE06000RW', 'RAW_MATERIAL', 'TELUR ARAB'],
            ['01TE06000TD', 'FINISH_GOOD',  'TELUR ARAB (TRD)'],
            ['01TE06001AS', 'FINISH_GOOD',  'AST TELUR ARAB ISI 6'],
            ['01TE06001CO', 'FINISH_GOOD',  'GM TELUR ARAB ISI 6 CORPORATE'],
            ['01TE06001GM', 'FINISH_GOOD',  'GM TELUR ARAB ISI 6'],
            ['01TE06001GQ', 'FINISH_GOOD',  'GQE TELUR ARAB ISI 6'],
            ['01TE06001MD', 'FINISH_GOOD',  'MIDI TELUR ARAB ISI 4'],
            ['01TE06001ST', 'FINISH_GOOD',  'SAT TELUR ARAB ISI 4'],
            ['01TE06002CO', 'FINISH_GOOD',  'GM TELUR ARAB ISI 30 CORPORATE'],
            ['01TE06002GM', 'FINISH_GOOD',  'GM TELUR ARAB ISI 30'],
            ['01TE06002GQ', 'FINISH_GOOD',  'GQE TELUR ARAB (BTR)'],
            ['01TE06002ST', 'FINISH_GOOD',  'SAT TELUR ARAB ISI 6'],
            ['01TE06003CO', 'FINISH_GOOD',  'GM TELUR ARAB ISI 60 CORPORATE'],
            ['01TE06003GM', 'FINISH_GOOD',  'GM TELUR ARAB ISI 60'],
            ['01TE06003GQ', 'FINISH_GOOD',  'GQE TELUR ARAB ECO PACK ISI 10'],
            ['01TE06004CO', 'FINISH_GOOD',  'GQE TELUR ARAB ISI 6 CORPORATE'],
            ['01TE06005GM', 'FINISH_GOOD',  'GM TELUR ARAB (BTR)'],
            ['01TE06005ID', 'FINISH_GOOD',  'IDM TELUR ARAB (BTR)'],
            ['01TE06006GM', 'FINISH_GOOD',  'BS TELUR ARAB RETAK HALUS (BTR)'],
            ['01TE06007GM', 'FINISH_GOOD',  'BS TELUR ARAB RETAK KASAR (BTR)'],
            ['01TE06008GM', 'FINISH_GOOD',  'BS TELUR ARAB RETAK BOLONG (BUNGKUS)'],
            ['01TE06009GM', 'FINISH_GOOD',  'BS TELUR ARAB BAIK TAK TERPAKAI (BTR)'],

            // ── 07 TELUR KAMPUNG ────────────────────────────────────────────
            ['01TE07000RW', 'RAW_MATERIAL', 'TELUR KAMPUNG'],
            ['01TE07000TD', 'FINISH_GOOD',  'TELUR KAMPUNG (TRD)'],
            ['01TE07001AS', 'FINISH_GOOD',  'AST TELUR KAMPUNG ISI 6'],
            ['01TE07001CO', 'FINISH_GOOD',  'GM TELUR KAMPUNG ISI 6 CORPORATE'],
            ['01TE07001GM', 'FINISH_GOOD',  'GM TELUR KAMPUNG ISI 6'],
            ['01TE07001GQ', 'FINISH_GOOD',  'GQE TELUR KAMPUNG ISI 6'],
            ['01TE07001ID', 'FINISH_GOOD',  'IDM TELUR KAMPUNG (BTR)'],
            ['01TE07001MD', 'FINISH_GOOD',  'MIDI TELUR KAMPUNG ISI 4'],
            ['01TE07001ST', 'FINISH_GOOD',  'SAT TELUR KAMPUNG ISI 6'],
            ['01TE07002CO', 'FINISH_GOOD',  'GM TELUR KAMPUNG ISI 30 CORPORATE'],
            ['01TE07002GM', 'FINISH_GOOD',  'GM TELUR KAMPUNG ISI 30'],
            ['01TE07002GQ', 'FINISH_GOOD',  'GQE TELUR KAMPUNG (BTR)'],
            ['01TE07003CO', 'FINISH_GOOD',  'GM TELUR KAMPUNG ISI 60 CORPORATE'],
            ['01TE07003GM', 'FINISH_GOOD',  'GM TELUR KAMPUNG ISI 60'],
            ['01TE07003GQ', 'FINISH_GOOD',  'GQE TELUR KAMPUNG ECO PACK ISI 10'],
            ['01TE07004CO', 'FINISH_GOOD',  'GQE TELUR KAMPUNG ISI 6 CORPORATE'],
            ['01TE07005GM', 'FINISH_GOOD',  'GM TELUR KAMPUNG (BTR)'],
            ['01TE07006GM', 'FINISH_GOOD',  'BS TELUR KAMPUNG RETAK HALUS (BTR)'],
            ['01TE07007GM', 'FINISH_GOOD',  'BS TELUR KAMPUNG RETAK KASAR (BTR)'],
            ['01TE07008GM', 'FINISH_GOOD',  'BS TELUR KAMPUNG RETAK BOLONG (BUNGKUS)'],
            ['01TE07009GM', 'FINISH_GOOD',  'BS TELUR KAMPUNG BAIK TAK TERPAKAI (BTR)'],

            // ── 08 TELUR BEBEK TAWAR ORANGE ─────────────────────────────────
            ['01TE08000RW', 'RAW_MATERIAL', 'TELUR BEBEK TAWAR ORANGE'],
            ['01TE08000TD', 'FINISH_GOOD',  'TELUR BEBEK TAWAR ORANGE (TRD)'],
            ['01TE08001CO', 'FINISH_GOOD',  'GM TELUR BEBEK TAWAR ORANGE ISI 4 CORPORATE'],
            ['01TE08001GM', 'FINISH_GOOD',  'GM TELUR BEBEK TAWAR ORANGE ISI 4'],
            ['01TE08001GQ', 'FINISH_GOOD',  'GQE TELUR BEBEK TAWAR ORANGE ISI 4'],
            ['01TE08002CO', 'FINISH_GOOD',  'GM TELUR BEBEK TAWAR ORANGE ISI 30 CORPORATE'],
            ['01TE08002GM', 'FINISH_GOOD',  'GM TELUR BEBEK TAWAR ORANGE ISI 30'],
            ['01TE08002GQ', 'FINISH_GOOD',  'GQE TELUR BEBEK TAWAR ORANGE (BTR)'],
            ['01TE08003CO', 'FINISH_GOOD',  'GM TELUR BEBEK TAWAR ORANGE ISI 60 CORPORATE'],
            ['01TE08003GM', 'FINISH_GOOD',  'GM TELUR BEBEK TAWAR ORANGE ISI 60'],
            ['01TE08004CO', 'FINISH_GOOD',  'GQE TELUR BEBEK TAWAR ORANGE ISI 4 CORPORATE'],
            ['01TE08005GM', 'FINISH_GOOD',  'GM TELUR BEBEK TAWAR (BTR)'],
            ['01TE08006GM', 'FINISH_GOOD',  'BS TELUR BEBEK TAWAR RETAK HALUS (BTR)'],
            ['01TE08007GM', 'FINISH_GOOD',  'BS TELUR BEBEK TAWAR RETAK KASAR (BTR)'],

            // ── 09 TELUR ASIN MENTAH ORANGE ─────────────────────────────────
            ['01TE09000RW', 'RAW_MATERIAL', 'TELUR ASIN MENTAH ORANGE'],
            ['01TE09000TD', 'FINISH_GOOD',  'TELUR ASIN MENTAH ORANGE (TRD)'],
            ['01TE09001CO', 'FINISH_GOOD',  'GM TELUR ASIN MENTAH ORANGE ISI 4 CORPORATE'],
            ['01TE09001GM', 'FINISH_GOOD',  'GM TELUR ASIN MENTAH ORANGE ISI 4'],
            ['01TE09002CO', 'FINISH_GOOD',  'GM TELUR ASIN MENTAH ORANGE ISI 30 CORPORATE'],
            ['01TE09002GM', 'FINISH_GOOD',  'GM TELUR ASIN MENTAH ORANGE ISI 30'],
            ['01TE09002GQ', 'FINISH_GOOD',  'GQE TELUR ASIN MENTAH ORANGE (BTR)'],
            ['01TE09003GM', 'FINISH_GOOD',  'GM TELUR ASIN MENTAH ORANGE (BTR)'],

            // ── 10 TELUR ASIN MATANG ORANGE ─────────────────────────────────
            ['01TE10000RW', 'RAW_MATERIAL', 'TELUR ASIN MATANG ORANGE'],
            ['01TE10001AS', 'FINISH_GOOD',  'AST TELUR ASIN MATANG ORANGE ISI 4'],
            ['01TE10001CO', 'FINISH_GOOD',  'GM TELUR ASIN MATANG ORANGE ISI 4 CORPORATE'],
            ['01TE10001GM', 'FINISH_GOOD',  'GM TELUR ASIN MATANG ORANGE ISI 4'],
            ['01TE10001GQ', 'FINISH_GOOD',  'GQE TELUR ASIN MATANG ORANGE ISI 4'],
            ['01TE10001ID', 'FINISH_GOOD',  'IDM TELUR ASIN MATANG ORANGE CURAH (BTR)'],
            ['01TE10001MD', 'FINISH_GOOD',  'MIDI TELUR ASIN MATANG ORANGE ISI 4'],
            ['01TE10002CO', 'FINISH_GOOD',  'GM TELUR ASIN MATANG ORANGE ISI 10 CORPORATE'],
            ['01TE10002GM', 'FINISH_GOOD',  'GM TELUR ASIN MATANG ORANGE ISI 10'],
            ['01TE10002GQ', 'FINISH_GOOD',  'GQE TELUR ASIN MATANG ORANGE (BTR)'],
            ['01TE10003CO', 'FINISH_GOOD',  'GM TELUR ASIN MATANG ORANGE ISI 30 CORPORATE'],
            ['01TE10003GM', 'FINISH_GOOD',  'GM TELUR ASIN MATANG ORANGE ISI 30'],
            ['01TE10003GQ', 'FINISH_GOOD',  'GQE TELUR ASIN MATANG ORANGE ECO PACK ISI 10'],
            ['01TE10004CO', 'FINISH_GOOD',  'GQE TELUR ASIN MATANG ORANGE ISI 4 CORPORATE'],
            ['01TE10004GQ', 'FINISH_GOOD',  'GQE TELUR ASIN MATANG ORANGE ISI 2'],
            ['01TE10005GM', 'FINISH_GOOD',  'GM TELUR ASIN MATANG ORANGE (BTR)'],
            ['01TE10006GM', 'FINISH_GOOD',  'BS TELUR ASIN MATANG RETAK HALUS (BTR)'],
            ['01TE10007GM', 'FINISH_GOOD',  'BS TELUR ASIN MATANG RETAK KASAR (BTR)'],

            // ── 11 TELUR BEBEK TAWAR MERAH UDANG ────────────────────────────
            ['01TE11000RW', 'RAW_MATERIAL', 'TELUR BEBEK TAWAR MERAH UDANG'],

            // ── 12 TELUR ASIN MENTAH MERAH UDANG ────────────────────────────
            ['01TE12000RW', 'RAW_MATERIAL', 'TELUR ASIN MENTAH MERAH UDANG'],

            // ── 13 TELUR ASIN MATANG MERAH UDANG ────────────────────────────
            ['01TE13000RW', 'RAW_MATERIAL', 'TELUR ASIN MATANG MERAH UDANG'],
            ['01TE13001CO', 'FINISH_GOOD',  'GM TELUR ASIN MATANG MERAH UDANG ISI 4 CORPORATE'],
            ['01TE13001GM', 'FINISH_GOOD',  'GM TELUR ASIN MATANG MERAH UDANG ISI 4'],
            ['01TE13001GQ', 'FINISH_GOOD',  'GQE TELUR ASIN MATANG MERAH UDANG ISI 4'],
            ['01TE13001ID', 'FINISH_GOOD',  'IDM TELUR ASIN MATANG MERAH UDANG ISI 4'],
            ['01TE13002GM', 'FINISH_GOOD',  'GM TELUR ASIN MATANG MERAH UDANG (BTR)'],

            // ── 14 TELUR PUYUH ───────────────────────────────────────────────
            ['01TE14000RW', 'RAW_MATERIAL', 'TELUR PUYUH'],
            ['01TE14001AS', 'FINISH_GOOD',  'AST TELUR PUYUH ISI 25'],
            ['01TE14001CO', 'FINISH_GOOD',  'GM TELUR PUYUH ISI 30 CORPORATE'],
            ['01TE14001GM', 'FINISH_GOOD',  'GM TELUR PUYUH ISI 30'],
            ['01TE14001GQ', 'FINISH_GOOD',  'GQE TELUR PUYUH ISI 25'],
            ['01TE14001ID', 'FINISH_GOOD',  'IDM TELUR PUYUH ISI 25'],
            ['01TE14001MD', 'FINISH_GOOD',  'MIDI TELUR PUYUH ISI 25'],
            ['01TE14002CO', 'FINISH_GOOD',  'GQE TELUR PUYUH ISI 25 CORPORATE'],
            ['01TE14002GM', 'FINISH_GOOD',  'GM TELUR PUYUH ISI 90'],
            ['01TE14002GQ', 'FINISH_GOOD',  'GQE TELUR PUYUH (BTR)'],
            ['01TE14003GQ', 'FINISH_GOOD',  'GQE TELUR PUYUH (KG)'],
            ['01TE14004GM', 'FINISH_GOOD',  'GM TELUR PUYUH (BTR)'],
            ['01TE14005GM', 'FINISH_GOOD',  'BS TELUR PUYUH RETAK KASAR (BTR)'],
            ['01TE14006GM', 'FINISH_GOOD',  'BS TELUR PUYUH BAIK TAK TERPAKAI (BTR)'],

            // ── 15 KUNING TELUR ASIN ORANGE BEKU (frozen) ───────────────────
            ['01TE15000RW', 'RAW_MATERIAL', 'KUNING TELUR ASIN ORANGE BEKU'],
            ['01TE15001CO', 'FINISH_GOOD',  'GM KUNING TELUR ASIN ORANGE BEKU ISI 15 CORPORATE'],
            ['01TE15001GM', 'FINISH_GOOD',  'GM KUNING TELUR ASIN ORANGE BEKU ISI 15'],
            ['01TE15002CO', 'FINISH_GOOD',  'GM KUNING TELUR ASIN ORANGE BEKU ISI 30 CORPORATE'],
            ['01TE15002GM', 'FINISH_GOOD',  'GM KUNING TELUR ASIN ORANGE BEKU ISI 30'],
            ['01TE15003GM', 'FINISH_GOOD',  'GQE TELUR ASIN BEKU (BTR)'],
            ['01TE15004GM', 'FINISH_GOOD',  'GQE KUNING TELUR ASIN ORANGE BEKU ISI 15'],
        ];

        $now = now();

        foreach ($rows as [$sku, $productType, $name]) {
            $known = $this->knownIds[$sku] ?? null;

            $data = array_merge(
                [
                    'accurate_product_id' => $known ? $known[0] : $sku,
                    'sku'                 => $sku,
                    'product_type'        => $productType,
                    'code'                => $known ? $known[1] : null,
                    'color'               => $known ? $known[2] : null,
                    'name'                => $name,
                    'category'            => $this->getCategory($sku),
                    'unit'                => $this->getUnit($name),
                    'barcode'             => null,
                    'is_active'           => 1,
                    'created_at'          => $now,
                    'updated_at'          => $now,
                ],
                $this->getAgeConfig($sku, $productType)
            );

            DB::table('products')->updateOrInsert(['sku' => $sku], $data);
        }

        $this->command->info('Seeded ' . count($rows) . ' produk telur.');
    }

    private function getCategory(string $sku): string
    {
        $type = (int) substr($sku, 4, 2);
        if (in_array($type, [9, 10, 12, 13])) return 'telur_asin';
        if ($type === 15) return 'frozen';
        return 'telur_segar';
    }

    /**
     * Urutan pengecekan:
     *  1. Mengandung "KG" akhir kata (termasuk "5KG", "30 KG") → kg
     *  2. Mengandung "(TRD)" atau "(TRAY)"                      → tray
     *  3. Mengandung "ISI \d+" atau "(BUNGKUS)"                 → pack
     *  4. Selainnya (termasuk "(BTR)", tanpa keterangan)        → butir
     */
    private function getUnit(string $name): string
    {
        if (preg_match('/KG\b/', $name)) return 'kg';
        if (strpos($name, '(TRD)') !== false || strpos($name, '(TRAY)') !== false) return 'tray';
        if (preg_match('/ISI \d+/', $name) || strpos($name, '(BUNGKUS)') !== false) return 'pack';
        return 'butir';
    }

    /**
     * Age config hanya untuk product_type = RAW_MATERIAL.
     * Tipe produk ditentukan dari 2 digit di posisi 4–5 SKU.
     */
    private function getAgeConfig(string $sku, string $productType): array
    {
        $none = [
            'age_mechanism'           => 'none',
            'age_start'               => null,
            'freshness_score'         => null,
            'notify_threshold_age'    => null,
            'conversion_reminder_age' => null,
            'steam_reminder_age'      => null,
        ];

        if ($productType !== 'RAW_MATERIAL') return $none;

        $type = (int) substr($sku, 4, 2);

        switch ($type) {
            // Mundur U24, FS=15, notif U17
            case 1: case 2: case 3: case 4: case 5: case 6: case 7: case 14:
                return [
                    'age_mechanism'           => 'mundur',
                    'age_start'               => 24,
                    'freshness_score'         => 15,
                    'notify_threshold_age'    => 17,
                    'conversion_reminder_age' => null,
                    'steam_reminder_age'      => null,
                ];

            // Bebek Tawar Orange — mundur U24, FS=15, wajib konversi ke Asin Mentah di U20
            case 8:
                return [
                    'age_mechanism'           => 'mundur',
                    'age_start'               => 24,
                    'freshness_score'         => 15,
                    'notify_threshold_age'    => 17,
                    'conversion_reminder_age' => 20,
                    'steam_reminder_age'      => null,
                ];

            // Asin Mentah Orange — maju dari U1, reminder kukus di U18
            case 9:
                return [
                    'age_mechanism'           => 'maju',
                    'age_start'               => 1,
                    'freshness_score'         => null,
                    'notify_threshold_age'    => null,
                    'conversion_reminder_age' => null,
                    'steam_reminder_age'      => 18,
                ];

            // Asin Matang Orange — mundur U24, FS=12, notif U14
            case 10:
                return [
                    'age_mechanism'           => 'mundur',
                    'age_start'               => 24,
                    'freshness_score'         => 12,
                    'notify_threshold_age'    => 14,
                    'conversion_reminder_age' => null,
                    'steam_reminder_age'      => null,
                ];

            // Bebek Tawar Merah Udang — mundur U24, WAJIB konversi di U20, tidak boleh dijual segar
            case 11:
                return [
                    'age_mechanism'           => 'mundur',
                    'age_start'               => 24,
                    'freshness_score'         => null,
                    'notify_threshold_age'    => null,
                    'conversion_reminder_age' => 20,
                    'steam_reminder_age'      => null,
                ];

            // Asin Mentah Merah Udang — maju dari U1, reminder kukus di U20
            case 12:
                return [
                    'age_mechanism'           => 'maju',
                    'age_start'               => 1,
                    'freshness_score'         => null,
                    'notify_threshold_age'    => null,
                    'conversion_reminder_age' => null,
                    'steam_reminder_age'      => 20,
                ];

            // Asin Matang Merah Udang — mundur U24, FS=12, notif U14
            case 13:
                return [
                    'age_mechanism'           => 'mundur',
                    'age_start'               => 24,
                    'freshness_score'         => 12,
                    'notify_threshold_age'    => 14,
                    'conversion_reminder_age' => null,
                    'steam_reminder_age'      => null,
                ];

            // Kuning Telur Asin Beku & lainnya — tanpa age tracking
            default:
                return $none;
        }
    }
}
