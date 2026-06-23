<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateWorkOrderBatchPicksTable extends Migration
{
    public function up(): void
    {
        Schema::create('work_order_batch_picks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_order_detail_id')
                  ->constrained('work_order_details')
                  ->cascadeOnDelete();
            $table->foreignId('batch_id')
                  ->constrained('batches')
                  ->restrictOnDelete();
            $table->foreignId('zone_id')
                  ->constrained('zones')
                  ->cascadeOnDelete();

            // Qty yang dialokasikan dari batch ini untuk memenuhi work_order_detail
            $table->integer('qty_allocated');
            $table->tinyInteger('is_active')->default(1);

            $table->timestamps();

            $table->index('work_order_detail_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_order_batch_picks');
    }
}
