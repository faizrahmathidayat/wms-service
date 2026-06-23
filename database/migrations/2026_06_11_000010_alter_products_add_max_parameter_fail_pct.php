<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterProductsAddMaxParameterFailPct extends Migration
{
    public function up()
    {
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('max_parameter_fail_pct', 5, 2)->default(50.00)->after('is_active')
                  ->comment('% parameter QC yang boleh gagal per produk. Jika failed_params/total_params*100 > nilai ini, batch dinyatakan gagal QC.');
        });
    }

    public function down()
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('max_parameter_fail_pct');
        });
    }
}
