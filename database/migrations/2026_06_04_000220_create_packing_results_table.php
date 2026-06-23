<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePackingResultsTable extends Migration
{
    public function up()
    {
        Schema::create('packing_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('packaging_spec_id')->constrained()->cascadeOnDelete();
            $table->integer('qty_packed');
            $table->decimal('weight_kg', 8, 3)->nullable();
            $table->integer('bs_retak_halus')->default(0);
            $table->integer('bs_retak_parah')->default(0);
            $table->integer('bs_bolong')->default(0);
            $table->integer('bs_abnormal')->default(0);
            $table->timestamp('label_printed_at')->nullable();
            $table->foreignId('packed_by')->constrained('users');
            $table->timestamps();

            $table->index(['work_order_id', 'customer_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('packing_results');
    }
}
