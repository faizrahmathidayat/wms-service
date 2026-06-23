<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateOffSoResultsTable extends Migration
{
    public function up()
    {
        Schema::create('off_so_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained('off_assessments')->cascadeOnDelete();
            $table->string('oms_so_id', 100)->comment('ID SO dari OMS, string reference');
            $table->tinyInteger('stock_ok')->default(0);
            $table->tinyInteger('capacity_ok')->default(0);
            $table->tinyInteger('manpower_ok')->default(0);
            $table->tinyInteger('fleet_ok')->default(0);
            $table->enum('feasibility_status', ['LAYAK', 'PARTIAL', 'TIDAK_LAYAK']);
            $table->enum('final_status', [
                'LAYAK', 'PARTIAL', 'TIDAK_LAYAK', 'OVERRIDE_LAYAK', 'OVERRIDE_TOLAK',
            ])->nullable();
            $table->text('override_reason')->nullable();
            $table->timestamps();

            $table->unique(['assessment_id', 'oms_so_id']);
            $table->index('oms_so_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('off_so_results');
    }
}
