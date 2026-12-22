<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('log_status_pesanan', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->increments('id_log');
            $table->unsignedInteger('id_pesanan');
            $table->unsignedInteger('changed_by')->nullable();
            $table->string('status_sebelumnya', 30)->nullable();
            $table->string('status_baru', 30);
            $table->dateTime('waktu_ubah');
            $table->text('keterangan')->nullable();

            $table->foreign('id_pesanan', 'fk_log_status_pesanan')
                ->references('id_pesanan')
                ->on('pesanan')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('changed_by', 'fk_log_status_changed_by')
                ->references('id_user')
                ->on('users')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->index(['id_pesanan', 'waktu_ubah'], 'idx_log_pesanan_waktu');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_status_pesanan');
    }
};