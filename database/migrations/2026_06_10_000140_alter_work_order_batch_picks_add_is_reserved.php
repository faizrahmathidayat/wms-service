<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterWorkOrderBatchPicksAddIsReserved extends Migration
{
    public function up(): void
    {
        Schema::table('work_order_batch_picks', function (Blueprint $table) {
            // is_reserved: apakah batch pick ini masih mereservasi stok untuk stok_efektif.
            //   1 = masih reservasi (saat calculate & WO ACTIVE, stok tidak boleh dipakai lain)
            //   0 = reservasi selesai (saat handover: qty_available dikurangi, stok bebas)
            // Berbeda dari is_active yang merupakan soft-delete flag.
            $table->tinyInteger('is_reserved')->default(1)->after('is_active');

            // Index untuk performa pre-load query di OFFFeasibilityCalcJob
            $table->index(['batch_id', 'is_reserved'], 'idx_wob_batch_reserved');
        });
    }

    public function down(): void
    {
        Schema::table('work_order_batch_picks', function (Blueprint $table) {
            $table->dropIndex('idx_wob_batch_reserved');
            $table->dropColumn('is_reserved');
        });
    }
}
