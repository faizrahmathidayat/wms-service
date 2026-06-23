<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterHandoverHeadersAddPhotosAndReceiverNotes extends Migration
{
    public function up()
    {
        Schema::table('handover_headers', function (Blueprint $table) {
            $table->string('sender_photo')->nullable()->after('notes');
            $table->string('receiver_photo')->nullable()->after('sender_photo');
            $table->text('receiver_notes')->nullable()->after('receiver_photo');
        });
    }

    public function down()
    {
        Schema::table('handover_headers', function (Blueprint $table) {
            $table->dropColumn(['sender_photo', 'receiver_photo', 'receiver_notes']);
        });
    }
}
