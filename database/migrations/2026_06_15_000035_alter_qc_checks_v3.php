<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * v3 — Ubah qc_checks untuk mendukung 2-step QC flow.
 *
 * Sebelumnya: batch_id NOT NULL → qc_check dibuat bersamaan dengan batch.
 * Sekarang:
 *   - batch_id menjadi NULLABLE — saat step 1 (storeQcCheck), batch_id belum ada.
 *     Setelah step 2 (submitQC) membuat batch, batch_id di-UPDATE ke batch.id.
 *   - Tambah po_number_accurate + product_id — identifikasi unik per produk per PO
 *     agar step 1 bisa dilakukan sebelum batch ada.
 *   - UNIQUE (po_number_accurate, product_id) — 1 qc_check per produk per PO.
 */
class AlterQcChecksV3 extends Migration
{
    public function up()
    {
        // Step 1: buat batch_id nullable
        Schema::table('qc_checks', function (Blueprint $table) {
            $table->dropForeign(['batch_id']);
            $table->dropUnique('idx_qc_batch_unique');
        });

        DB::statement('ALTER TABLE qc_checks MODIFY COLUMN batch_id BIGINT UNSIGNED NULL');

        Schema::table('qc_checks', function (Blueprint $table) {
            $table->foreign('batch_id')->references('id')->on('batches')->nullOnDelete();
            $table->unique('batch_id', 'idx_qc_batch_unique');
        });

        // Step 2: tambah kolom identifikasi per produk per PO
        Schema::table('qc_checks', function (Blueprint $table) {
            $table->string('po_number_accurate', 100)->after('id')
                  ->comment('Referensi nomor PO Accurate');
            $table->foreignId('product_id')->after('po_number_accurate')
                  ->constrained()->restrictOnDelete();

            $table->unique(['po_number_accurate', 'product_id'], 'idx_qc_po_product');
            $table->index('product_id', 'idx_qc_product');
        });
    }

    public function down()
    {
        Schema::table('qc_checks', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
            $table->dropUnique('idx_qc_po_product');
            $table->dropIndex('idx_qc_product');
            $table->dropColumn(['po_number_accurate', 'product_id']);
        });

        Schema::table('qc_checks', function (Blueprint $table) {
            $table->dropForeign(['batch_id']);
            $table->dropUnique('idx_qc_batch_unique');
        });

        DB::statement('ALTER TABLE qc_checks MODIFY COLUMN batch_id BIGINT UNSIGNED NOT NULL');

        Schema::table('qc_checks', function (Blueprint $table) {
            $table->foreign('batch_id')->references('id')->on('batches')->cascadeOnDelete();
            $table->unique('batch_id', 'idx_qc_batch_unique');
        });
    }
}
