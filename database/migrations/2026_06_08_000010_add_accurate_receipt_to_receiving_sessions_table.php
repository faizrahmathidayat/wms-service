<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tambah kolom untuk link receiving_sessions ke Receive Item di Accurate.
 *
 * Alur:
 *   1. WMS operator selesai QC → session status PENDING_APPROVAL
 *   2. WMS submit penerimaan ke Accurate → simpan accurate_receipt_id + accurate_receipt_no
 *   3. Accurate approve → kirim webhook RECEIPT ke WMS
 *   4. WMS cari session by accurate_receipt_id → update status APPROVED + approved_at
 *
 * accurate_receipt_id  : integer ID dari Accurate (d.id), disimpan sebagai string
 * accurate_receipt_no  : nomor RI dari Accurate (d.number), e.g. "RI.2026.06.00001"
 */
class AddAccurateReceiptToReceivingSessionsTable extends Migration
{
    public function up()
    {
        Schema::table('receiving_sessions', function (Blueprint $table) {
            $table->string('accurate_receipt_id', 50)->nullable()->after('receipt_submitted_at')
                  ->comment('d.id dari Accurate Receive Item — diisi saat receipt dikirim ke Accurate');
            $table->string('accurate_receipt_no', 100)->nullable()->after('accurate_receipt_id')
                  ->comment('d.number dari Accurate, e.g. RI.2026.06.00001');

            $table->index('accurate_receipt_id');
        });
    }

    public function down()
    {
        Schema::table('receiving_sessions', function (Blueprint $table) {
            $table->dropIndex(['accurate_receipt_id']);
            $table->dropColumn(['accurate_receipt_id', 'accurate_receipt_no']);
        });
    }
}
