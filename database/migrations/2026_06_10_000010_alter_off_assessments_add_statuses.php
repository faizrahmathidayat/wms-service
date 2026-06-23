<?php

use Illuminate\Database\Migrations\Migration;

class AlterOffAssessmentsAddStatuses extends Migration
{
    public function up(): void
    {
        // ->change() tidak support ENUM di MySQL — gunakan raw SQL
        DB::statement("
            ALTER TABLE off_assessments
            MODIFY COLUMN status
            ENUM('DRAFT','CALCULATING','CALCULATED','APPROVED','OVERRIDDEN')
            NOT NULL DEFAULT 'DRAFT'
        ");
    }

    public function down(): void
    {
        DB::statement("
            ALTER TABLE off_assessments
            MODIFY COLUMN status
            ENUM('DRAFT','APPROVED','OVERRIDDEN')
            NOT NULL DEFAULT 'DRAFT'
        ");
    }
}
