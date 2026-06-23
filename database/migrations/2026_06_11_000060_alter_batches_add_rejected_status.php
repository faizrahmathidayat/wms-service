<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class AlterBatchesAddRejectedStatus extends Migration
{
    public function up()
    {
        DB::statement("ALTER TABLE batches MODIFY COLUMN status ENUM('PENDING','AVAILABLE','IN_PROCESS','CONSUMED','WASTED','REJECTED') NOT NULL DEFAULT 'AVAILABLE'");
    }

    public function down()
    {
        DB::table('batches')->where('status', 'REJECTED')->update(['status' => 'WASTED']);
        DB::statement("ALTER TABLE batches MODIFY COLUMN status ENUM('PENDING','AVAILABLE','IN_PROCESS','CONSUMED','WASTED') NOT NULL DEFAULT 'AVAILABLE'");
    }
}
