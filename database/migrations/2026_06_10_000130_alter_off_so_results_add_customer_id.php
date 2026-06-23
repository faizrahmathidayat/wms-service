<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterOffSoResultsAddCustomerId extends Migration
{
    public function up(): void
    {
        Schema::table('off_so_results', function (Blueprint $table) {
            // Snapshot customer dari OMS, disimpan saat OFF submit (bukan saat approve).
            // Nullable: ESTIMASI tidak memiliki customer.
            // NullOnDelete: jika customer dihapus, kolom ini menjadi NULL (tidak cascade hapus OFF).
            $table->foreignId('customer_id')
                  ->nullable()
                  ->after('is_estimasi')
                  ->constrained('customers')
                  ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('off_so_results', function (Blueprint $table) {
            $table->dropForeign(['customer_id']);
            $table->dropColumn('customer_id');
        });
    }
}
