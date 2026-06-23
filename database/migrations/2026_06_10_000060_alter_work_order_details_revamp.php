<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterWorkOrderDetailsRevamp extends Migration
{
    public function up(): void
    {
        Schema::table('work_order_details', function (Blueprint $table) {
            // customer_id naik ke work_orders header — hapus dari detail
            $table->dropForeign(['customer_id']);
            $table->dropColumn('customer_id');

            // Financial snapshot per line item SO
            // Ditempatkan setelah batch_id, sebelum qty_target
            $table->decimal('price', 15, 2)->default(0)->after('batch_id')
                  ->comment('Harga satuan produk');
            $table->decimal('amount', 15, 2)->default(0)->after('price')
                  ->comment('qty_target × price');
            $table->decimal('tax_value', 8, 4)->default(0)->after('amount')
                  ->comment('Rate pajak (%)');
            $table->decimal('tax_amount', 15, 2)->default(0)->after('tax_value')
                  ->comment('Nominal pajak');
            $table->decimal('discount_value', 8, 4)->default(0)->after('tax_amount')
                  ->comment('Rate diskon (%)');
            $table->decimal('discount_amount', 15, 2)->default(0)->after('discount_value')
                  ->comment('Nominal diskon');
            $table->decimal('total', 15, 2)->default(0)->after('discount_amount')
                  ->comment('amount + tax_amount - discount_amount');
        });
    }

    public function down(): void
    {
        Schema::table('work_order_details', function (Blueprint $table) {
            $table->dropColumn([
                'price',
                'amount',
                'tax_value',
                'tax_amount',
                'discount_value',
                'discount_amount',
                'total',
            ]);

            // Kembalikan customer_id
            $table->foreignId('customer_id')
                  ->nullable()
                  ->after('batch_id')
                  ->constrained('customers')
                  ->nullOnDelete();
        });
    }
}
