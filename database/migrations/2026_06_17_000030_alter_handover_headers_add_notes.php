<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterHandoverHeadersAddNotes extends Migration
{
    public function up()
    {
        Schema::table('handover_headers', function (Blueprint $table) {
            $table->text('notes')->nullable()->after('confirmed_at');
        });
    }

    public function down()
    {
        Schema::table('handover_headers', function (Blueprint $table) {
            $table->dropColumn('notes');
        });
    }
}
