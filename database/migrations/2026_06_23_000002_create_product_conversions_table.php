<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateProductConversionsTable extends Migration
{
    public function up()
    {
        Schema::create('product_conversions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('fg_product_id');
            $table->unsignedBigInteger('rm_product_id');
            $table->decimal('conversion_factor', 8, 2);
            $table->timestamps();

            $table->foreign('fg_product_id')->references('id')->on('products');
            $table->foreign('rm_product_id')->references('id')->on('products');
            $table->unique('fg_product_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('product_conversions');
    }
}
