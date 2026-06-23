<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterWorkOrdersAddCustomerAndFinancials extends Migration
{
    public function up(): void
    {
        Schema::table('work_orders', function (Blueprint $table) {
            // Customer di header WO — 1 WO = 1 SO = 1 customer
            // NULL untuk WO dari ESTIMASI (tidak punya customer)
            $table->foreignId('customer_id')
                  ->nullable()
                  ->after('oms_so_id')
                  ->constrained('customers')
                  ->nullOnDelete();

            // Financial snapshot dari data SO OMS
            $table->decimal('amount', 15, 2)->default(0)->after('triggered_by')
                  ->comment('Subtotal SO sebelum voucher & ongkir');
            $table->string('voucher_type', 50)->nullable()->after('amount')
                  ->comment('Tipe voucher, e.g. PROMO, FLAT');
            $table->string('voucher_code', 100)->nullable()->after('voucher_type');
            $table->decimal('voucher_value', 15, 2)->nullable()->after('voucher_code')
                  ->comment('Nilai atau rate voucher');
            $table->decimal('voucher_amount', 15, 2)->default(0)->after('voucher_value')
                  ->comment('Nominal potongan voucher');
            $table->decimal('shipping_cost', 15, 2)->default(0)->after('voucher_amount');
            $table->decimal('total', 15, 2)->default(0)->after('shipping_cost')
                  ->comment('amount - voucher_amount + shipping_cost');

            $table->index('customer_id');
        });
    }

    public function down(): void
    {
        Schema::table('work_orders', function (Blueprint $table) {
            $table->dropForeign(['customer_id']);
            $table->dropIndex(['customer_id']);
            $table->dropColumn([
                'customer_id',
                'amount',
                'voucher_type',
                'voucher_code',
                'voucher_value',
                'voucher_amount',
                'shipping_cost',
                'total',
            ]);
        });
    }
}
