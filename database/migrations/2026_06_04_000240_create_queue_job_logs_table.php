<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateQueueJobLogsTable extends Migration
{
    public function up()
    {
        Schema::create('queue_job_logs', function (Blueprint $table) {
            $table->id();
            $table->string('event_id', 100)->unique()->comment('UUID event dari payload — idempotency key');
            $table->string('event_type', 200)->comment('oms.order.created, accurate.receipt.approved, dsb.');
            $table->enum('direction', ['inbound', 'outbound']);
            $table->json('payload');
            $table->enum('status', ['QUEUED', 'PROCESSING', 'PROCESSED', 'FAILED'])->default('QUEUED');
            $table->tinyInteger('retry_count')->default(0);
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index(['event_type', 'status']);
            $table->index('status');
        });
    }

    public function down()
    {
        Schema::dropIfExists('queue_job_logs');
    }
}
