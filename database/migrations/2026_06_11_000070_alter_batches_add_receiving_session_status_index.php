<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tambah composite index (receiving_session_id, status) di tabel batches.
 *
 * FK constraint hanya membuat single-column index di receiving_session_id.
 * Query webhook dan putaway selalu filter dua kolom sekaligus:
 *   WHERE receiving_session_id = ? AND status = 'PENDING'    -- accurate.receipt.approved/rejected
 *   WHERE receiving_session_id = ? AND status = 'AVAILABLE'  -- putaway: cek sisa batch
 *
 * Composite index membuat kedua query ini O(log n) tanpa scan seluruh baris sesi.
 */
class AlterBatchesAddReceivingSessionStatusIndex extends Migration
{
    public function up()
    {
        Schema::table('batches', function (Blueprint $table) {
            $table->index(['receiving_session_id', 'status'], 'idx_batches_session_status');
        });
    }

    public function down()
    {
        Schema::table('batches', function (Blueprint $table) {
            $table->dropIndex('idx_batches_session_status');
        });
    }
}
