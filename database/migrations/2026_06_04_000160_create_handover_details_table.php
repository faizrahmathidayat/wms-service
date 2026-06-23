<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateHandoverDetailsTable extends Migration
{
    public function up()
    {
        Schema::create('handover_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('handover_header_id')->constrained()->cascadeOnDelete();
            $table->foreignId('batch_id')->constrained()->cascadeOnDelete();
            $table->integer('qty_sent');
            $table->integer('qty_received')->nullable();
            $table->integer('qty_variance')->nullable()->comment('qty_sent - qty_received, dihitung otomatis');
            $table->timestamps();

            $table->index(['handover_header_id', 'batch_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('handover_details');
    }
}
