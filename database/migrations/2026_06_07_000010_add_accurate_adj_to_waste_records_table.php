<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tambah kolom untuk link waste_records ke Item Adjustment di Accurate.
 *
 * Alur:
 *   1. WMS submit penyesuaian stok ke Accurate → simpan accurate_adj_id + accurate_adj_no
 *   2. Accurate approve → kirim webhook ITEM_ADJUSTMENT ke WMS
 *   3. WMS cari waste_record by accurate_adj_id → update adj_approved_at
 *
 * accurate_adj_id  : integer ID dari Accurate (d.id), disimpan sebagai string
 * accurate_adj_no  : nomor IA dari Accurate (d.number), e.g. "IA.2026.06.00001"
 */
class AddAccurateAdjToWasteRecordsTable extends Migration
{
    public function up()
    {
        Schema::table('waste_records', function (Blueprint $table) {
            $table->string('accurate_adj_id', 50)->nullable()->after('adj_submitted_at')
                  ->comment('d.id dari Accurate Item Adjustment — diisi saat adj berhasil dikirim');
            $table->string('accurate_adj_no', 100)->nullable()->after('accurate_adj_id')
                  ->comment('d.number dari Accurate, e.g. IA.2026.06.00001');

            $table->index('accurate_adj_id');
        });
    }

    public function down()
    {
        Schema::table('waste_records', function (Blueprint $table) {
            $table->dropIndex(['accurate_adj_id']);
            $table->dropColumn(['accurate_adj_id', 'accurate_adj_no']);
        });
    }
}
