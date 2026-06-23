<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PATCH — tambah kolom standard ke qc_parameters.
 *
 * Diperlukan jika migration 000020 sudah dijalankan sebelum kolom standard ditambahkan.
 * Kolom standard menyimpan teks kriteria per parameter per produk (nullable),
 * diisi oleh QcParameterSeeder dan ditampilkan di halaman Standar QC.
 *
 * Contoh: parameter_key='warna_cangkang', standard='Coklat merata'
 */
class AlterQcParametersAddStandard extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('qc_parameters', 'standard')) {
            Schema::table('qc_parameters', function (Blueprint $table) {
                $table->string('standard', 300)->nullable()->after('label')
                      ->comment('Teks standar/kriteria per parameter — ditampilkan di halaman Standar QC');
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('qc_parameters', 'standard')) {
            Schema::table('qc_parameters', function (Blueprint $table) {
                $table->dropColumn('standard');
            });
        }
    }
}
