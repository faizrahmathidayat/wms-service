<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterProductsAddCodeColor extends Migration
{
    public function up()
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('code', 20)->nullable()->unique()->after('sku');
            $table->string('color', 7)->nullable()->after('code'); // hex #RRGGBB
        });
    }

    public function down()
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->dropColumn(['code', 'color']);
        });
    }
}
