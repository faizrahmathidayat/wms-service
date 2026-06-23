<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCustomersTable extends Migration
{
    public function up()
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('oms_customer_id', 100)->unique();
            $table->string('name', 200);
            $table->enum('channel', ['modern_trade', 'horeca', 'e_grocery', 'general_trade']);
            $table->tinyInteger('priority')->default(99);
            $table->tinyInteger('is_active')->default(1);
            $table->timestamps();

            $table->index('channel');
        });
    }

    public function down()
    {
        Schema::dropIfExists('customers');
    }
}
