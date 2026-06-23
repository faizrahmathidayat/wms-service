<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCapacityConfigsTable extends Migration
{
    public function up()
    {
        Schema::create('capacity_configs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $table->integer('machine_capacity_per_shift')->default(0);
            $table->integer('packing_capacity_per_day')->default(0);
            $table->time('off_calc_time')->default('07:00:00');
            $table->timestamps();

            $table->unique('warehouse_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('capacity_configs');
    }
}
