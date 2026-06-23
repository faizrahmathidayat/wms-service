<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterOffSoResultsAddEstimasi extends Migration
{
    public function up(): void
    {
        Schema::table('off_so_results', function (Blueprint $table) {
            // oms_so_id nullable: ESTIMASI tidak punya SO dari OMS
            $table->string('oms_so_id', 100)->nullable()->change();

            // flag untuk membedakan row SO normal vs ESTIMASI
            $table->tinyInteger('is_estimasi')->default(0)->after('oms_so_id');
        });

        // UNIQUE(assessment_id, oms_so_id) tetap — MySQL composite unique
        // dengan NULL mengizinkan multiple NULL rows, sesuai kebutuhan ESTIMASI
    }

    public function down(): void
    {
        Schema::table('off_so_results', function (Blueprint $table) {
            $table->dropColumn('is_estimasi');
            $table->string('oms_so_id', 100)->nullable(false)->change();
        });
    }
}
