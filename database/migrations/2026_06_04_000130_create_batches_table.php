<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateBatchesTable extends Migration
{
    public function up()
    {
        Schema::create('batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('location_id')->constrained()->cascadeOnDelete();
            $table->foreignId('receiving_session_id')->nullable()->constrained()->nullOnDelete()
                ->comment('Null jika dari konversi (pengasinan/pengukusan)');
            $table->integer('qty_received');
            $table->integer('qty_available');
            $table->enum('status', ['AVAILABLE', 'IN_PROCESS', 'CONSUMED', 'WASTED'])->default('AVAILABLE');
            $table->tinyInteger('current_age');
            $table->enum('age_mechanism', ['mundur', 'maju', 'none']);
            $table->enum('zona_status', ['HIJAU', 'KUNING', 'MERAH'])->default('HIJAU');
            $table->date('arrived_at');
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();

            $table->index(['zona_status', 'status']);
            $table->index(['product_id', 'zona_status']);
            $table->index('arrived_at');
        });
    }

    public function down()
    {
        Schema::dropIfExists('batches');
    }
}
