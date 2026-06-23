<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Alter sort_records: ganti batch_id → warehouse_id + product_id + sort_date
 *
 * Alasan:
 *   PIC sort BS pallet tidak tahu asal batch/zona — hanya tahu nama produk.
 *   Deduction batch & zone split dilakukan otomatis sistem via inventory_bs.
 *
 * Guard double-sort:
 *   UNIQUE(warehouse_id, sort_date, product_id) → 1 produk hanya bisa di-sort
 *   1x per hari per gudang.
 */
class AlterSortRecordsTable extends Migration
{
    public function up()
    {
        Schema::table('sort_records', function (Blueprint $table) {
            // 1. Drop FK dan kolom batch_id (tidak lagi dipakai di sort_records)
            $table->dropForeign(['batch_id']);
            $table->dropColumn('batch_id');

            // 2. Tambah kolom identitas: gudang, produk, tanggal sort
            $table->foreignId('warehouse_id')
                  ->after('id')
                  ->constrained()
                  ->restrictOnDelete();

            $table->foreignId('product_id')
                  ->after('warehouse_id')
                  ->constrained()
                  ->restrictOnDelete();

            $table->date('sort_date')
                  ->after('product_id')
                  ->comment('Tanggal PIC melakukan sort BS pallet');

            // 3. Guard: 1 produk hanya bisa di-sort 1x per hari per gudang
            $table->unique(['warehouse_id', 'sort_date', 'product_id']);
        });
    }

    public function down()
    {
        Schema::table('sort_records', function (Blueprint $table) {
            $table->dropUnique(['warehouse_id', 'sort_date', 'product_id']);
            $table->dropForeign(['product_id']);
            $table->dropForeign(['warehouse_id']);
            $table->dropColumn(['sort_date', 'product_id', 'warehouse_id']);

            // Restore: batch_id FK
            $table->foreignId('batch_id')
                  ->after('id')
                  ->constrained()
                  ->cascadeOnDelete();
        });
    }
}
