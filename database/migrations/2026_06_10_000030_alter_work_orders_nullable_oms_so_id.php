<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterWorkOrdersNullableOmsSoId extends Migration
{
    public function up(): void
    {
        Schema::table('work_orders', function (Blueprint $table) {
            // WO dari ESTIMASI tidak memiliki SO di OMS
            $table->string('oms_so_id', 100)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('work_orders', function (Blueprint $table) {
            $table->string('oms_so_id', 100)->nullable(false)->change();
        });
    }
}
