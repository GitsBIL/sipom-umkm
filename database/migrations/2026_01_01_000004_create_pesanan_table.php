<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesanan', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->increments('id_pesanan');
            $table->unsignedInteger('id_pelanggan');
            $table->unsignedInteger('id_user')->nullable();
            $table->string('kode_pesanan', 30)->unique('uq_pesanan_kode_pesanan');
            $table->dateTime('tanggal_pesan');
            $table->date('tanggal_po');
            $table->enum('rute_pengiriman', ['Area PT', 'Area Perumahan', 'Ambil Sendiri']);
            $table->text('catatan_order')->nullable();
            $table->decimal('total_harga', 12, 2);
            $table->decimal('total_hpp', 12, 2);
            $table->enum('status_pesanan', [
                'Menunggu Konfirmasi',
                'Dikonfirmasi',
                'Diproses',
                'Selesai',
                'Dibatalkan',
            ])->default('Menunggu Konfirmasi');
            $table->enum('status_bayar', [
                'Belum Bayar',
                'Menunggu Verifikasi',
                'Lunas',
            ])->default('Belum Bayar');

            $table->foreign('id_pelanggan', 'fk_pesanan_pelanggan')
                ->references('id_pelanggan')
                ->on('pelanggan')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('id_user', 'fk_pesanan_user')
                ->references('id_user')
                ->on('users')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->index(['tanggal_po', 'status_pesanan'], 'idx_pesanan_po_status');
            $table->index(['tanggal_po', 'rute_pengiriman'], 'idx_pesanan_po_rute');
            $table->index(['tanggal_po', 'status_bayar', 'status_pesanan'], 'idx_pesanan_po_bayar_status');
        });

        DB::statement('ALTER TABLE pesanan ADD CONSTRAINT chk_pesanan_total_harga CHECK (total_harga >= 0)');
        DB::statement('ALTER TABLE pesanan ADD CONSTRAINT chk_pesanan_total_hpp CHECK (total_hpp >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('pesanan');
    }
};