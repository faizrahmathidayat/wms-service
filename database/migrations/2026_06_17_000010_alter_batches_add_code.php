<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AlterBatchesAddCode extends Migration
{
    public function up()
    {
        // Tambah nullable dulu supaya baris existing tidak gagal
        Schema::table('batches', function (Blueprint $table) {
            $table->string('code', 50)->nullable()->unique()->after('id');
        });

        // Backfill: generate kode untuk semua batch existing
        DB::statement("
            UPDATE batches
            SET code = CONCAT('GMI-BTH-', LPAD(id, 6, '0'))
            WHERE code IS NULL
        ");

        // Ubah jadi NOT NULL
        Schema::table('batches', function (Blueprint $table) {
            $table->string('code', 50)->nullable(false)->change();
        });
    }

    public function down()
    {
        Schema::table('batches', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->dropColumn('code');
        });
    }
}
