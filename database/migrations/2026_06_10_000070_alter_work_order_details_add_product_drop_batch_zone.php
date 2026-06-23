<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterWorkOrderDetailsAddProductDropBatchZone extends Migration
{
    public function up(): void
    {
        Schema::table('work_order_details', function (Blueprint $table) {
            // batch_id dan zone_id pindah ke work_order_batch_picks
            // work_order_details kini merepresentasikan SO line item per produk
            $table->dropForeign(['batch_id']);
            $table->dropForeign(['zone_id']);
            $table->dropColumn(['batch_id', 'zone_id']);

            // Referensi produk langsung, tidak lagi via batch
            $table->foreignId('product_id')
                  ->after('work_order_id')
                  ->constrained('products')
                  ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('work_order_details', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
            $table->dropColumn('product_id');

            $table->foreignId('zone_id')
                  ->after('work_order_id')
                  ->constrained('zones')
                  ->cascadeOnDelete();
            $table->foreignId('batch_id')
                  ->after('zone_id')
                  ->constrained('batches')
                  ->cascadeOnDelete();
        });
    }
}
