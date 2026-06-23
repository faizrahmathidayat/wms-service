<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateOffAssessmentsTable extends Migration
{
    public function up()
    {
        Schema::create('off_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $table->date('assessment_date');
            $table->tinyInteger('staff_present')->default(0);
            $table->tinyInteger('drivers_present')->default(0);
            $table->enum('status', ['DRAFT', 'APPROVED', 'OVERRIDDEN'])->default('DRAFT');
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();

            $table->unique(['warehouse_id', 'assessment_date']);
            $table->index(['warehouse_id', 'assessment_date']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('off_assessments');
    }
}
