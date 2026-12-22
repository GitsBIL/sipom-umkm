<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detail_pesanan', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->increments('id_detail');
            $table->unsignedInteger('id_pesanan');
            $table->unsignedInteger('id_menu');
            $table->unsignedInteger('qty');
            $table->decimal('harga_satuan', 12, 2);
            $table->decimal('hpp_satuan', 12, 2);
            $table->decimal('subtotal_harga', 12, 2);
            $table->decimal('subtotal_hpp', 12, 2);
            $table->string('catatan_item', 255)->nullable();

            $table->foreign('id_pesanan', 'fk_detail_pesanan_pesanan')
                ->references('id_pesanan')
                ->on('pesanan')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('id_menu', 'fk_detail_pesanan_menu')
                ->references('id_menu')
                ->on('menu')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->index(['id_pesanan', 'id_menu'], 'idx_detail_pesanan_menu');
        });

        DB::statement('ALTER TABLE detail_pesanan ADD CONSTRAINT chk_detail_qty CHECK (qty >= 1)');
        DB::statement('ALTER TABLE detail_pesanan ADD CONSTRAINT chk_detail_harga_satuan CHECK (harga_satuan >= 0)');
        DB::statement('ALTER TABLE detail_pesanan ADD CONSTRAINT chk_detail_hpp_satuan CHECK (hpp_satuan >= 0)');
        DB::statement('ALTER TABLE detail_pesanan ADD CONSTRAINT chk_detail_subtotal_harga CHECK (subtotal_harga >= 0)');
        DB::statement('ALTER TABLE detail_pesanan ADD CONSTRAINT chk_detail_subtotal_hpp CHECK (subtotal_hpp >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_pesanan');
    }
};