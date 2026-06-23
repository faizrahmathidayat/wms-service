<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Perubahan tabel batches untuk mendukung alur Inbound & QC:
 *
 * 1. Tambah qty_ordered  — qty dari PO Accurate, informatif
 * 2. Tambah qty_rejected — qty fisik ditolak saat QC, informatif (tidak untuk pass/fail)
 * 3. Tambah status PENDING — batch menunggu approval Finance di Accurate.
 *    Batch PENDING dikecualikan dari OFFFeasibilityCalcJob.
 *    Diubah ke AVAILABLE setelah accurate.receipt.approved webhook diterima.
 * 4. Jadikan location_id nullable — diisi saat putaway, bukan saat INSERT.
 */
class AlterBatchesInboundColumns extends Migration
{
    public function up()
    {
        Schema::table('batches', function (Blueprint $table) {
            $table->integer('qty_ordered')->after('receiving_session_id')
                  ->comment('Qty dari PO Accurate — diisi dari payload submit-qc');
            $table->integer('qty_rejected')->default(0)->after('qty_received')
                  ->comment('Qty fisik ditolak/dikembalikan ke supplier saat QC. Bersifat informatif, tidak menentukan pass/fail.');
        });

        // Jadikan location_id nullable (diisi saat putaway, belum ada saat QC submit)
        Schema::table('batches', function (Blueprint $table) {
            $table->dropForeign(['location_id']);
        });
        DB::statement('ALTER TABLE batches MODIFY COLUMN location_id BIGINT UNSIGNED NULL');
        Schema::table('batches', function (Blueprint $table) {
            $table->foreign('location_id')->references('id')->on('locations')->nullOnDelete();
        });

        // Tambah nilai PENDING dan REJECTED ke ENUM status
        DB::statement("ALTER TABLE batches MODIFY COLUMN status ENUM('PENDING','AVAILABLE','IN_PROCESS','CONSUMED','WASTED','REJECTED') NOT NULL DEFAULT 'AVAILABLE'");
    }

    public function down()
    {
        Schema::table('batches', function (Blueprint $table) {
            $table->dropColumn(['qty_ordered', 'qty_rejected']);
        });

        // Kembalikan status ENUM tanpa PENDING dan REJECTED
        DB::table('batches')->where('status', 'PENDING')->update(['status' => 'AVAILABLE']);
        DB::table('batches')->where('status', 'REJECTED')->update(['status' => 'WASTED']);
        DB::statement("ALTER TABLE batches MODIFY COLUMN status ENUM('AVAILABLE','IN_PROCESS','CONSUMED','WASTED') NOT NULL DEFAULT 'AVAILABLE'");

        // Kembalikan location_id ke NOT NULL
        Schema::table('batches', function (Blueprint $table) {
            $table->dropForeign(['location_id']);
        });
        DB::statement('ALTER TABLE batches MODIFY COLUMN location_id BIGINT UNSIGNED NOT NULL');
        Schema::table('batches', function (Blueprint $table) {
            $table->foreign('location_id')->references('id')->on('locations')->cascadeOnDelete();
        });
    }
}
