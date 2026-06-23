<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateWorkOrdersTable extends Migration
{
    public function up()
    {
        Schema::create('work_orders', function (Blueprint $table) {
            $table->id();
            $table->string('oms_so_id', 100)->comment('ID SO dari OMS, string reference');
            $table->foreignId('assessment_id')->constrained('off_assessments')->cascadeOnDelete();
            $table->enum('status', ['DRAFT', 'ACTIVE', 'PARTIAL', 'COMPLETED', 'CANCELLED'])->default('DRAFT');
            $table->tinyInteger('is_addendum')->default(0)->comment('1 jika WO tambahan intraday');
            $table->unsignedBigInteger('parent_wo_id')->nullable()->comment('FK work_orders jika addendum');
            $table->foreignId('triggered_by')->nullable()->constrained('users');
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();

            $table->index('oms_so_id');
            $table->index(['status', 'assessment_id']);
            $table->foreign('parent_wo_id')->references('id')->on('work_orders')->nullOnDelete();
        });
    }

    public function down()
    {
        Schema::dropIfExists('work_orders');
    }
}
