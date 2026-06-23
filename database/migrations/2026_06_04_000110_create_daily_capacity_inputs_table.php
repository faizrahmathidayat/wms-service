<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDailyCapacityInputsTable extends Migration
{
    public function up()
    {
        Schema::create('daily_capacity_inputs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->tinyInteger('staff_present');
            $table->tinyInteger('drivers_present');
            $table->foreignId('input_by')->constrained('users');
            $table->timestamp('input_at');
            $table->timestamps();

            $table->unique(['warehouse_id', 'date']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('daily_capacity_inputs');
    }
}
