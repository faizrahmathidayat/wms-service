<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Kembalikan qc_checks.batch_id ke NOT NULL.
 *
 * Batch sekarang dibuat bersamaan dengan qc_check di storeQcCheck(),
 * sehingga batch_id selalu tersedia saat insert — tidak perlu nullable.
 */
class AlterQcChecksBatchIdNotNull extends Migration
{
    public function up()
    {
        Schema::table('qc_checks', function (Blueprint $table) {
            $table->dropForeign(['batch_id']);
            $table->dropUnique('idx_qc_batch_unique');
        });

        DB::statement('ALTER TABLE qc_checks MODIFY COLUMN batch_id BIGINT UNSIGNED NOT NULL');

        Schema::table('qc_checks', function (Blueprint $table) {
            $table->foreign('batch_id')->references('id')->on('batches')->cascadeOnDelete();
            $table->unique('batch_id', 'idx_qc_batch_unique');
        });
    }

    public function down()
    {
        Schema::table('qc_checks', function (Blueprint $table) {
            $table->dropForeign(['batch_id']);
            $table->dropUnique('idx_qc_batch_unique');
        });

        DB::statement('ALTER TABLE qc_checks MODIFY COLUMN batch_id BIGINT UNSIGNED NULL');

        Schema::table('qc_checks', function (Blueprint $table) {
            $table->foreign('batch_id')->references('id')->on('batches')->nullOnDelete();
            $table->unique('batch_id', 'idx_qc_batch_unique');
        });
    }
}
