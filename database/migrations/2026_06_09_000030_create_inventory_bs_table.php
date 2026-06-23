<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Create inventory_bs: tracking BS per handover yang masuk ke pallet BS harian.
 *
 * Tabel ini adalah "bridge" antara handover_details dan sort_records.
 * Menyimpan zona asal (zone_id) dan batch asal (batch_id) secara explicit
 * sehingga sistem bisa melakukan:
 *   - Zone split otomatis → INSERT waste_records per zona (proporsional)
 *   - Batch deduction otomatis → UPDATE batches.qty_available (proporsional)
 *
 * Lifecycle sort_record_id:
 *   NULL  = BS belum di-sort, muncul di dashboard PIC
 *   FILLED = BS sudah di-sort, tidak muncul di dashboard PIC
 *
 * Sumber nilai saat INSERT (trigger: HandoverConfirmedAction):
 *   warehouse_id      ← handover_header.warehouse_id
 *   zone_id           ← handover_header.from_zone_id  (zona asal batch)
 *   handover_detail_id← handover_detail.id
 *   batch_id          ← handover_detail.batch_id
 *   date_collected    ← today()
 *   qty_bs*           ← handover_detail.qty_bs*
 *   sort_record_id    ← NULL (diisi saat H+1 sort)
 */
class CreateInventoryBsTable extends Migration
{
    public function up()
    {
        Schema::create('inventory_bs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('warehouse_id')
                  ->constrained()
                  ->restrictOnDelete();

            $table->foreignId('zone_id')
                  ->constrained()
                  ->restrictOnDelete()
                  ->comment('= handover_header.from_zone_id — zona asal batch sebelum handover');

            $table->foreignId('handover_detail_id')
                  ->constrained()
                  ->cascadeOnDelete();

            $table->foreignId('batch_id')
                  ->constrained()
                  ->restrictOnDelete();

            $table->date('date_collected')
                  ->comment('Tanggal BS masuk pallet — diisi saat handover status CONFIRMED');

            $table->integer('qty_bolong')->default(0);
            $table->integer('qty_retak_halus')->default(0);
            $table->integer('qty_retak_parah')->default(0);
            $table->integer('qty_abnormal')->default(0);

            $table->foreignId('sort_record_id')
                  ->nullable()
                  ->constrained()
                  ->nullOnDelete()
                  ->comment('NULL = belum di-sort; FILLED = sudah di-sort H+1');

            $table->timestamps();

            // Guard: 1 handover_detail hanya boleh menghasilkan 1 baris inventory_bs
            $table->unique('handover_detail_id');

            // Index untuk query dashboard PIC (filter belum di-sort per gudang per tanggal)
            $table->index(['warehouse_id', 'date_collected']);

            // Index untuk batch deduction & zone split
            $table->index('batch_id');
            $table->index('zone_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('inventory_bs');
    }
}
