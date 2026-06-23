<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePhotosTable extends Migration
{
    public function up()
    {
        Schema::create('photos', function (Blueprint $table) {
            $table->id();
            $table->string('model_type', 200)->comment('Polymorphic: App\\Models\\ReceivingSession, dsb.');
            $table->unsignedBigInteger('model_id');
            $table->string('file_name', 200)->comment('UUID.ext');
            $table->string('file_path', 500)->comment('Relative path dari storage root');
            $table->string('mime_type', 100);
            $table->unsignedInteger('file_size')->comment('Bytes');
            $table->foreignId('uploaded_by')->constrained('users');
            $table->timestamp('created_at')->useCurrent();
            // Tidak ada updated_at — foto tidak bisa diedit, hanya delete

            $table->index(['model_type', 'model_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('photos');
    }
}
