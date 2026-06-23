<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tambah oms_warehouse_id ke tabel warehouses.
 *
 * Diisi via webhook oms.warehouse.created / oms.warehouse.updated dari OMS.
 * Nullable karena warehouse yang dibuat manual (CIKOKOL, KARAWACI) belum
 * tentu langsung ter-sync dari OMS.
 */
class AddOmsWarehouseIdToWarehousesTable extends Migration
{
    public function up()
    {
        Schema::table('warehouses', function (Blueprint $table) {
            $table->string('oms_warehouse_id', 100)
                  ->nullable()
                  ->unique()
                  ->after('id')
                  ->comment('ID warehouse dari OMS — diisi via webhook oms.warehouse.*');
        });
    }

    public function down()
    {
        Schema::table('warehouses', function (Blueprint $table) {
            $table->dropUnique(['oms_warehouse_id']);
            $table->dropColumn('oms_warehouse_id');
        });
    }
}
