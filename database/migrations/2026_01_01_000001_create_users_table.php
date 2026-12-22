<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->increments('id_user');
            $table->string('nama', 100);
            $table->string('username', 50)->unique('uq_users_username');
            $table->string('password', 255);
            $table->enum('role', ['admin', 'owner']);
            $table->unsignedInteger('failed_attempts')->default(0);
            $table->dateTime('locked_until')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};