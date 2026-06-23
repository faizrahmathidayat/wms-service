<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AlterLocationsAddSequence extends Migration
{
    public function up()
    {
        Schema::table('locations', function (Blueprint $table) {
            $table->unsignedSmallInteger('sequence')->default(0)->after('zone_id');
        });

        // Backfill sequence untuk lokasi existing berdasarkan urutan id per zona
        DB::statement("
            UPDATE locations l
            JOIN (
                SELECT id, ROW_NUMBER() OVER (PARTITION BY zone_id ORDER BY id) AS seq
                FROM locations
            ) ranked ON l.id = ranked.id
            SET l.sequence = ranked.seq
        ");
    }

    public function down()
    {
        Schema::table('locations', function (Blueprint $table) {
            $table->dropColumn('sequence');
        });
    }
}
