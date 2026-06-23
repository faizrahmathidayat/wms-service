<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateZonesTable extends Migration
{
    public function up()
    {
        Schema::create('zones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $table->string('code', 50);
            $table->string('name', 200);
            $table->tinyInteger('sequence')->comment('1=RM,2=Mesin,3=FG,4=Packing,5=Loading');
            $table->tinyInteger('is_active')->default(1);
            $table->timestamps();

            $table->unique(['warehouse_id', 'code']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('zones');
    }
}
