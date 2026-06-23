<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Alter handover_details: tambah kolom qty BS per jenis.
 *
 * Diisi saat penerima submit konfirmasi handover (status → CONFIRMED).
 * Data ini menjadi sumber INSERT ke inventory_bs secara otomatis oleh sistem.
 *
 * Semua kolom NOT NULL DEFAULT 0 — existing rows tidak perlu di-migrate.
 */
class AlterHandoverDetailsAddBsColumns extends Migration
{
    public function up()
    {
        Schema::table('handover_details', function (Blueprint $table) {
            $table->integer('qty_bolong')
                  ->default(0)
                  ->after('qty_variance')
                  ->comment('BS bolong ditemukan saat handover');

            $table->integer('qty_retak_halus')
                  ->default(0)
                  ->after('qty_bolong')
                  ->comment('BS retak halus ditemukan saat handover');

            $table->integer('qty_retak_parah')
                  ->default(0)
                  ->after('qty_retak_halus')
                  ->comment('BS retak parah ditemukan saat handover');

            $table->integer('qty_abnormal')
                  ->default(0)
                  ->after('qty_retak_parah')
                  ->comment('BS abnormal ditemukan saat handover');
        });
    }

    public function down()
    {
        Schema::table('handover_details', function (Blueprint $table) {
            $table->dropColumn(['qty_bolong', 'qty_retak_halus', 'qty_retak_parah', 'qty_abnormal']);
        });
    }
}
