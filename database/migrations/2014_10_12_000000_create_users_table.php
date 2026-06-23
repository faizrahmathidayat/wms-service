<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateUsersTable extends Migration
{
    public function up()
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('iam_user_id', 100)->unique();
            $table->string('name', 200);
            $table->string('email', 200)->unique();
            $table->string('role', 100);
            $table->unsignedBigInteger('warehouse_id')->nullable();
            $table->tinyInteger('is_active')->default(1);
            $table->timestamps();

            $table->index('warehouse_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('users');
    }
}
