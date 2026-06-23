<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSortRecordsTable extends Migration
{
    public function up()
    {
        Schema::create('sort_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained()->cascadeOnDelete();
            $table->integer('qty_retak_halus')->default(0);
            $table->integer('qty_retak_parah')->default(0);
            $table->integer('qty_bolong')->default(0);
            $table->integer('qty_abnormal')->default(0);
            $table->integer('qty_mutasi_fg')->default(0)->comment('Layak jual, mutasi ke Gudang FG');
            $table->integer('qty_mutasi_toko')->default(0)->comment('Kualitas turun, mutasi ke Toko GOMO');
            $table->integer('qty_musnah')->default(0)->comment('Trigger pembuatan waste_record');
            $table->foreignId('sorted_by')->constrained('users');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('sort_records');
    }
}
