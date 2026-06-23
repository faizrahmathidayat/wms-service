<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateWarehouseSchedulesTable extends Migration
{
    public function up()
    {
        Schema::create('warehouse_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $table->tinyInteger('day_of_week')->comment('0=Minggu,1=Senin,...,6=Sabtu');
            $table->time('open_time');
            $table->time('close_time');
            $table->tinyInteger('is_enforced')->default(1)->comment('0=referensi saja (Karawaci)');
            $table->timestamps();

            $table->unique(['warehouse_id', 'day_of_week']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('warehouse_schedules');
    }
}
