<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterWorkOrdersAddOffSoResultId extends Migration
{
    public function up(): void
    {
        Schema::table('work_orders', function (Blueprint $table) {
            // Traceability WO → sumber off_so_results.
            // Untuk SO normal bisa trace via oms_so_id, tapi untuk ESTIMASI
            // (oms_so_id NULL) kolom ini satu-satunya cara membedakan WO mana
            // berasal dari ESTIMASI mana dalam satu assessment.
            $table->foreignId('off_so_result_id')
                  ->nullable()
                  ->after('customer_id')
                  ->constrained('off_so_results')
                  ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('work_orders', function (Blueprint $table) {
            $table->dropForeign(['off_so_result_id']);
            $table->dropColumn('off_so_result_id');
        });
    }
}
