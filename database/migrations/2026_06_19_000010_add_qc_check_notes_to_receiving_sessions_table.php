<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddQcCheckNotesToReceivingSessionsTable extends Migration
{
    public function up()
    {
        Schema::table('receiving_sessions', function (Blueprint $table) {
            $table->text('qc_check_notes')->nullable()->after('override_reason');
        });
    }

    public function down()
    {
        Schema::table('receiving_sessions', function (Blueprint $table) {
            $table->dropColumn('qc_check_notes');
        });
    }
}
