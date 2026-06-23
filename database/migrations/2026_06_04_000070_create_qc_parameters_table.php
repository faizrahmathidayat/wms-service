<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateQcParametersTable extends Migration
{
    public function up()
    {
        Schema::create('qc_parameters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->decimal('weight_min', 8, 2)->nullable();
            $table->decimal('weight_max', 8, 2)->nullable();
            $table->decimal('max_rejection_pct', 5, 2)->default(50.00);
            $table->tinyInteger('max_sample_size')->default(5);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique('product_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('qc_parameters');
    }
}
