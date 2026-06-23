<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Redesign tabel qc_parameters dari threshold numerik ke daftar parameter checklist per produk.
 *
 * Sebelum : 1 baris per produk (weight_min, weight_max, max_rejection_pct, max_sample_size)
 * Sesudah : N baris per produk (parameter_key, label, standard, sequence)
 *
 * Catatan: Setelah migration ini, jalankan QcParameterSeeder untuk mengisi
 *          data parameter per produk. Kolom parameter_key, label, sequence
 *          tidak boleh null tetapi tabel dikosongkan dulu sebelum struktur diubah.
 * Kolom standard (nullable) menyimpan teks kriteria per parameter per produk
 *          untuk ditampilkan di halaman Standar QC.
 */
class AlterQcParametersRedesign extends Migration
{
    public function up()
    {
        // Kosongkan tabel — data lama (threshold numerik) sudah tidak relevan.
        // Seeder QcParameterSeeder akan mengisi ulang dengan data checklist per produk.
        DB::table('qc_parameters')->delete();

        Schema::table('qc_parameters', function (Blueprint $table) {
            // Drop FK dulu — MySQL tidak bisa drop unique index yang dipakai FK
            $table->dropForeign(['product_id']);

            // Hapus unique constraint lama (1 baris per product_id)
            $table->dropUnique(['product_id']);

            // Hapus kolom threshold lama
            $table->dropColumn(['weight_min', 'weight_max', 'max_rejection_pct', 'max_sample_size', 'notes']);
        });

        Schema::table('qc_parameters', function (Blueprint $table) {
            // Tambah kolom checklist baru
            $table->string('parameter_key', 100)->after('product_id')
                  ->comment('snake_case key — digunakan sebagai key JSON di qc_checks.parameters');
            $table->string('label', 200)->after('parameter_key')
                  ->comment('Teks tampil di UI form QC');
            $table->string('standard', 300)->nullable()->after('label')
                  ->comment('Teks standar/kriteria per parameter — ditampilkan di halaman Standar QC');
            $table->unsignedTinyInteger('sequence')->after('standard')
                  ->comment('Urutan tampil di form QC');

            // 1 produk bisa punya banyak parameter, tapi kombinasi product+key harus unik
            $table->unique(['product_id', 'parameter_key'], 'idx_qcp_product_key');
            $table->index('product_id', 'idx_qcp_product');

            // Tambah balik FK product_id
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
        });
    }

    public function down()
    {
        DB::table('qc_parameters')->delete();

        Schema::table('qc_parameters', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
            $table->dropUnique('idx_qcp_product_key');
            $table->dropIndex('idx_qcp_product');
            $table->dropColumn(['parameter_key', 'label', 'standard', 'sequence']);
        });

        Schema::table('qc_parameters', function (Blueprint $table) {
            $table->decimal('weight_min', 8, 2)->nullable()->after('product_id');
            $table->decimal('weight_max', 8, 2)->nullable()->after('weight_min');
            $table->decimal('max_rejection_pct', 5, 2)->default(50.00)->after('weight_max');
            $table->tinyInteger('max_sample_size')->default(5)->after('max_rejection_pct');
            $table->text('notes')->nullable()->after('max_sample_size');
            $table->unique('product_id');
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
        });
    }
}
