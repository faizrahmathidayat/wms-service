<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel hasil pemeriksaan QC per batch.
 *
 * 1 record per batch (UNIQUE batch_id).
 * Dibuat dalam 1 transaction bersamaan dengan receiving_sessions dan batches
 * saat petugas submit form QC (POST /receiving/sessions/submit-qc).
 *
 * Kolom parameters (JSON): key mengacu ke qc_parameters.parameter_key
 * milik produk batch tersebut. Contoh:
 *   {"kebersihan_produk": true, "keutuhan_cangkang": false, ...}
 *
 * is_passed dihitung server:
 *   failed_params / total_params * 100 > products.max_parameter_fail_pct → false
 */
class CreateQcChecksTable extends Migration
{
    public function up()
    {
        Schema::create('qc_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained()->cascadeOnDelete();
            $table->tinyInteger('is_passed')->comment('1 = lolos QC, 0 = gagal. Dihitung server dari parameter_fail_pct vs max_parameter_fail_pct.');
            $table->json('parameters')->comment('Key: qc_parameters.parameter_key, Value: boolean hasil checklist.');
            $table->text('notes')->nullable();
            $table->foreignId('checked_by')->constrained('users');
            $table->timestamps();

            $table->unique('batch_id', 'idx_qc_batch_unique');
        });
    }

    public function down()
    {
        Schema::dropIfExists('qc_checks');
    }
}
