<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePackagingSpecsTable extends Migration
{
    public function up()
    {
        Schema::create('packaging_specs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->enum('packaging_type', ['tray', 'kardus', 'ikat', 'peti', 'keranjang']);
            $table->tinyInteger('stack_count')->nullable();
            $table->string('label_format', 100)->nullable();
            $table->timestamps();

            $table->unique(['customer_id', 'product_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('packaging_specs');
    }
}
