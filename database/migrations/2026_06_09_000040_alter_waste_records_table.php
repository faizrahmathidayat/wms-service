<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Alter waste_records: support dua sumber waste — Receiving/QC dan BS Sort H+1.
 *
 * Rule sumber waste (ditentukan dari kombinasi kolom):
 *
 *   Sumber              | batch_id | sort_record_id | zone_id
 *   --------------------|----------|----------------|--------
 *   Receiving / QC      | FILLED   | NULL           | NULL
 *   BS Sort H+1         | NULL     | FILLED         | FILLED
 *
 * Perubahan:
 *   1. batch_id      : NOT NULL → NULLABLE, FK cascade → null on delete
 *   2. sort_record_id: kolom baru, nullable FK → sort_records (null on delete)
 *   3. zone_id       : kolom baru, nullable FK → zones (restrict on delete)
 *
 * Catatan accurate_adj_id (sudah ada dari migration sebelumnya):
 *   Untuk BS Sort H+1, multiple waste_records zona yang sama berbagi
 *   accurate_adj_id yang sama — karena 1 Accurate Stock Adjustment = 1 zona per hari.
 */
class AlterWasteRecordsTable extends Migration
{
    public function up()
    {
        Schema::table('waste_records', function (Blueprint $table) {
            // 1. Drop FK lama batch_id (cascade → akan diganti null on delete)
            $table->dropForeign(['batch_id']);

            // 2. Ubah batch_id menjadi nullable
            $table->unsignedBigInteger('batch_id')->nullable()->change();

            // 3. Re-add FK batch_id dengan nullOnDelete
            $table->foreign('batch_id')
                  ->references('id')
                  ->on('batches')
                  ->nullOnDelete();

            // 4. Tambah sort_record_id — diisi untuk waste dari BS Sort H+1
            $table->foreignId('sort_record_id')
                  ->nullable()
                  ->after('batch_id')
                  ->constrained()
                  ->nullOnDelete()
                  ->comment('Diisi untuk waste dari BS Sort H+1; NULL untuk Receiving/QC');

            // 5. Tambah zone_id — zona asal waste (hasil zone split proporsional)
            $table->foreignId('zone_id')
                  ->nullable()
                  ->after('sort_record_id')
                  ->constrained()
                  ->restrictOnDelete()
                  ->comment('Zona asal waste (proporsional dari inventory_bs.zone_id); NULL untuk Receiving/QC');
        });
    }

    public function down()
    {
        Schema::table('waste_records', function (Blueprint $table) {
            // Hapus kolom tambahan
            $table->dropForeign(['zone_id']);
            $table->dropColumn('zone_id');

            $table->dropForeign(['sort_record_id']);
            $table->dropColumn('sort_record_id');

            // Kembalikan batch_id ke NOT NULL + cascadeOnDelete
            $table->dropForeign(['batch_id']);
            $table->unsignedBigInteger('batch_id')->nullable(false)->change();
            $table->foreign('batch_id')
                  ->references('id')
                  ->on('batches')
                  ->cascadeOnDelete();
        });
    }
}
