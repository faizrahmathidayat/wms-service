<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Update ENUM status receiving_sessions:
 *
 * Dihapus  : PENDING_QC — sesi tidak dibuat saat form dibuka, melainkan saat QC selesai di-submit
 * Ditambah : APPROVED_OVERRIDE_QC — sesi QC_BLOCKED yang di-override oleh SC Manager
 *
 * Alur override:
 *   QC_BLOCKED → (SC Manager POST override, wajib override_reason) → APPROVED_OVERRIDE_QC
 *   APPROVED_OVERRIDE_QC → (POST confirm) → PENDING_APPROVAL → ...
 */
class AlterReceivingSessionsStatusEnum extends Migration
{
    public function up()
    {
        // Pastikan tidak ada baris PENDING_QC sebelum menghapus nilai dari ENUM
        DB::table('receiving_sessions')
            ->where('status', 'PENDING_QC')
            ->update(['status' => 'QC_BLOCKED']);

        DB::statement("ALTER TABLE receiving_sessions MODIFY COLUMN status ENUM(
            'QC_BLOCKED',
            'APPROVED_QC',
            'APPROVED_OVERRIDE_QC',
            'PENDING_APPROVAL',
            'APPROVED',
            'REJECTED',
            'PUTAWAY_DONE'
        ) NOT NULL DEFAULT 'QC_BLOCKED'");
    }

    public function down()
    {
        // Kembalikan APPROVED_OVERRIDE_QC ke QC_BLOCKED sebelum menghapus nilai
        DB::table('receiving_sessions')
            ->where('status', 'APPROVED_OVERRIDE_QC')
            ->update(['status' => 'QC_BLOCKED']);

        DB::statement("ALTER TABLE receiving_sessions MODIFY COLUMN status ENUM(
            'PENDING_QC',
            'QC_BLOCKED',
            'APPROVED_QC',
            'PENDING_APPROVAL',
            'APPROVED',
            'REJECTED',
            'PUTAWAY_DONE'
        ) NOT NULL DEFAULT 'PENDING_QC'");
    }
}
