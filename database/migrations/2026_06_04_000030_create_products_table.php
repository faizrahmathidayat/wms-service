<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateProductsTable extends Migration
{
    public function up()
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('accurate_product_id', 100)->unique();
            $table->string('sku', 100)->unique();
            $table->string('name', 200);
            $table->enum('category', [
                'telur_segar', 'telur_asin', 'sayur', 'buah', 'grocery', 'frozen',
            ]);
            $table->enum('unit', ['butir', 'kg', 'tray', 'pack', 'pcs']);
            $table->string('barcode', 100)->nullable();

            // Konfigurasi umur batch telur
            $table->enum('age_mechanism', ['mundur', 'maju', 'none'])->default('none');
            $table->tinyInteger('age_start')->nullable();
            $table->tinyInteger('freshness_score')->nullable();
            $table->tinyInteger('notify_threshold_age')->nullable();
            $table->tinyInteger('conversion_reminder_age')->nullable();
            $table->tinyInteger('steam_reminder_age')->nullable();

            $table->tinyInteger('is_active')->default(1);
            $table->timestamps();

            $table->index('barcode');
            $table->index('category');
        });
    }

    public function down()
    {
        Schema::dropIfExists('products');
    }
}
