<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateReceivingSessionsTable extends Migration
{
    public function up()
    {
        Schema::create('receiving_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $table->foreignId('supplier_id')->constrained()->cascadeOnDelete();
            $table->string('po_number_accurate', 100)->comment('String reference, bukan FK');
            $table->enum('status', [
                'PENDING_QC',
                'QC_BLOCKED',
                'APPROVED_QC',
                'PENDING_APPROVAL',
                'APPROVED',
                'REJECTED',
                'PUTAWAY_DONE',
            ])->default('PENDING_QC');
            $table->tinyInteger('is_outside_schedule')->default(0);
            $table->text('override_reason')->nullable();
            $table->decimal('rejection_pct', 5, 2)->nullable();
            $table->timestamp('receipt_submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();

            $table->index(['warehouse_id', 'status']);
            $table->index('po_number_accurate');
        });
    }

    public function down()
    {
        Schema::dropIfExists('receiving_sessions');
    }
}
