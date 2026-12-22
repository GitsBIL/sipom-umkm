<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->increments('id_pembayaran');
            $table->unsignedInteger('id_pesanan');
            $table->unsignedInteger('verified_by')->nullable();
            $table->enum('metode_bayar', ['Transfer Bank', 'QRIS', 'E-Wallet', 'Tunai']);
            $table->decimal('nominal_bayar', 12, 2);
            $table->string('bukti_transfer', 255)->nullable();
            $table->dateTime('tanggal_bayar');
            $table->enum('status_verifikasi', [
                'Menunggu Verifikasi',
                'Lunas',
                'Ditolak',
            ])->default('Menunggu Verifikasi');

            $table->foreign('id_pesanan', 'fk_pembayaran_pesanan')
                ->references('id_pesanan')
                ->on('pesanan')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('verified_by', 'fk_pembayaran_verified_by')
                ->references('id_user')
                ->on('users')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->index(['id_pesanan', 'status_verifikasi'], 'idx_pembayaran_pesanan_status');
        });

        DB::statement('ALTER TABLE pembayaran ADD CONSTRAINT chk_pembayaran_nominal CHECK (nominal_bayar > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};